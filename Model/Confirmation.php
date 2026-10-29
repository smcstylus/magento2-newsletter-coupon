<?php
/**
 * SMCstylus_NewsletterCoupon – Subscription by email confirmation, for the popup and the store's newsletter forms.
 *
 * A request never subscribes anyone: it emails a link to the address, and only
 * the address's owner, by confirming, subscribes it (the code follows). The
 * visitor always reads the same reply, so nothing tells whether an address was
 * subscribed or had orders. An address gets one confirmation email: none when it
 * is subscribed or already has a row (asked, confirmed, given a code), and no
 * request changes a row's address, name or code. One exception: someone who
 * confirmed once and unsubscribed may subscribe again, with one email per
 * unsubscription and no new code. Requests nobody confirmed are deleted after
 * LINK_DAYS, so a lost email can be asked for again only once its link expired.
 * The time and visitor address of the request and the confirmation, and the popup
 * texts shown, are kept as proof of the consent.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Area;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\Validator\EmailAddress;
use Magento\Newsletter\Model\Subscriber;
use Magento\Newsletter\Model\SubscriberFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\MainCore\Model\Security\VisitorIp;
use SMCstylus\NewsletterCoupon\Model\ResourceModel\Code as CodeResource;

class Confirmation
{
    public const LINK_DAYS = 7;
    // generous: behind a proxy such as Cloudflare many visitors can share one address
    private const MAX_PER_HOUR = 20;

    /** @var Config */
    private Config $config;

    /** @var Discount */
    private Discount $discount;

    /** @var CodeFactory */
    private CodeFactory $codeFactory;

    /** @var CodeResource */
    private CodeResource $resource;

    /** @var SubscriberFactory */
    private SubscriberFactory $subscriberFactory;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customerRepository;

    /** @var CustomerSession */
    private CustomerSession $customerSession;

    /** @var EmailAddress */
    private EmailAddress $emailValidator;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var TransportBuilder */
    private TransportBuilder $transportBuilder;

    /** @var StateInterface */
    private StateInterface $inlineTranslation;

    /** @var UrlInterface */
    private UrlInterface $url;

    /** @var CacheInterface */
    private CacheInterface $cache;

    /** @var VisitorIp */
    private VisitorIp $visitorIp;

    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param Config $config
     * @param Discount $discount
     * @param CodeFactory $codeFactory
     * @param CodeResource $resource
     * @param SubscriberFactory $subscriberFactory
     * @param CustomerRepositoryInterface $customerRepository
     * @param CustomerSession $customerSession
     * @param EmailAddress $emailValidator
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param TransportBuilder $transportBuilder
     * @param StateInterface $inlineTranslation
     * @param UrlInterface $url
     * @param CacheInterface $cache
     * @param VisitorIp $visitorIp
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        Config $config,
        Discount $discount,
        CodeFactory $codeFactory,
        CodeResource $resource,
        SubscriberFactory $subscriberFactory,
        CustomerRepositoryInterface $customerRepository,
        CustomerSession $customerSession,
        EmailAddress $emailValidator,
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        TransportBuilder $transportBuilder,
        StateInterface $inlineTranslation,
        UrlInterface $url,
        CacheInterface $cache,
        VisitorIp $visitorIp,
        LoggerManager $loggerManager
    ) {
        $this->config = $config;
        $this->discount = $discount;
        $this->codeFactory = $codeFactory;
        $this->resource = $resource;
        $this->subscriberFactory = $subscriberFactory;
        $this->customerRepository = $customerRepository;
        $this->customerSession = $customerSession;
        $this->emailValidator = $emailValidator;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->url = $url;
        $this->cache = $cache;
        $this->visitorIp = $visitorIp;
        $this->loggerManager = $loggerManager;
    }

    /**
     * The one reply every valid request gets, whatever happened.
     */
    public function getReply(int $storeId): string
    {
        return $this->discount->fill(
            (string)__($this->config->getPopup('success', $storeId)),
            $this->config->getRuleId($storeId),
            $storeId
        );
    }

    /**
     * What the popup told the visitor, kept as proof of the consent: title, text, small print.
     */
    public function popupConsentText(int $storeId): string
    {
        $ruleId = $this->config->getRuleId($storeId);
        $parts = [];
        foreach (['title', 'text', 'note'] as $field) {
            $text = $this->config->getPopup($field, $storeId);
            if ($text !== '') {
                $parts[] = $this->discount->fill((string)__($text), $ruleId, $storeId);
            }
        }

        return implode("\n", $parts);
    }

    /**
     * A visitor asks to subscribe an address. Throws only for what the visitor can fix
     * or must know (an invalid address, guests not allowed, too many tries); everything
     * else ends silently, with the same reply.
     *
     * @param string $source Code::REQUEST_POPUP or Code::REQUEST_FORM
     * @param string $consentText what the visitor was shown, when known
     * @throws LocalizedException
     */
    public function request(
        string $email,
        string $name,
        int $storeId,
        string $source = Code::REQUEST_FORM,
        string $consentText = ''
    ): void {
        $email = trim($email);
        if (!$this->emailValidator->isValid($email)) {
            throw new LocalizedException(__('Please enter a valid email address.'));
        }
        if (!$this->customerSession->isLoggedIn()
            && !$this->scopeConfig->isSetFlag(Subscriber::XML_PATH_ALLOW_GUEST_SUBSCRIBE_FLAG, ScopeInterface::SCOPE_STORE, $storeId)
        ) {
            throw new LocalizedException(__('Sorry, but the administrator denied subscription for guests. Please <a href="%1">register</a>.', $this->url->getUrl('customer/account/create')));
        }
        if (!$this->withinLimit()) {
            throw new LocalizedException(__('Too many attempts. Please try again later.'));
        }
        $this->deleteStale();
        $websiteId = (int)$this->storeManager->getStore($storeId)->getWebsiteId();
        $subscriber = $this->subscriberFactory->create()->loadBySubscriberEmail($email, $websiteId);
        if ((int)$subscriber->getSubscriberStatus() === Subscriber::STATUS_SUBSCRIBED) {
            return; // already subscribed: no email at all
        }
        $key = Code::emailKey($email);
        $token = bin2hex(random_bytes(32));
        $request = [
            'confirm_token' => hash('sha256', $token),
            'confirm_sent_at' => gmdate('Y-m-d H:i:s'),
            'request_source' => $source,
            'request_ip' => $this->ip(),
            'consent_text' => $consentText !== '' ? $consentText : null,
        ];
        $row = $this->codeFactory->create();
        $rowId = $this->resource->getSubscriptionRowId($key);
        if ($rowId) {
            $this->resource->load($row, $rowId);
            if (!$this->mayResubscribe($row, $subscriber)) {
                return; // asked before, confirmed or given a code: no second email, nothing changes
            }
            // only the link and the consent proof change: never the address, the name or the code
            $row->addData($request);
        } else {
            $row->addData([
                'email' => $email,
                'email_key' => $key,
                'name' => $name !== '' ? $name : null,
                'store_id' => $storeId,
                'source' => Code::SOURCE_SUBSCRIPTION,
                'first_order_only' => 1,
            ] + $request);
        }
        $this->resource->save($row);
        $this->sendConfirmation($row, $token);
    }

    /**
     * The request a confirmation link points to, or null when the link is wrong,
     * used or older than LINK_DAYS.
     */
    public function find(int $id, string $token): ?Code
    {
        $row = $this->codeFactory->create();
        $this->resource->load($row, $id);
        $hash = (string)$row->getData('confirm_token');
        $sentAt = (string)$row->getData('confirm_sent_at');
        if (!$row->getId() || $hash === '' || $token === '' || !hash_equals($hash, hash('sha256', $token))
            || $sentAt === '' || strtotime($sentAt . ' UTC') < time() - self::LINK_DAYS * 86400
        ) {
            return null;
        }

        return $row;
    }

    /**
     * The owner confirms: the address is subscribed, and a new subscriber gets the
     * code (Issuer, on the subscriber's save). True when a code was emailed.
     */
    public function confirm(Code $row): bool
    {
        $email = (string)$row->getData('email');
        $storeId = (int)$row->getData('store_id');
        $hadCode = (string)$row->getData('coupon_code') !== '';
        $websiteId = (int)$this->storeManager->getStore($storeId)->getWebsiteId();
        // the link works once
        $row->addData(['confirm_token' => null, 'confirmed_at' => gmdate('Y-m-d H:i:s'), 'confirm_ip' => $this->ip()]);
        $this->resource->save($row);

        $subscriber = $this->subscriberFactory->create()->loadBySubscriberEmail($email, $websiteId);
        if ((int)$subscriber->getSubscriberStatus() === Subscriber::STATUS_SUBSCRIBED) {
            return false;
        }
        if (!$subscriber->getId()) {
            $subscriber->setSubscriberEmail($email)
                ->setSubscriberConfirmCode($subscriber->randomSequence());
        }
        $subscriber->setStoreId($storeId)
            ->setCustomerId($this->customerId($email, $websiteId) ?: (int)$subscriber->getCustomerId())
            ->setSubscriberStatus(Subscriber::STATUS_SUBSCRIBED)
            ->setStatusChanged(true)
            ->save();

        // Issuer ran on the subscriber's save: did this row get a code, and did its email leave?
        $fresh = $this->codeFactory->create();
        $this->resource->load($fresh, (int)$row->getId());

        return !$hadCode && (string)$fresh->getData('coupon_code') !== '' && (bool)$fresh->getData('mail_sent');
    }

    /**
     * Someone who confirmed once and then unsubscribed may subscribe again (with no new
     * code): one confirmation email per unsubscription, so the form cannot mail them again.
     */
    private function mayResubscribe(Code $row, Subscriber $subscriber): bool
    {
        if ((int)$subscriber->getSubscriberStatus() !== Subscriber::STATUS_UNSUBSCRIBED
            || (!$row->getData('confirmed_at') && !$row->getData('coupon_code'))
        ) {
            return false;
        }
        $sentAt = (string)$row->getData('confirm_sent_at');
        $unsubscribedAt = (string)$subscriber->getData('change_status_at');

        return $sentAt === '' || $unsubscribedAt === ''
            || strtotime($sentAt . ' UTC') < strtotime($unsubscribedAt . ' UTC');
    }

    private function ip(): string
    {
        return mb_substr($this->visitorIp->get(), 0, 45);
    }

    private function sendConfirmation(Code $row, string $token): void
    {
        $storeId = (int)$row->getData('store_id');
        $store = $this->storeManager->getStore($storeId);
        $this->inlineTranslation->suspend();
        try {
            $this->transportBuilder
                ->setTemplateIdentifier($this->config->getConfirmTemplate($storeId))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars([
                    'name' => (string)$row->getData('name'),
                    'confirm_url' => $store->getUrl(
                        'smcnewslettercoupon/subscribe/confirm',
                        ['id' => (int)$row->getId(), 'token' => $token, '_nosid' => true]
                    ),
                    'days' => self::LINK_DAYS,
                    'store' => $store,
                ])
                ->setFromByScope($this->config->getEmailIdentity($storeId), $storeId)
                ->addTo((string)$row->getData('email'), (string)$row->getData('name'))
                ->getTransport()
                ->sendMessage();
        } catch (\Throwable $e) {
            // no address in the log: the row id finds it
            $this->loggerManager->getForModule('SMCstylus_NewsletterCoupon')
                ->error('Confirmation email not sent: ' . $e->getMessage(), ['code_id' => $row->getId()]);
        } finally {
            $this->inlineTranslation->resume();
        }
    }

    /**
     * At most MAX_PER_HOUR requests an hour from one visitor address.
     */
    private function withinLimit(): bool
    {
        $key = 'smc_newsletter_coupon_' . sha1($this->ip() . '|' . date('YmdH'));
        $tries = (int)$this->cache->load($key) + 1;
        $this->cache->save((string)$tries, $key, [], 3600);

        return $tries <= self::MAX_PER_HOUR;
    }

    /**
     * Requests nobody confirmed are not kept: they hold addresses of people who did not subscribe.
     */
    private function deleteStale(): void
    {
        $this->resource->getConnection()->delete($this->resource->getMainTable(), [
            'coupon_code IS NULL',
            'confirmed_at IS NULL',
            'confirm_sent_at < ?' => gmdate('Y-m-d H:i:s', time() - self::LINK_DAYS * 86400),
        ]);
    }

    private function customerId(string $email, int $websiteId): int
    {
        try {
            return (int)$this->customerRepository->get($email, $websiteId)->getId();
        } catch (\Exception $e) {
            return 0;
        }
    }
}
