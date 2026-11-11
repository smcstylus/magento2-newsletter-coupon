<?php
/**
 * SMCstylus_NewsletterCoupon – Whether one of the module's codes may be used on a cart.
 *
 * Used, expired, sent to another address, or past a first order: refused. While
 * a guest's cart has no email yet, only the first two are known; the order is
 * checked again when it is placed.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Model;

use Magento\Framework\Phrase;
use Magento\Quote\Model\Quote;
use SMCstylus\NewsletterCoupon\Model\ResourceModel\Code as CodeResource;

class Guard
{
    /** @var CodeFactory */
    private CodeFactory $codeFactory;

    /** @var CodeResource */
    private CodeResource $resource;

    /** @var Code[] By coupon code, for this request: totals are collected many times */
    private array $codes = [];

    /**
     * @param CodeFactory $codeFactory
     * @param CodeResource $resource
     */
    public function __construct(CodeFactory $codeFactory, CodeResource $resource)
    {
        $this->codeFactory = $codeFactory;
        $this->resource = $resource;
    }

    /**
     * Whether the coupon code was issued by this module.
     */
    public function isOurs(string $couponCode): bool
    {
        return $couponCode !== '' && (bool)$this->load($couponCode)->getId();
    }

    /**
     * Why the code cannot be used on this cart; null when it can, or is not ours.
     * $email: the address the customer is submitting, before the cart has it.
     */
    public function check(string $couponCode, Quote $quote, ?string $email = null): ?Phrase
    {
        if (!$this->isOurs($couponCode)) {
            return null;
        }
        $code = $this->load($couponCode);
        if ($code->isUsed()) {
            return __('This code has already been used.');
        }
        if ($code->isExpired()) {
            return __('This code has expired.');
        }
        $email = $email !== null ? trim($email) : $this->email($quote);
        if ($email === '') {
            return null;
        }
        if (Code::emailKey($email) !== (string)$code->getData('email_key')) {
            // the masked address lets a customer spot a typo (yahoo.con) without disclosing the address
            return __('This code was sent to %1. Use it with that email address.', self::mask((string)$code->getData('email')));
        }
        // first order: no order placed before the code was issued; an order placed since, without the code, does not
        // take the code away (otherwise it could never be used)
        if ($code->getData('first_order_only')
            && $this->resource->hasOrders($email, (int)$quote->getCustomerId(), (string)$code->getData('issued_at'))
        ) {
            return __('This code is for a first order only.');
        }

        return null;
    }

    /**
     * john.smith@yahoo.com → joh***@yahoo.com
     */
    public static function mask(string $email): string
    {
        $at = strrpos($email, '@');
        if ($at === false) {
            return '***';
        }

        return mb_substr(substr($email, 0, $at), 0, min(3, max(1, $at - 1))) . '***' . substr($email, $at);
    }

    private function email(Quote $quote): string
    {
        $email = (string)$quote->getCustomerEmail();
        if ($email === '' && $quote->getBillingAddress()) {
            $email = (string)$quote->getBillingAddress()->getEmail();
        }
        if ($email === '' && $quote->getShippingAddress()) {
            $email = (string)$quote->getShippingAddress()->getEmail();
        }

        return trim($email);
    }

    private function load(string $couponCode): Code
    {
        if (!isset($this->codes[$couponCode])) {
            $code = $this->codeFactory->create();
            $this->resource->load($code, $couponCode, 'coupon_code');
            $this->codes[$couponCode] = $code;
        }

        return $this->codes[$couponCode];
    }
}
