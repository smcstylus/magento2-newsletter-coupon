<?php
/**
 * SMCstylus_NewsletterCoupon – Generates a code and emails it to the address typed in.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Controller\Adminhtml\Code;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Validator\EmailAddress;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\NewsletterCoupon\Model\Config;
use SMCstylus\NewsletterCoupon\Model\Issuer;

class SendPost extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_NewsletterCoupon::send';
    public const FORM_DATA = 'smc_newsletter_coupon_send';

    /** @var Issuer */
    private Issuer $issuer;

    /** @var EmailAddress */
    private EmailAddress $emailValidator;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * @param Context $context
     * @param Issuer $issuer
     * @param EmailAddress $emailValidator
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Context $context,
        Issuer $issuer,
        EmailAddress $emailValidator,
        StoreManagerInterface $storeManager
    ) {
        parent::__construct($context);
        $this->issuer = $issuer;
        $this->emailValidator = $emailValidator;
        $this->storeManager = $storeManager;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $redirect = $this->resultRedirectFactory->create();
        $data = (array)$this->getRequest()->getPostValue();
        $email = trim((string)($data['email'] ?? ''));
        try {
            if (!$this->emailValidator->isValid($email)) {
                throw new LocalizedException(__('Please enter a valid email address.'));
            }
            $storeId = (int)($data['store_id'] ?? 0);
            $this->storeManager->getStore($storeId);
            $code = $this->issuer->issueManual(
                $email,
                mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($data['name'] ?? ''))), 0, 100),
                $storeId,
                (int)($data['rule_id'] ?? 0),
                Config::validitySeconds((int)($data['validity_days'] ?? 0), (int)($data['validity_hours'] ?? 0)),
                (bool)($data['first_order_only'] ?? false),
                mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($data['note'] ?? ''))), 0, 255)
            );
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->_getSession()->setData(self::FORM_DATA, $data);

            return $redirect->setPath('*/*/send');
        }
        if ($code->getData('mail_sent')) {
            $this->messageManager->addSuccessMessage(
                __('Code %1 was sent to %2.', $code->getData('coupon_code'), $email)
            );
        } else {
            $this->messageManager->addWarningMessage(
                __('Code %1 was created, but the email could not be sent; see var/log/smcstylus_newslettercoupon.log. Give the code to %2 yourself.', $code->getData('coupon_code'), $email)
            );
        }

        return $redirect->setPath('*/*/index');
    }
}
