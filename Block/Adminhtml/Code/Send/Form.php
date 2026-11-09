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
    /**
     * The note under the rule follows the dropdown. The renderer comes from the object manager so the constructor,
     * compiled on live, stays as it is.
     */
    private function ruleNoteScript(): string
    {
        $notes = (string)json_encode($this->rules->describe(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
        $js = 'require(["domReady!"],function(){var d=' . $notes . ',s=document.getElementById("rule_id"),'
            . 'n=document.getElementById("smc-nlc-rule-note");if(!s||!n){return;}'
            . 'var u=function(){n.textContent=d[s.value]||"";};s.addEventListener("change",u);u();});';

        return \Magento\Framework\App\ObjectManager::getInstance()
            ->get(\Magento\Framework\View\Helper\SecureHtmlRenderer::class)->renderTag('script', [], $js, false);
    }

    /**
     * "Send a code" from the codes list: the address, the name and the store of the person, first order No.
     *
     * @return array<string, mixed>
     */
    private function fromRequest(): array
    {
        $id = (int)$this->getRequest()->getParam('code_id');
        if ($id <= 0) {
            return [];
        }
        $om = \Magento\Framework\App\ObjectManager::getInstance();
        $resource = $om->get(\SMCstylus\NewsletterCoupon\Model\ResourceModel\Code::class);
        $db = $resource->getConnection();
        $row = $db->fetchRow($db->select()->from($resource->getMainTable(), ['email', 'name', 'store_id'])->where('code_id = ?', $id));
        if (!$row) {
            return [];
        }
        // the store of the customer account, when there is one; else the store the request came from
        $account = $db->fetchRow($db->select()->from($resource->getTable('customer_entity'), ['store_id', 'firstname', 'lastname'])
            ->where('email = ?', $row['email'])->order('entity_id DESC')->limit(1));
        $name = (string)$row['name'] ?: trim((string)($account['firstname'] ?? '') . ' ' . (string)($account['lastname'] ?? ''));

        return [
            'email' => $row['email'],
            'name' => $name,
            'store_id' => (int)($account['store_id'] ?? 0) ?: (int)$row['store_id'],
            'first_order_only' => 0,
            'note' => (string)__('Asked on #%1', $id),
        ];
    }

    protected function _prepareForm()
    {
        $previous = (array)$this->_backendSession->getData(SendPost::FORM_DATA, true);
        $form = $this->_formFactory->create([
            'data' => ['id' => 'edit_form', 'action' => $this->getUrl('*/*/sendPost'), 'method' => 'post'],
        ]);
        $form->setUseContainer(true);

        $fieldset = $form->addFieldset('send_fieldset', [
            'legend' => __('Code'),
            'comment' => __('The code is generated from the chosen rule and emailed at once. It works only with this email address and only once.'),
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
            'note' => '<span id="smc-nlc-rule-note"></span>',
            // what the chosen rule gives, swapped when another rule is chosen
            'after_element_html' => $this->ruleNoteScript(),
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

        $form->setValues($previous + $this->fromRequest() + [
            'rule_id' => $this->config->getRuleId(),
            'validity_days' => 30,
            'validity_hours' => 0,
            'first_order_only' => 0,
        ]);
        $this->setForm($form);

        return parent::_prepareForm();
    }
}
