<?php
/**
 * SMCstylus_NewsletterCoupon – Cart page form: why one of the module's codes was refused.
 *
 * Magento's own "The coupon code is not valid" is replaced by the reason.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Plugin;

use Magento\Checkout\Controller\Cart\CouponPost;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Message\MessageInterface;
use SMCstylus\NewsletterCoupon\Model\Guard;

class CartCouponMessage
{
    /** @var Guard */
    private Guard $guard;

    /** @var CheckoutSession */
    private CheckoutSession $checkoutSession;

    /** @var ManagerInterface */
    private ManagerInterface $messageManager;

    /**
     * @param Guard $guard
     * @param CheckoutSession $checkoutSession
     * @param ManagerInterface $messageManager
     */
    public function __construct(Guard $guard, CheckoutSession $checkoutSession, ManagerInterface $messageManager)
    {
        $this->guard = $guard;
        $this->checkoutSession = $checkoutSession;
        $this->messageManager = $messageManager;
    }

    /**
     * @param CouponPost $subject
     * @param callable $proceed
     * @return mixed
     */
    public function aroundExecute(CouponPost $subject, callable $proceed)
    {
        $request = $subject->getRequest();
        $couponCode = trim((string)$request->getParam('coupon_code', ''));
        $result = $proceed();
        if ($request->getParam('remove') == 1 || !$this->guard->isOurs($couponCode)) {
            return $result;
        }
        $quote = $this->checkoutSession->getQuote();
        if (!$quote->getItemsCount() || $quote->getCouponCode() === $couponCode) {
            return $result;
        }
        $kept = array_filter(
            $this->messageManager->getMessages(true)->getItems(),
            static fn(MessageInterface $message) => $message->getType() !== MessageInterface::TYPE_ERROR
        );
        $this->messageManager->addMessages($kept);
        $this->messageManager->addErrorMessage(
            $this->guard->check($couponCode, $quote)
                ?? __('This code applies only to eligible products that are not already discounted.')
        );

        return $result;
    }
}
