<?php
/**
 * SMCstylus_NewsletterCoupon – About page block.
 *
 * What the module does and how it stands on this store. Everything else comes
 * from SMCstylus_MainCore.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Block\Adminhtml\About;

use Magento\Backend\Block\Template\Context;
use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;
use SMCstylus\MainCore\Helper\ModuleMeta;
use SMCstylus\MainCore\Model\PluginFeed;
use SMCstylus\NewsletterCoupon\Model\ResourceModel\Code as CodeResource;

class Index extends AbstractAbout
{
    /** @var CodeResource */
    private CodeResource $codeResource;

    /**
     * @param Context $context
     * @param ModuleMeta $moduleMeta
     * @param PluginFeed $pluginFeed
     * @param CodeResource $codeResource
     * @param array $data
     */
    public function __construct(
        Context $context,
        ModuleMeta $moduleMeta,
        PluginFeed $pluginFeed,
        CodeResource $codeResource,
        array $data = []
    ) {
        $this->codeResource = $codeResource;
        parent::__construct($context, $moduleMeta, $pluginFeed, $data);
    }

    /**
     * @inheritdoc
     */
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_NewsletterCoupon';
    }

    /**
     * @inheritdoc
     */
    public function getIconClass(): string
    {
        return 'ri-coupon-3-line';
    }

    /**
     * @inheritdoc
     */
    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smcnewslettercoupon/help/index');
    }

    /**
     * @inheritdoc
     */
    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_newsletter_coupon']);
    }

    /**
     * @inheritdoc
     */
    public function getCapabilityGroups(): array
    {
        return [
            [
                'label' => (string)__('On this store'),
                'items' => $this->status(),
            ],
            [
                'label' => (string)__('What it does'),
                'items' => [
                    ['icon' => 'ri-window-line', 'title' => (string)__('A popup'), 'text' => (string)__('Offers the discount for subscribing, after a few seconds, with texts per store view. Not shown in the cart and the checkout.')],
                    ['icon' => 'ri-mail-send-line', 'title' => (string)__('One code per address'), 'text' => (string)__('The popup and the newsletter forms send a confirmation link; once the owner confirms, a new subscriber with no orders gets a unique code. Already subscribed: no email. +tags and Gmail dots do not make a new address.')],
                    ['icon' => 'ri-lock-line', 'title' => (string)__('Tied to the address'), 'text' => (string)__('The code works once, with the address it was sent to, on a first order, before it expires.')],
                    ['icon' => 'ri-price-tag-3-line', 'title' => (string)__('No double discounts'), 'text' => (string)__('The rule condition "Product Has a Catalog Discount is No" leaves out products with a special price, a catalog rule or a tier price.')],
                    ['icon' => 'ri-user-shared-line', 'title' => (string)__('Codes by hand'), 'text' => (string)__('Send a Code generates a code for any address, with its own discount and validity.')],
                    ['icon' => 'ri-table-line', 'title' => (string)__('Every code listed'), 'text' => (string)__('Name, email, code, expiry and the order it was used on, with CSV export.')],
                ],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function getSetupSteps(): array
    {
        return [
            ['title' => (string)__('Create the cart price rule'), 'text' => (string)__('Marketing > Cart Price Rules: Specific Coupon with Use Auto Generation, Uses per Coupon 1, the discount, and in Actions "Product Has a Catalog Discount is No" plus the categories it is for.')],
            ['title' => (string)__('Choose it per store view'), 'text' => (string)__('Stores > Configuration > SMCstylus > Newsletter Coupon: enable, choose the rule, the validity and the popup texts.')],
            ['title' => (string)__('Check the email'), 'text' => (string)__('Subscribe with an address of yours, then find the code under SMCstylus Tools > Newsletter Coupon > Codes.')],
        ];
    }

    /**
     * Status cards for this store.
     */
    private function status(): array
    {
        $connection = $this->codeResource->getConnection();
        $table = $this->codeResource->getMainTable();
        $issued = (int)$connection->fetchOne(
            $connection->select()->from($table, ['COUNT(*)'])->where('coupon_code IS NOT NULL')
        );
        $used = (int)$connection->fetchOne(
            $connection->select()->from($table, ['COUNT(*)'])->where('order_id IS NOT NULL')
        );

        return [
            ['icon' => 'ri-coupon-3-line', 'title' => (string)__('%1 codes issued', $issued), 'text' => (string)__('By subscription and by hand, on every store view.')],
            ['icon' => 'ri-shopping-bag-3-line', 'title' => (string)__('%1 codes used', $used), 'text' => (string)__('See SMCstylus Tools > Newsletter Coupon > Codes.')],
        ];
    }
}
