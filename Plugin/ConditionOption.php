<?php
/**
 * SMCstylus_NewsletterCoupon – Adds "Product Has a Catalog Discount" to the cart rules' Actions conditions.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Plugin;

use Magento\SalesRule\Model\Rule\Condition\Product\Combine;
use SMCstylus\NewsletterCoupon\Model\Rule\Condition\CatalogDiscount;

class ConditionOption
{
    /**
     * @param Combine $subject
     * @param array $result
     * @return array
     */
    public function afterGetNewChildSelectOptions(Combine $subject, $result)
    {
        $result[] = [
            'label' => __('Price'),
            'value' => [[
                'value' => CatalogDiscount::class . '|' . CatalogDiscount::ATTRIBUTE,
                'label' => __('Product Has a Catalog Discount'),
            ]],
        ];

        return $result;
    }
}
