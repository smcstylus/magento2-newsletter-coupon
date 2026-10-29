<?php
/**
 * SMCstylus_NewsletterCoupon – A code is used once its order is placed.
 *
 * Runs after the quote submit and again after checkout_submit_all_after, which the
 * multi-address checkout also dispatches; a code already tied to an order stays as it is.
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
use Magento\Sales\Model\Order;
use SMCstylus\NewsletterCoupon\Model\ResourceModel\Code as CodeResource;

class MarkUsed implements ObserverInterface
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
        $event = $observer->getEvent();
        // one order, or the orders of a multi-address checkout
        $orders = $event->getData('orders') ?: [$event->getData('order')];
        foreach ($orders as $order) {
            if ($order instanceof Order && $order->getId() && (string)$order->getCouponCode() !== '') {
                $this->markUsed($order);
            }
        }
    }

    private function markUsed(Order $order): void
    {
        $this->resource->getConnection()->update(
            $this->resource->getMainTable(),
            [
                'used_at' => gmdate('Y-m-d H:i:s'),
                'order_id' => (int)$order->getId(),
                'order_increment_id' => (string)$order->getIncrementId(),
            ],
            ['coupon_code = ?' => (string)$order->getCouponCode(), 'order_id IS NULL']
        );
    }
}
