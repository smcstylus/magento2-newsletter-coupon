<?php
/**
 * SMCstylus_NewsletterCoupon – Cart totals: the rule's label is shown once.
 *
 * Magento titles the discount row "Discount (label)" and, on the cart page, prints the coupon label again right after it.
 * For the module's rule the second copy is dropped when the title already holds it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */
declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Plugin;

use Magento\Quote\Api\Data\TotalsInterface;
use Magento\Quote\Model\Cart\CartTotalRepository;
use Magento\SalesRule\Model\CouponFactory;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\NewsletterCoupon\Model\Config;

class CartTotalsLabel
{
    /** @var Config */
    private Config $config;
    /** @var CouponFactory */
    private CouponFactory $couponFactory;
    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * @param Config $config
     * @param CouponFactory $couponFactory
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(Config $config, CouponFactory $couponFactory, StoreManagerInterface $storeManager)
    {
        $this->config = $config;
        $this->couponFactory = $couponFactory;
        $this->storeManager = $storeManager;
    }

    /**
     * Runs after Magento's own coupon_label plugin (sortOrder in di.xml).
     *
     * @param CartTotalRepository $subject
     * @param TotalsInterface $result
     * @return TotalsInterface
     */
    public function afterGet(CartTotalRepository $subject, TotalsInterface $result): TotalsInterface
    {
        $ext = $result->getExtensionAttributes();
        $label = $ext === null ? '' : trim((string)$ext->getCouponLabel());
        $code = (string)$result->getCouponCode();
        if ($label === '' || $code === '') {
            return $result;
        }
        $storeId = (int)$this->storeManager->getStore()->getId();
        $ruleId = $this->config->getRuleId($storeId);
        if ($ruleId <= 0 || (int)$this->couponFactory->create()->loadByCode($code)->getRuleId() !== $ruleId) {
            return $result;
        }
        foreach ((array)$result->getTotalSegments() as $segment) {
            if ($segment->getCode() === 'discount' && str_contains((string)$segment->getTitle(), $label)) {
                $ext->setCouponLabel(null);
                break;
            }
        }
        return $result;
    }
}
