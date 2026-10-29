<?php
/**
 * SMCstylus_NewsletterCoupon – The owner of the address confirms the subscription.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Controller\Subscribe;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\NewsletterCoupon\Model\Confirmation;

class ConfirmPost implements HttpPostActionInterface
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var RedirectFactory */
    private RedirectFactory $redirectFactory;

    /** @var ManagerInterface */
    private ManagerInterface $messageManager;

    /** @var Confirmation */
    private Confirmation $confirmation;

    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param RequestInterface $request
     * @param RedirectFactory $redirectFactory
     * @param ManagerInterface $messageManager
     * @param Confirmation $confirmation
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        RequestInterface $request,
        RedirectFactory $redirectFactory,
        ManagerInterface $messageManager,
        Confirmation $confirmation,
        LoggerManager $loggerManager
    ) {
        $this->request = $request;
        $this->redirectFactory = $redirectFactory;
        $this->messageManager = $messageManager;
        $this->confirmation = $confirmation;
        $this->loggerManager = $loggerManager;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $row = $this->confirmation->find((int)$this->request->getParam('id'), (string)$this->request->getParam('token'));
        if (!$row) {
            $this->messageManager->addErrorMessage(__('This confirmation link is not valid any more. Subscribe again to get a new one.'));

            return $this->redirectFactory->create()->setPath('');
        }
        try {
            $issued = $this->confirmation->confirm($row);
            $this->messageManager->addSuccessMessage(__('Your subscription is confirmed. Thank you!'));
            if ($issued) {
                $this->messageManager->addSuccessMessage(__('Your discount code is on its way to your inbox.'));
            }
        } catch (\Exception $e) {
            $this->loggerManager->getForModule('SMCstylus_NewsletterCoupon')
                ->error('Confirmation failed: ' . $e->getMessage(), ['code_id' => $row->getId()]);
            $this->messageManager->addErrorMessage(__('Something went wrong with the subscription.'));
        }

        return $this->redirectFactory->create()->setPath('');
    }
}
