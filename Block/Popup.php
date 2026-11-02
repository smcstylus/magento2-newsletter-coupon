<?php
/**
 * SMCstylus_NewsletterCoupon – The subscription popup.
 *
 * Cached with the page: whether it opens is decided in the browser.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use SMCstylus\NewsletterCoupon\Model\Config;
use SMCstylus\NewsletterCoupon\Model\Discount;

class Popup extends Template
{
    /** @var Config */
    private Config $config;

    /** @var Discount */
    private Discount $discount;

    /**
     * @param Context $context
     * @param Config $config
     * @param Discount $discount
     * @param array $data
     */
    public function __construct(Context $context, Config $config, Discount $discount, array $data = [])
    {
        $this->config = $config;
        $this->discount = $discount;
        parent::__construct($context, $data);
    }

    /**
     * A popup text with {{discount}} filled in: title, text, button, note.
     */
    public function getText(string $field): string
    {
        $storeId = $this->storeId();

        // the default texts have translations; a text typed in the admin has none and stays as typed
        $text = $this->config->getPopup($field, $storeId);

        return $this->discount->fill($text !== '' ? (string)__($text) : '', $this->config->getRuleId($storeId), $storeId);
    }

    public function asksName(): bool
    {
        return (bool)$this->config->getPopup('ask_name', $this->storeId());
    }

    /**
     * Settings for the popup's script.
     */
    public function getWidgetConfig(): array
    {
        $storeId = $this->storeId();

        return [
            'url' => $this->getUrl('smcnewslettercoupon/subscribe/index'),
            'delay' => (int)$this->config->getPopup('delay', $storeId),
            'repeatDays' => (int)$this->config->getPopup('repeat_days', $storeId),
            'closeRetries' => max(0, min(5, (int)$this->config->getPopup('close_retries', $storeId))),
            'errorText' => (string)__('Something went wrong with the subscription.'),
        ];
    }

    /**
     * @inheritdoc
     */
    protected function _toHtml()
    {
        return $this->config->isPopupEnabled($this->storeId()) ? parent::_toHtml() : '';
    }

    private function storeId(): int
    {
        return (int)$this->_storeManager->getStore()->getId();
    }
}
