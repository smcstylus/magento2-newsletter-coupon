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
