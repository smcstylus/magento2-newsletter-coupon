<?php
/**
 * SMCstylus_NewsletterCoupon – Send a Code form.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Block\Adminhtml\Code\Send;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use Magento\Store\Model\System\Store as SystemStore;
use SMCstylus\NewsletterCoupon\Controller\Adminhtml\Code\SendPost;
use SMCstylus\NewsletterCoupon\Model\Config;
use SMCstylus\NewsletterCoupon\Model\Config\Source\Rules;

class Form extends Generic
{
    /** @var SystemStore */
    private SystemStore $systemStore;

    /** @var Rules */
    private Rules $rules;

    /** @var Yesno */
    private Yesno $yesNo;

    /** @var Config */
    private Config $config;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param SystemStore $systemStore
     * @param Rules $rules
     * @param Yesno $yesNo
     * @param Config $config
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        SystemStore $systemStore,
        Rules $rules,
        Yesno $yesNo,
        Config $config,
        array $data = []
    ) {
        $this->systemStore = $systemStore;
        $this->rules = $rules;
        $this->yesNo = $yesNo;
        $this->config = $config;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareForm()
    {
        $previous = (array)$this->_backendSession->getData(SendPost::FORM_DATA, true);
        $form = $this->_formFactory->create([
            'data' => ['id' => 'edit_form', 'action' => $this->getUrl('*/*/sendPost'), 'method' => 'post'],
        ]);
        $form->setUseContainer(true);

        $fieldset = $form->addFieldset('send_fieldset', [
            'legend' => __('Code'),
            'comment' => __('The code is generated from the rule and emailed at once. It works only with this email address and only once. The person is not subscribed to the newsletter.'),
        ]);
        $fieldset->addField('email', 'text', [
            'name' => 'email',
            'label' => __('Email'),
            'required' => true,
            'class' => 'validate-email',
        ]);
        $fieldset->addField('name', 'text', ['name' => 'name', 'label' => __('Name'), 'maxlength' => 100]);
        $fieldset->addField('store_id', 'select', [
            'name' => 'store_id',
            'label' => __('Store View'),
            'required' => true,
            'values' => $this->systemStore->getStoreValuesForForm(false, false),
            'note' => __('The language of the email, and the store the code is for.'),
        ]);
        $fieldset->addField('rule_id', 'select', [
            'name' => 'rule_id',
            'label' => __('Discount (Cart Price Rule)'),
            'required' => true,
            'values' => $this->rules->toOptionArray(),
        ]);
        $fieldset->addField('validity_days', 'text', [
            'name' => 'validity_days',
            'label' => __('Valid for (days)'),
            'required' => true,
            'class' => 'validate-digits validate-digits-range digits-range-0-90',
        ]);
        $fieldset->addField('validity_hours', 'text', [
            'name' => 'validity_hours',
            'label' => __('and (hours)'),
            'required' => true,
            'class' => 'validate-digits validate-digits-range digits-range-0-23',
            'note' => __('Days and hours both 0: the code does not expire. 90 days is the most.'),
        ]);
        $fieldset->addField('first_order_only', 'select', [
            'name' => 'first_order_only',
            'label' => __('First Order Only'),
            'values' => $this->yesNo->toOptionArray(),
            'note' => __('Yes: refused if the address already has an order.'),
        ]);
        $fieldset->addField('note', 'text', [
            'name' => 'note',
            'label' => __('Note'),
            'maxlength' => 255,
            'note' => __('For the admin only, e.g. who the code is for.'),
        ]);

        $form->setValues($previous + [
            'rule_id' => $this->config->getRuleId(),
            'validity_days' => 30,
            'validity_hours' => 0,
            'first_order_only' => 0,
        ]);
        $this->setForm($form);

        return parent::_prepareForm();
    }
}
