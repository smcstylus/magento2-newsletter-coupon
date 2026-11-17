<?php
/**
 * SMCstylus_NewsletterCoupon – "customer" section: whether the signed-in customer is already subscribed, so the
 * popup stays closed for them (the popup sits on cached pages and asks the section, not the server).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */
declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Plugin;

use Magento\Customer\CustomerData\Customer;
use Magento\Customer\Model\Session;
use Magento\Newsletter\Model\SubscriberFactory;
use Magento\Store\Model\StoreManagerInterface;

class CustomerSubscribed
{
    public function __construct(
        private readonly Session $customerSession,
        private readonly SubscriberFactory $subscriberFactory,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @param Customer $subject
     * @param array $result
     * @return array
     */
    public function afterGetSectionData(Customer $subject, array $result): array
    {
        $customerId = (int)$this->customerSession->getCustomerId();
        if (!$customerId || empty($result)) {
            return $result;
        }
        $result['smc_nl_subscribed'] = $this->subscriberFactory->create()
            ->loadByCustomer($customerId, (int)$this->storeManager->getStore()->getWebsiteId())
            ->isSubscribed();

        return $result;
    }
}
