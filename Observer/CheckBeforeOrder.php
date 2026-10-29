<?php
/**
 * SMCstylus_NewsletterCoupon – Last check when the order is placed, now that the email is known.
 *
 * A code that passes is claimed at once, atomically; ReleaseOnFailure gives it back
 * if the order is not placed after all.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\NewsletterCoupon\Model\Guard;
use SMCstylus\NewsletterCoupon\Model\ResourceModel\Code as CodeResource;

class CheckBeforeOrder implements ObserverInterface
{
    /** @var Guard */
    private Guard $guard;

    /** @var CodeResource */
    private CodeResource $resource;

    /**
     * @param Guard $guard
     * @param CodeResource $resource
     */
    public function __construct(Guard $guard, CodeResource $resource)
    {
        $this->guard = $guard;
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     * @throws LocalizedException
     */
    public function execute(Observer $observer)
    {
        $quote = $observer->getEvent()->getData('quote');
        if (!$quote) {
            return;
        }
        $couponCode = (string)$quote->getCouponCode();
        $reason = $this->guard->check($couponCode, $quote);
        if ($reason === null && $this->guard->isOurs($couponCode) && !$this->resource->claim($couponCode)) {
            $reason = __('This code has already been used.');
        }
        if ($reason !== null) {
            throw new LocalizedException(__('%1 Remove the discount code to place the order.', $reason));
        }
    }
}
