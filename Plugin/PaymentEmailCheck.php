<?php
/**
 * SMCstylus_NewsletterCoupon – Refuse the payment step while the cart's code does not fit the address.
 *
 * Without it, totals collected with the new email drop the code silently: the checkout still shows the
 * discount, the order is placed at full price, or a card authenticated (3-D Secure) for the discounted
 * amount is rejected by the gateway. Here the customer gets the reason before the payment.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Plugin;

use Magento\Checkout\Api\GuestPaymentInformationManagementInterface;
use Magento\Checkout\Api\PaymentInformationManagementInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use Magento\Quote\Model\Quote;
use SMCstylus\NewsletterCoupon\Model\Guard;

class PaymentEmailCheck
{
    /** @var Guard */
    private Guard $guard;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $quoteRepository;

    /** @var MaskedQuoteIdToQuoteIdInterface */
    private MaskedQuoteIdToQuoteIdInterface $maskedQuoteId;

    /**
     * @param Guard $guard
     * @param CartRepositoryInterface $quoteRepository
     * @param MaskedQuoteIdToQuoteIdInterface $maskedQuoteId
     */
    public function __construct(
        Guard $guard,
        CartRepositoryInterface $quoteRepository,
        MaskedQuoteIdToQuoteIdInterface $maskedQuoteId
    ) {
        $this->guard = $guard;
        $this->quoteRepository = $quoteRepository;
        $this->maskedQuoteId = $maskedQuoteId;
    }

    /**
     * Guest (masked cart id, email, payment, billing) or customer (cart id, payment, billing).
     *
     * @param GuestPaymentInformationManagementInterface|PaymentInformationManagementInterface $subject
     * @param mixed ...$args
     * @return null
     * @throws LocalizedException
     */
    public function beforeSavePaymentInformation($subject, ...$args)
    {
        if ($subject instanceof GuestPaymentInformationManagementInterface) {
            $quote = $this->quoteRepository->getActive($this->maskedQuoteId->execute((string)$args[0]));
            $this->assert($quote, (string)($args[1] ?? ''));

            return null;
        }
        $quote = $this->quoteRepository->getActive((int)$args[0]);
        $billingAddress = $args[2] ?? null;
        $email = (string)$quote->getCustomerEmail();
        if ($email === '' && $billingAddress instanceof AddressInterface) {
            $email = (string)$billingAddress->getEmail();
        }
        $this->assert($quote, $email);

        return null;
    }

    /**
     * @param GuestPaymentInformationManagementInterface|PaymentInformationManagementInterface $subject
     * @param mixed ...$args
     * @return null
     * @throws LocalizedException
     */
    public function beforeSavePaymentInformationAndPlaceOrder($subject, ...$args)
    {
        return $this->beforeSavePaymentInformation($subject, ...$args);
    }

    /**
     * @throws LocalizedException
     */
    private function assert(Quote $quote, string $email): void
    {
        $couponCode = (string)$quote->getCouponCode();
        $reason = $this->guard->check($couponCode, $quote, $email);
        if ($reason !== null) {
            throw new LocalizedException(
                __('Discount code %1: %2 Correct the email address or remove the code.', $couponCode, $reason)
            );
        }
    }
}
