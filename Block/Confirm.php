<?php
/**
 * SMCstylus_NewsletterCoupon – The confirmation page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use SMCstylus\NewsletterCoupon\Model\Code;
use SMCstylus\NewsletterCoupon\Model\Confirmation;

class Confirm extends Template
{
    /** @var Confirmation */
    private Confirmation $confirmation;

    /** @var Code|null|false false until looked up */
    private $row = false;

    /**
     * @param Context $context
     * @param Confirmation $confirmation
     * @param array $data
     */
    public function __construct(Context $context, Confirmation $confirmation, array $data = [])
    {
        $this->confirmation = $confirmation;
        parent::__construct($context, $data);
    }

    /**
     * Whether the link is good: unused, recent, with the right token.
     */
    public function isValid(): bool
    {
        if ($this->row === false) {
            $this->row = $this->confirmation->find($this->getRequestId(), $this->getToken());
        }

        return $this->row !== null;
    }

    public function getRequestId(): int
    {
        return (int)$this->getRequest()->getParam('id');
    }

    public function getToken(): string
    {
        return (string)$this->getRequest()->getParam('token');
    }

    public function getEmail(): string
    {
        return $this->isValid() ? (string)$this->row->getData('email') : '';
    }

    public function getPostUrl(): string
    {
        return $this->getUrl('smcnewslettercoupon/subscribe/confirmPost');
    }
}
