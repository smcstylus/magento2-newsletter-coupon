<?php
/**
 * SMCstylus_NewsletterCoupon – A new subscriber gets a code.
 *
 * Never stops the subscription: a failure is logged and the subscriber stays subscribed.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Newsletter\Model\Subscriber;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\NewsletterCoupon\Model\Issuer;

class IssueOnSubscribe implements ObserverInterface
{
    /** @var Issuer */
    private Issuer $issuer;

    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param Issuer $issuer
     * @param LoggerManager $loggerManager
     */
    public function __construct(Issuer $issuer, LoggerManager $loggerManager)
    {
        $this->issuer = $issuer;
        $this->loggerManager = $loggerManager;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $subscriber = $observer->getEvent()->getData('subscriber');
        if (!$subscriber instanceof Subscriber) {
            return;
        }
        try {
            $this->issuer->onSubscriber($subscriber);
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_NewsletterCoupon')
                ->error('No code for subscriber ' . $subscriber->getId() . ': ' . $e->getMessage());
        }
    }
}
