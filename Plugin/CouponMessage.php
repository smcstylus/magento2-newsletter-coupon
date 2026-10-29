<?php
/**
 * SMCstylus_NewsletterCoupon – Checkout and REST: why one of the module's codes was refused.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Plugin;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\CouponManagement;
use SMCstylus\NewsletterCoupon\Model\Guard;

class CouponMessage
{
    /** @var Guard */
    private Guard $guard;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $quoteRepository;

    /**
     * @param Guard $guard
     * @param CartRepositoryInterface $quoteRepository
     */
    public function __construct(Guard $guard, CartRepositoryInterface $quoteRepository)
    {
        $this->guard = $guard;
        $this->quoteRepository = $quoteRepository;
    }

    /**
     * @param CouponManagement $subject
     * @param callable $proceed
     * @param int $cartId
     * @param string $couponCode
     * @return bool
     * @throws NoSuchEntityException
     */
    public function aroundSet(CouponManagement $subject, callable $proceed, $cartId, $couponCode)
    {
        try {
            return $proceed($cartId, $couponCode);
        } catch (NoSuchEntityException $e) {
            $couponCode = trim((string)$couponCode);
            if (!$this->guard->isOurs($couponCode)) {
                throw $e;
            }
            $quote = $this->quoteRepository->getActive($cartId);
            if (!$quote->getItemsCount()) {
                throw $e;
            }
            throw new NoSuchEntityException(
                $this->guard->check($couponCode, $quote)
                    ?? __('This code applies only to eligible products that are not already discounted.')
            );
        }
    }
}
