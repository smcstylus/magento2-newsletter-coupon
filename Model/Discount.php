<?php
/**
 * SMCstylus_NewsletterCoupon – The discount of a cart price rule, as the customer reads it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Model;

use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\RuleFactory;

class Discount
{
    /** @var RuleFactory */
    private RuleFactory $ruleFactory;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /** @var Rule[] */
    private array $rules = [];

    /**
     * @param RuleFactory $ruleFactory
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(RuleFactory $ruleFactory, PriceCurrencyInterface $priceCurrency)
    {
        $this->ruleFactory = $ruleFactory;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * "10%" or "20,00 €"; empty when the rule does not exist.
     */
    public function label(int $ruleId, ?int $storeId = null): string
    {
        $rule = $this->rule($ruleId);
        if (!$rule->getId()) {
            return '';
        }
        if ($this->isFreeDelivery($ruleId)) {
            return (string)__('free delivery');
        }
        $amount = (float)$rule->getDiscountAmount();
        if ($rule->getSimpleAction() === Rule::BY_PERCENT_ACTION) {
            return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.') . '%';
        }

        return (string)$this->priceCurrency->format($amount, false, PriceCurrencyInterface::DEFAULT_PRECISION, $storeId);
    }

    /**
     * Whether codes can be generated for the rule on a website: it exists, is active,
     * applies to the website and allows auto generation.
     */
    /**
     * A rule that gives no discount, only free shipping (for example "Free Delivery" codes sent one by one).
     */
    public function isFreeDelivery(int $ruleId): bool
    {
        $rule = $this->rule($ruleId);

        return $rule->getId() && (float)$rule->getDiscountAmount() <= 0 && (int)$rule->getSimpleFreeShipping() > 0;
    }

    public function canGenerate(int $ruleId, int $websiteId): bool
    {
        $rule = $this->rule($ruleId);

        return $rule->getId() && $rule->getIsActive()
            && in_array($websiteId, array_map('intval', (array)$rule->getWebsiteIds()), true)
            && ((int)$rule->getCouponType() === Rule::COUPON_TYPE_AUTO || $rule->getUseAutoGeneration());
    }

    /**
     * Replaces {{discount}} in a text.
     */
    public function fill(string $text, int $ruleId, ?int $storeId = null): string
    {
        return str_replace('{{discount}}', $this->label($ruleId, $storeId), $text);
    }

    private function rule(int $ruleId): Rule
    {
        return $this->rules[$ruleId] ??= $this->ruleFactory->create()->load($ruleId);
    }
}
