<?php
/**
 * SMCstylus_NewsletterCoupon – A code the guard refuses discounts nothing.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Plugin;

use Magento\Quote\Model\Quote\Address;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\Utility;
use SMCstylus\NewsletterCoupon\Model\Guard;

class GuardRule
{
    /** @var Guard */
    private Guard $guard;

    /**
     * @param Guard $guard
     */
    public function __construct(Guard $guard)
    {
        $this->guard = $guard;
    }

    /**
     * @param Utility $subject
     * @param bool $result
     * @param Rule $rule
     * @param Address $address
     * @return bool
     */
    public function afterCanProcessRule(Utility $subject, $result, $rule, $address)
    {
        if (!$result || (int)$rule->getCouponType() === Rule::COUPON_TYPE_NO_COUPON) {
            return $result;
        }
        $quote = $address->getQuote();
        if ($this->guard->check((string)$quote->getCouponCode(), $quote) === null) {
            return $result;
        }
        $rule->setIsValidForAddress($address, false);

        return false;
    }
}
