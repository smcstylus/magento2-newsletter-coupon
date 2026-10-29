<?php
/**
 * SMCstylus_NewsletterCoupon – The store's own newsletter forms go through the same confirmation.
 *
 * Every form posting to newsletter/subscriber/new (the footer, CMS blocks, the
 * theme's) asks for a confirmation link instead of subscribing at once, and reads
 * the same reply as the popup. Off when the module is off for the store view:
 * Magento's controller then runs as it is.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Plugin;

use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Newsletter\Controller\Subscriber\NewAction;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\NewsletterCoupon\Model\Config;
use SMCstylus\NewsletterCoupon\Model\Confirmation;

class NewsletterForm
{
    /** @var Config */
    private Config $config;

    /** @var Confirmation */
    private Confirmation $confirmation;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var ManagerInterface */
    private ManagerInterface $messageManager;

    /** @var RedirectFactory */
    private RedirectFactory $redirectFactory;

    /** @var RedirectInterface */
    private RedirectInterface $redirect;

    /**
     * @param Config $config
     * @param Confirmation $confirmation
     * @param StoreManagerInterface $storeManager
     * @param ManagerInterface $messageManager
     * @param RedirectFactory $redirectFactory
     * @param RedirectInterface $redirect
     */
    public function __construct(
        Config $config,
        Confirmation $confirmation,
        StoreManagerInterface $storeManager,
        ManagerInterface $messageManager,
        RedirectFactory $redirectFactory,
        RedirectInterface $redirect
    ) {
        $this->config = $config;
        $this->confirmation = $confirmation;
        $this->storeManager = $storeManager;
        $this->messageManager = $messageManager;
        $this->redirectFactory = $redirectFactory;
        $this->redirect = $redirect;
    }

    /**
     * @param NewAction $subject
     * @param callable $proceed
     * @return mixed
     */
    public function aroundExecute(NewAction $subject, callable $proceed)
    {
        $request = $subject->getRequest();
        $storeId = (int)$this->storeManager->getStore()->getId();
        if (!$this->config->isEnabled($storeId) || !$request->isPost()) {
            return $proceed();
        }
        try {
            $this->confirmation->request((string)$request->getPost('email'), '', $storeId);
            $this->messageManager->addSuccessMessage($this->confirmation->getReply($storeId));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $this->redirectFactory->create()->setUrl($this->redirect->getRedirectUrl());
    }
}
