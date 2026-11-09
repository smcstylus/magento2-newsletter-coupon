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
    /**
     * Why a row has no email, how it was asked for, and a "Send a code" link for someone who asked and has no code.
     * The services come from the object manager so the constructor, compiled on live, stays as it is.
     */
    protected function _afterLoadCollection()
    {
        $om = \Magento\Framework\App\ObjectManager::getInstance();
        $resource = $om->get(\SMCstylus\NewsletterCoupon\Model\ResourceModel\Code::class);
        $db = $resource->getConnection();
        $items = $this->getCollection()->getItems();
        $emails = array_values(array_unique(array_map(static fn ($i) => strtolower(trim((string)$i->getData('email'))), $items)));
        $status = $emails ? $db->fetchPairs($db->select()
            ->from($resource->getTable('newsletter_subscriber'), ['LOWER(subscriber_email)', 'subscriber_status'])
            ->where('LOWER(subscriber_email) IN (?)', $emails)) : [];
        // the same person (same email key) already has a code in another row: no second one from here
        $keys = array_values(array_unique(array_map(static fn ($i) => (string)$i->getData('email_key'), $items)));
        $withCode = $keys ? $db->fetchPairs($db->select()->from($resource->getMainTable(), ['email_key', 'MAX(code_id)'])
            ->where('email_key IN (?)', $keys)->where("coupon_code IS NOT NULL AND coupon_code <> ''")->group('email_key')) : [];
        foreach ($items as $item) {
            $hasCode = (string)$item->getData('coupon_code') !== '';
            $confirmed = (string)$item->getData('confirmed_at') !== '';
            $email = strtolower(trim((string)$item->getData('email')));
            $why = '';
            $canSend = false;
            if ($item->getData('source') === Code::SOURCE_MANUAL && !$item->getData('request_source')) {
                // sent by hand: and whether the address is on the newsletter list now
                $sub = (int)($status[$email] ?? 0);
                $item->setData('request_source', $sub === \Magento\Newsletter\Model\Subscriber::STATUS_SUBSCRIBED
                    ? 'manual_subscribed'
                    : ($sub === \Magento\Newsletter\Model\Subscriber::STATUS_UNSUBSCRIBED ? 'manual_unsubscribed' : Code::SOURCE_MANUAL));
            }
            if ($hasCode) {
                $why = $item->getData('mail_sent') ? '' : (string)__('The email could not be sent.');
            } elseif (!$confirmed && (string)$item->getData('confirm_token') !== '') {
                $why = (string)__('Waiting for the confirmation link to be clicked.');
                $canSend = true;
            } elseif ($resource->hasOrders($email)) {
                $why = (string)__('Had ordered before: no code then.');
                $canSend = true;
            } else {
                $why = (string)__('Subscribed before, or codes are off for this store view.');
            }
            $other = (int)($withCode[(string)$item->getData('email_key')] ?? 0);
            if (!$hasCode && $other) {
                $why = (string)__('A code was sent in #%1.', $other);
                $canSend = false;
            }
            // someone who unsubscribed and came back gets no link
            if ((int)($status[$email] ?? 0) === \Magento\Newsletter\Model\Subscriber::STATUS_UNSUBSCRIBED) {
                $canSend = false;
            }
            $item->setData('smc_why_not', $why);
            $item->setData('smc_action', $canSend
                ? '<a href="' . $this->escapeUrl($this->getUrl('*/*/send', ['code_id' => (int)$item->getId()])) . '">'
                    . $this->escapeHtml(__('Send a code')) . '</a>'
                : '');
        }

        return parent::_afterLoadCollection();
    }

    /**
     * "Sent by hand" in Asked from filters on the source.
     */
    protected function _addColumnFilterToCollection($column)
    {
        if ($column->getId() === 'request_source' && str_starts_with((string)$column->getFilter()->getValue(), Code::SOURCE_MANUAL)) {
            $this->getCollection()->addFieldToFilter('source', Code::SOURCE_MANUAL);

            return $this;
        }

        return parent::_addColumnFilterToCollection($column);
    }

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
        $this->addColumn('smc_why_not', [
            'header' => __('Why Not'),
            'index' => 'smc_why_not',
            'filter' => false,
            'sortable' => false,
            'renderer' => Grid\Renderer\SafeText::class,
        ]);
        $this->addColumn('request_source', [
            'header' => __('Asked from'),
            'index' => 'request_source',
            'type' => 'options',
            'options' => [Code::REQUEST_POPUP => __('Popup'), Code::REQUEST_FORM => __('Newsletter form'), Code::SOURCE_MANUAL => __('Sent by hand'),
                'manual_subscribed' => __('Sent by hand · subscribed'), 'manual_unsubscribed' => __('Sent by hand · unsubscribed')],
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
        $this->addColumn('smc_action', [
            'header' => __('Action'),
            'index' => 'smc_action',
            'renderer' => Grid\Renderer\Order::class,
            'filter' => false,
            'sortable' => false,
            'is_system' => true,
        ]);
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
