<?php
/**
 * SMCstylus_NewsletterCoupon – Order number, linked to the order.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Block\Adminhtml\Code\Grid\Renderer;

use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Framework\DataObject;

class Order extends AbstractRenderer
{
    /**
     * @inheritdoc
     */
    public function render(DataObject $row)
    {
        $number = (string)$row->getData('order_increment_id');
        if ($number === '' || !$row->getData('order_id')) {
            return '';
        }

        return sprintf(
            '<a href="%s">%s</a>',
            $this->escapeUrl($this->getUrl('sales/order/view', ['order_id' => (int)$row->getData('order_id')])),
            $this->escapeHtml($number)
        );
    }

    /**
     * @inheritdoc
     */
    public function renderExport(DataObject $row)
    {
        return (string)$row->getData('order_increment_id');
    }
}
