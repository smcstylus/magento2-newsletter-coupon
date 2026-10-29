<?php
/**
 * SMCstylus_NewsletterCoupon – Send a Code form container.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Block\Adminhtml\Code;

use Magento\Backend\Block\Widget\Form\Container;

class Send extends Container
{
    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_objectId = 'code_id';
        $this->_controller = 'adminhtml_code';
        $this->_blockGroup = 'SMCstylus_NewsletterCoupon';
        $this->_mode = 'send';
        parent::_construct();

        $this->buttonList->update('save', 'label', __('Generate and Send'));
        $this->buttonList->remove('delete');
        $this->buttonList->remove('reset');
    }

    /**
     * @inheritdoc
     */
    public function getHeaderText()
    {
        return __('Send a Discount Code');
    }

    /**
     * @inheritdoc
     */
    public function getBackUrl()
    {
        return $this->getUrl('*/*/index');
    }
}
