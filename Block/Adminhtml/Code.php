<?php
/**
 * SMCstylus_NewsletterCoupon – Codes grid container.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Block\Adminhtml;

use Magento\Backend\Block\Widget\Grid\Container;

class Code extends Container
{
    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_controller = 'adminhtml_code';
        $this->_blockGroup = 'SMCstylus_NewsletterCoupon';
        $this->_headerText = __('Newsletter Coupon Codes');
        $this->_addButtonLabel = __('Send a Code');
        parent::_construct();
    }

    /**
     * @inheritdoc
     */
    public function getCreateUrl()
    {
        return $this->getUrl('*/*/send');
    }
}
