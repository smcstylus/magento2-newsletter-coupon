<?php
/**
 * SMCstylus_NewsletterCoupon – Issues codes and emails them.
 *
 * A subscription gets one code per address, only when it is new (or a pending
 * confirmation becoming active) and the address has no order. With confirmation
 * required, the row is kept without a code until the subscriber confirms.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Newsletter\Model\Subscriber;
use Magento\SalesRule\Api\CouponManagementInterface;
use Magento\SalesRule\Api\Data\CouponGenerationSpecInterface;
use Magento\SalesRule\Api\Data\CouponGenerationSpecInterfaceFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\NewsletterCoupon\Model\ResourceModel\Code as CodeResource;

class Issuer
{
    private const CODE_LENGTH = 10;

    /** @var Config */
    private Config $config;

    /** @var Discount */
    private Discount $discount;

    /** @var CodeFactory */
    private CodeFactory $codeFactory;

    /** @var CodeResource */
    private CodeResource $resource;

    /** @var CouponManagementInterface */
    private CouponManagementInterface $couponManagement;

    /** @var CouponGenerationSpecInterfaceFactory */
    private CouponGenerationSpecInterfaceFactory $specFactory;

    /** @var TransportBuilder */
    private TransportBuilder $transportBuilder;

    /** @var StateInterface */
    private StateInterface $inlineTranslation;

    /** @var TimezoneInterface */
    private TimezoneInterface $timezone;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customerRepository;

    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param Config $config
     * @param Discount $discount
     * @param CodeFactory $codeFactory
     * @param CodeResource $resource
     * @param CouponManagementInterface $couponManagement
     * @param CouponGenerationSpecInterfaceFactory $specFactory
     * @param TransportBuilder $transportBuilder
     * @param StateInterface $inlineTranslation
     * @param TimezoneInterface $timezone
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param CustomerRepositoryInterface $customerRepository
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        Config $config,
        Discount $discount,
        CodeFactory $codeFactory,
        CodeResource $resource,
        CouponManagementInterface $couponManagement,
        CouponGenerationSpecInterfaceFactory $specFactory,
        TransportBuilder $transportBuilder,
        StateInterface $inlineTranslation,
        TimezoneInterface $timezone,
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        CustomerRepositoryInterface $customerRepository,
        LoggerManager $loggerManager
    ) {
        $this->config = $config;
        $this->discount = $discount;
        $this->codeFactory = $codeFactory;
        $this->resource = $resource;
        $this->couponManagement = $couponManagement;
        $this->specFactory = $specFactory;
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->timezone = $timezone;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->customerRepository = $customerRepository;
        $this->loggerManager = $loggerManager;
    }

    /**
     * Called after a subscriber is saved.
     */
    public function onSubscriber(Subscriber $subscriber): void
    {
        $status = (int)$subscriber->getSubscriberStatus();
        $before = $subscriber->getOrigData('subscriber_status');
        $pending = [Subscriber::STATUS_NOT_ACTIVE, Subscriber::STATUS_UNCONFIRMED];
        if (!in_array($status, [Subscriber::STATUS_SUBSCRIBED, Subscriber::STATUS_NOT_ACTIVE], true)
            // existing subscribers, and anyone subscribing again after unsubscribing, get nothing
            || ($before !== null && (!in_array((int)$before, $pending, true) || (int)$before === $status))
        ) {
            return;
        }
        $storeId = (int)$subscriber->getStoreId();
        if (!$this->config->isEnabled($storeId)) {
            return;
        }
        $email = (string)$subscriber->getSubscriberEmail();
        $key = Code::emailKey($email);
        $code = $this->codeFactory->create();
        $rowId = $this->resource->getSubscriptionRowId($key);
        if ($rowId) {
            $this->resource->load($code, $rowId);
            if ($code->getData('coupon_code')) {
                return;
            }
        }
        $customerId = (int)$subscriber->getCustomerId();
        // someone who ordered before gets a code only when the store allows it, valid on any next order
        $ordered = $this->resource->hasOrders($email, $customerId);
        if ($ordered && !$this->config->isForPastBuyers($storeId)) {
            return;
        }
        // the name typed with the request, else the customer account's
        $name = (string)$code->getData('name') ?: $this->customerName($customerId);
        $code->addData([
            'email' => $email,
            'email_key' => $key,
            'name' => $name !== '' ? $name : null,
            'store_id' => $storeId,
            'source' => Code::SOURCE_SUBSCRIPTION,
            'first_order_only' => $ordered ? 0 : 1,
        ]);
        if ($status === Subscriber::STATUS_NOT_ACTIVE) {
            $this->resource->save($code);

            return;
        }
        $this->issue($code, $this->config->getRuleId($storeId), $this->config->getValiditySeconds($storeId));
    }

    /**
     * A code sent by hand from the admin. Returns the row; mail_sent says whether the email left.
     *
     * @throws LocalizedException
     */
    public function issueManual(
        string $email,
        string $name,
        int $storeId,
        int $ruleId,
        int $validitySeconds,
        bool $firstOrderOnly,
        string $note
    ): Code {
        $code = $this->codeFactory->create()->addData([
            'email' => $email,
            'email_key' => Code::emailKey($email),
            'name' => $name !== '' ? $name : null,
            'store_id' => $storeId,
            'source' => Code::SOURCE_MANUAL,
            'first_order_only' => (int)$firstOrderOnly,
            'note' => $note !== '' ? $note : null,
        ]);
        $this->issue($code, $ruleId, $validitySeconds);

        return $code;
    }

    /**
     * Generates the coupon, saves the row and emails the code; true when the email left.
     *
     * @throws LocalizedException
     */
    private function issue(Code $code, int $ruleId, int $validitySeconds): bool
    {
        $storeId = (int)$code->getData('store_id');
        $websiteId = (int)$this->storeManager->getStore($storeId)->getWebsiteId();
        if (!$this->discount->canGenerate($ruleId, $websiteId)) {
            throw new LocalizedException(__(
                'Cart price rule %1 cannot give codes on this store view: it must be active, on the store\'s website, with Use Auto Generation.',
                $ruleId
            ));
        }
        /** @var CouponGenerationSpecInterface $spec */
        $spec = $this->specFactory->create();
        $spec->setRuleId($ruleId)
            ->setQuantity(1)
            ->setLength(self::CODE_LENGTH)
            ->setFormat(CouponGenerationSpecInterface::COUPON_FORMAT_ALPHANUMERIC);
        $couponCode = (string)($this->couponManagement->generate($spec)[0] ?? '');
        if ($couponCode === '') {
            throw new LocalizedException(__('No code was generated.'));
        }
        $now = time();
        $code->addData([
            'coupon_code' => $couponCode,
            'rule_id' => $ruleId,
            'issued_at' => gmdate('Y-m-d H:i:s', $now),
            'expires_at' => $validitySeconds > 0 ? gmdate('Y-m-d H:i:s', $now + $validitySeconds) : null,
        ]);
        $this->resource->save($code);
        if (!$this->send($code)) {
            return false;
        }
        $code->setData('mail_sent', 1);
        $this->resource->save($code);

        return true;
    }

    private function send(Code $code): bool
    {
        $storeId = (int)$code->getData('store_id');
        $expires = (string)$code->getData('expires_at');
        $first = (bool)$code->getData('first_order_only');
        $free = $this->discount->isFreeDelivery((int)$code->getData('rule_id'));
        $this->inlineTranslation->suspend();
        try {
            $this->transportBuilder
                ->setTemplateIdentifier($this->config->getEmailTemplate($storeId))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars([
                    'name' => (string)$code->getData('name'),
                    'code' => (string)$code->getData('coupon_code'),
                    'discount' => $this->discount->label((int)$code->getData('rule_id'), $storeId),
                    'expires' => $expires !== '' ? $this->formatDate($expires, $storeId) : '',
                    'subscribed' => $code->getData('source') === Code::SOURCE_SUBSCRIPTION ? '1' : '',
                    'first_order' => $first ? '1' : '',
                    'free_delivery' => $free ? '1' : '',
                    // one flag per opening sentence: Magento's email {{if}} cannot be nested
                    'intro_free_first' => $free && $first ? '1' : '',
                    'intro_free_next' => $free && !$first ? '1' : '',
                    'intro_discount_first' => !$free && $first ? '1' : '',
                    'intro_discount_next' => !$free && !$first ? '1' : '',
                    'store' => $this->storeManager->getStore($storeId),
                ])
                ->setFromByScope($this->config->getEmailIdentity($storeId), $storeId)
                ->addTo((string)$code->getData('email'), (string)$code->getData('name'))
                ->getTransport()
                ->sendMessage();

            return true;
        } catch (\Throwable $e) {
            // no address in the log: the row id finds it
            $this->loggerManager->getForModule('SMCstylus_NewsletterCoupon')
                ->error('Code email not sent: ' . $e->getMessage(), ['code_id' => $code->getId()]);

            return false;
        } finally {
            $this->inlineTranslation->resume();
        }
    }

    /**
     * A UTC date in the store's language and time zone.
     */
    private function formatDate(string $utc, int $storeId): string
    {
        return $this->timezone->formatDateTime(
            new \DateTime($utc, new \DateTimeZone('UTC')),
            \IntlDateFormatter::LONG,
            \IntlDateFormatter::SHORT,
            (string)$this->scopeConfig->getValue('general/locale/code', ScopeInterface::SCOPE_STORE, $storeId),
            $this->timezone->getConfigTimezone(ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    private function customerName(int $customerId): string
    {
        if ($customerId <= 0) {
            return '';
        }
        try {
            return (string)$this->customerRepository->getById($customerId)->getFirstname();
        } catch (\Exception $e) {
            return '';
        }
    }
}
