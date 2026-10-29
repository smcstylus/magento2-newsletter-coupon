<?php
/**
 * SMCstylus_NewsletterCoupon – With "Code Valid Again when the Order Is Cancelled", cancelling frees the code.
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
use SMCstylus\NewsletterCoupon\Model\Config;
use SMCstylus\NewsletterCoupon\Model\ResourceModel\Code as CodeResource;

class RestoreOnCancel implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var CodeResource */
    private CodeResource $resource;

    /**
     * @param Config $config
     * @param CodeResource $resource
     */
    public function __construct(Config $config, CodeResource $resource)
    {
        $this->config = $config;
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        if (!$order instanceof Order || !$order->getId() || !$this->config->isRestoredOnCancel((int)$order->getStoreId())) {
            return;
        }
        $this->resource->getConnection()->update(
            $this->resource->getMainTable(),
            ['used_at' => null, 'order_id' => null, 'order_increment_id' => null],
            ['order_id = ?' => (int)$order->getId()]
        );
    }
}
