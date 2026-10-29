<?php
/**
 * SMCstylus_NewsletterCoupon – A code claimed for an order that failed is free again.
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
use SMCstylus\NewsletterCoupon\Model\ResourceModel\Code as CodeResource;

class ReleaseOnFailure implements ObserverInterface
{
    /** @var CodeResource */
    private CodeResource $resource;

    /**
     * @param CodeResource $resource
     */
    public function __construct(CodeResource $resource)
    {
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $quote = $observer->getEvent()->getData('quote');
        $couponCode = $quote ? (string)$quote->getCouponCode() : '';
        if ($couponCode !== '') {
            $this->resource->release($couponCode);
        }
    }
}
