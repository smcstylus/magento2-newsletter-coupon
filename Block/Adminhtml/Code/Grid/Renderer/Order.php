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
        // the Action column: a link the grid built from the row id (no row text in it); this class, compiled on
        // live, carries it so no new renderer has to be compiled
        if ($this->getColumn()->getIndex() === 'smc_action') {
            return (string)$row->getData('smc_action');
        }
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
        if ($this->getColumn()->getIndex() === 'smc_action') {
            return '';
        }

        return (string)$row->getData('order_increment_id');
    }
}
