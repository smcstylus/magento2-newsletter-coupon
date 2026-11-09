<?php
/**
 * SMCstylus_NewsletterCoupon – Cart price rules that can generate codes.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\SalesRule\Model\ResourceModel\Rule\CollectionFactory;
use Magento\SalesRule\Model\Rule;

class Rules implements OptionSourceInterface
{
    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(CollectionFactory $collectionFactory)
    {
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * What a code of each rule gives, for the note under the rule on Send a Code.
     *
     * @return array<string, string> rule id => text
     */
    public function describe(): array
    {
        $out = [];
        foreach ($this->collectionFactory->create()->addFieldToFilter(
            ['coupon_type', 'use_auto_generation'],
            [['eq' => Rule::COUPON_TYPE_AUTO], ['eq' => 1]]
        ) as $rule) {
            $amount = rtrim(rtrim(number_format((float)$rule->getDiscountAmount(), 2, '.', ''), '0'), '.');
            $text = (float)$rule->getDiscountAmount() <= 0 && (int)$rule->getSimpleFreeShipping() > 0
                ? (string)__('A code for free delivery: the order ships for free, the products keep their price.')
                : (string)__('A code for %1 off the products the rule applies to.', $amount . ($rule->getSimpleAction() === Rule::BY_PERCENT_ACTION ? '%' : ''));
            if (!$rule->getIsActive()) {
                $text .= ' ' . __('The rule is inactive: the code will be refused until it is active again.');
            }
            $out[(string)$rule->getId()] = $text;
        }

        return $out;
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $rules = $this->collectionFactory->create()
            ->addFieldToFilter(
                ['coupon_type', 'use_auto_generation'],
                [['eq' => Rule::COUPON_TYPE_AUTO], ['eq' => 1]]
            )
            ->setOrder('name', 'ASC');
        $options = [['value' => '', 'label' => __('-- Choose a rule --')]];
        foreach ($rules as $rule) {
            $amount = rtrim(rtrim(number_format((float)$rule->getDiscountAmount(), 2, '.', ''), '0'), '.');
            $label = (float)$rule->getDiscountAmount() <= 0 && (int)$rule->getSimpleFreeShipping() > 0
                ? sprintf('%s (%s)', $rule->getName(), __('free delivery'))
                : sprintf('%s (%s%s)', $rule->getName(), $amount, $rule->getSimpleAction() === Rule::BY_PERCENT_ACTION ? '%' : '');
            $options[] = [
                'value' => $rule->getId(),
                'label' => $rule->getIsActive() ? $label : (string)__('%1 - inactive', $label),
            ];
        }

        return $options;
    }
}
