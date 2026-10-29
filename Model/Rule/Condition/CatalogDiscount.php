<?php
/**
 * SMCstylus_NewsletterCoupon – Cart rule condition "Product Has a Catalog Discount".
 *
 * A cart item has a catalog discount when its product sells below its regular
 * price: a special price in its dates, a catalog price rule, or a tier price
 * for the quantity in the cart. For a configurable or bundle item the products
 * actually bought are checked.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Model\Rule\Condition;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Catalog\Pricing\Price\RegularPrice;
use Magento\Framework\Model\AbstractModel;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Rule\Model\Condition\AbstractCondition;

class CatalogDiscount extends AbstractCondition
{
    public const ATTRIBUTE = 'smc_catalog_discount';

    /**
     * @inheritdoc
     */
    public function loadAttributeOptions()
    {
        $this->setAttributeOption([self::ATTRIBUTE => __('Product Has a Catalog Discount')]);

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getInputType()
    {
        return 'select';
    }

    /**
     * @inheritdoc
     */
    public function getValueElementType()
    {
        return 'select';
    }

    /**
     * @inheritdoc
     */
    public function getValueSelectOptions()
    {
        return [
            ['value' => '0', 'label' => __('No')],
            ['value' => '1', 'label' => __('Yes')],
        ];
    }

    /**
     * @inheritdoc
     */
    public function validate(AbstractModel $model)
    {
        if (!$model instanceof AbstractItem) {
            return false;
        }

        return $this->validateAttribute(self::hasDiscount($model) ? '1' : '0');
    }

    /**
     * Whether the item, or any product bought through it, sells below its regular price.
     */
    public static function hasDiscount(AbstractItem $item): bool
    {
        $qty = max(1.0, (float)$item->getTotalQty());
        $products = [];
        foreach ((array)$item->getChildren() as $child) {
            $products[] = $child->getProduct();
        }
        if (!$products) {
            $products[] = $item->getProduct();
        }
        foreach ($products as $product) {
            if ($product instanceof Product && self::productHasDiscount($product, $qty)) {
                return true;
            }
        }

        return false;
    }

    private static function productHasDiscount(Product $product, float $qty): bool
    {
        $priceInfo = $product->getPriceInfo();
        $regular = (float)$priceInfo->getPrice(RegularPrice::PRICE_CODE)->getValue();
        if ($regular <= 0) {
            return false;
        }
        // special price and catalog rules; the base price adds the tier price for the cart quantity
        $final = (float)$priceInfo->getPrice(FinalPrice::PRICE_CODE)->getValue();
        $base = (float)$product->getPriceModel()->getBasePrice($product, $qty);

        return min($final, $base) < $regular - 0.0001;
    }
}
