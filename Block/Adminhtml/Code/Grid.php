<?php
/**
 * SMCstylus_NewsletterCoupon – Codes grid.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Block\Adminhtml\Code;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Helper\Data as BackendHelper;
use Magento\Store\Model\System\Store as SystemStore;
use SMCstylus\NewsletterCoupon\Model\Code;
use SMCstylus\NewsletterCoupon\Model\ResourceModel\Code\CollectionFactory;

class Grid extends Extended
{
    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /** @var SystemStore */
    private SystemStore $systemStore;

    /**
     * @param Context $context
     * @param BackendHelper $backendHelper
     * @param CollectionFactory $collectionFactory
     * @param SystemStore $systemStore
     * @param array $data
     */
    public function __construct(
        Context $context,
        BackendHelper $backendHelper,
        CollectionFactory $collectionFactory,
        SystemStore $systemStore,
        array $data = []
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->systemStore = $systemStore;
        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        parent::_construct();
        $this->setId('smcstylusNewsletterCouponGrid');
        $this->setDefaultSort('code_id');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareCollection()
    {
        $this->setCollection($this->collectionFactory->create());

        return parent::_prepareCollection();
    }

    /**
     * @inheritdoc
     */
    protected function _prepareColumns()
    {
        $yesNo = [1 => __('Yes'), 0 => __('No')];
        $this->addColumn('code_id', ['header' => __('ID'), 'index' => 'code_id', 'type' => 'number', 'width' => '60px']);
        $this->addColumn('created_at', ['header' => __('Created'), 'index' => 'created_at', 'type' => 'datetime']);
        $this->addColumn('name', ['header' => __('Name'), 'index' => 'name', 'renderer' => Grid\Renderer\SafeText::class]);
        $this->addColumn('email', ['header' => __('Email'), 'index' => 'email', 'renderer' => Grid\Renderer\SafeText::class]);
        $this->addColumn('coupon_code', ['header' => __('Code'), 'index' => 'coupon_code']);
        $this->addColumn('store_id', [
            'header' => __('Store View'),
            'index' => 'store_id',
            'type' => 'options',
            'options' => $this->systemStore->getStoreOptionHash(),
        ]);
        $this->addColumn('source', [
            'header' => __('Source'),
            'index' => 'source',
            'type' => 'options',
            'options' => [Code::SOURCE_SUBSCRIPTION => __('Subscription'), Code::SOURCE_MANUAL => __('Sent by hand')],
        ]);
        $this->addColumn('first_order_only', [
            'header' => __('First Order Only'),
            'index' => 'first_order_only',
            'type' => 'options',
            'options' => $yesNo,
        ]);
        $this->addColumn('mail_sent', [
            'header' => __('Email Sent'),
            'index' => 'mail_sent',
            'type' => 'options',
            'options' => $yesNo,
        ]);
        $this->addColumn('request_source', [
            'header' => __('Asked from'),
            'index' => 'request_source',
            'type' => 'options',
            'options' => [Code::REQUEST_POPUP => __('Popup'), Code::REQUEST_FORM => __('Newsletter form')],
        ]);
        $this->addColumn('request_ip', ['header' => __('Request IP'), 'index' => 'request_ip', 'renderer' => Grid\Renderer\SafeText::class]);
        $this->addColumn('confirmed_at', ['header' => __('Confirmed'), 'index' => 'confirmed_at', 'type' => 'datetime']);
        $this->addColumn('confirm_ip', ['header' => __('Confirm IP'), 'index' => 'confirm_ip', 'renderer' => Grid\Renderer\SafeText::class]);
        $this->addColumn('expires_at', ['header' => __('Expires'), 'index' => 'expires_at', 'type' => 'datetime']);
        $this->addColumn('used_at', ['header' => __('Used'), 'index' => 'used_at', 'type' => 'datetime']);
        $this->addColumn('order_increment_id', [
            'header' => __('Order'),
            'index' => 'order_increment_id',
            'renderer' => Grid\Renderer\Order::class,
        ]);
        $this->addColumn('note', ['header' => __('Note'), 'index' => 'note', 'renderer' => Grid\Renderer\SafeText::class]);
        $this->addExportType('*/*/exportCsv', __('CSV'));

        return parent::_prepareColumns();
    }

    /**
     * @inheritdoc
     */
    public function getRowUrl($row)
    {
        return '';
    }
}
