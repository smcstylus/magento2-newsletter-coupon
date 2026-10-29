<?php
/**
 * SMCstylus_NewsletterCoupon – The popup's subscription request, answered in JSON.
 *
 * Nobody is subscribed here: the address gets a confirmation link (Model\Confirmation).
 * A hidden field catches robots; every valid request reads the same reply.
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
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\NewsletterCoupon\Model\Code;
use SMCstylus\NewsletterCoupon\Model\Config;
use SMCstylus\NewsletterCoupon\Model\Confirmation;

class Index implements HttpPostActionInterface
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var JsonFactory */
    private JsonFactory $jsonFactory;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var Config */
    private Config $config;

    /** @var Confirmation */
    private Confirmation $confirmation;

    /**
     * @param RequestInterface $request
     * @param JsonFactory $jsonFactory
     * @param StoreManagerInterface $storeManager
     * @param Config $config
     * @param Confirmation $confirmation
     */
    public function __construct(
        RequestInterface $request,
        JsonFactory $jsonFactory,
        StoreManagerInterface $storeManager,
        Config $config,
        Confirmation $confirmation
    ) {
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->storeManager = $storeManager;
        $this->config = $config;
        $this->confirmation = $confirmation;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $storeId = (int)$this->storeManager->getStore()->getId();
        if (!$this->config->isPopupEnabled($storeId)) {
            return $this->reply(false, (string)__('Something went wrong with the subscription.'));
        }
        // a field people never see: only robots fill it in
        if (trim((string)$this->request->getPost('website')) !== '') {
            return $this->reply(true, $this->confirmation->getReply($storeId));
        }
        try {
            // a visitor's name goes into an email to an address they have not proven: letters only
            $this->confirmation->request(
                (string)$this->request->getPost('email'),
                Code::cleanName((string)$this->request->getPost('name')),
                $storeId,
                Code::REQUEST_POPUP,
                $this->confirmation->popupConsentText($storeId)
            );
        } catch (LocalizedException $e) {
            return $this->reply(false, $e->getMessage());
        }

        return $this->reply(true, $this->confirmation->getReply($storeId));
    }

    private function reply(bool $success, string $message): Json
    {
        return $this->jsonFactory->create()
            ->setData(['success' => $success, 'message' => trim(strip_tags($message))]);
    }
}
