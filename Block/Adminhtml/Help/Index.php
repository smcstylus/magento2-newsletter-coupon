<?php
/**
 * SMCstylus_NewsletterCoupon – Help page block.
 *
 * The manual. Content only: the shared template in SMCstylus_MainCore turns
 * these sections into the page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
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
    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_newsletter_coupon']);
    }

    /**
     * @inheritdoc
     */
    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smcnewslettercoupon/about/index');
    }

    /**
     * @inheritdoc
     */
    public function getDocSections(): array
    {
        return [
            [
                'id' => 'rule',
                'title' => (string)__('1. The cart price rule'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The discount itself is a Magento cart price rule, so everything Magento offers there applies: percentage or fixed amount, websites, customer groups, the products it is for. Create it under Marketing > Cart Price Rules:')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Coupon: Specific Coupon, with "Use Auto Generation" ticked. Each code is generated from the rule when it is sent.'),
                        (string)__('Uses per Coupon: 1. Uses per Customer: 1.'),
                        (string)__('Customer Groups: all those who can buy, NOT LOGGED IN included (guests).'),
                        (string)__('Actions > Apply: Percent of product price discount, with the percentage.'),
                        (string)__('Actions > "Apply the rule only to cart items matching the following conditions": "Product Has a Catalog Discount is No" (under Price), plus any category conditions, e.g. "Category is not Samples, Accessories".'),
                        (string)__('Discard subsequent rules: Yes, so no other rule adds to the discount.'),
                        (string)__('Labels: a label for every store view, in its language (for example "Newsletter coupon"). The cart and the order show it as "Discount (label)"; without a label Magento shows the rule\'s description there instead.'),
                    ]],
                    ['type' => 'note', 'text' => (string)__('"Product Has a Catalog Discount" is Yes when the product sells below its regular price: a special price within its dates, a catalog price rule, or a tier price for the quantity in the cart. For configurable and bundle products the products actually bought are checked. Magento accepts one coupon code per cart, so the code never adds to another code.')],
                ],
            ],
            [
                'id' => 'settings',
                'title' => (string)__('2. Settings, per store view'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Stores > Configuration > SMCstylus > Newsletter Coupon. Every setting can differ per website and store view: one store can give 10% and another 15%, with its own rule.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Codes: enable, the rule, and how long a code is valid: days (0 to 90) and hours; both 0 for a code that does not expire.'),
                        (string)__('Code Valid Again when the Order Is Cancelled: No (default) keeps the code used; Yes frees it until it expires.'),
                        (string)__('Email: the template (Marketing > Email Templates, based on "Newsletter Coupon: Your Code") and the sender.'),
                        (string)__('Popup: whether it is shown, after how many seconds, how many times it comes back on the next pages after being closed (in case it was closed by mistake) and how many days it stays away after that, the optional first-name field, and the texts. {{discount}} becomes the rule\'s discount.'),
                    ]],
                ],
            ],
            [
                'id' => 'who',
                'title' => (string)__('3. Who gets a code'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The popup and every newsletter form of the store (the footer, CMS blocks: anything posting to newsletter/subscriber/new) do not subscribe anyone. They email the address a confirmation link; the address is subscribed when its owner opens the link and presses the button on the page, and a new subscriber then gets the code. The visitor always reads the same reply, so it never tells whether an address was subscribed or had orders.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('An address already subscribed gets no email at all.'),
                        (string)__('One confirmation email per address: an address that already asked, confirmed or got a code gets no other, and a new request changes nothing. The link works once and for 7 days; requests nobody confirmed are deleted after 7 days, and only then can the address ask again.'),
                        (string)__('The link opens a page with a button: mail scanners that open links do not subscribe anyone.'),
                        (string)__('Someone who confirmed once and then unsubscribed can subscribe again, with no new code: one confirmation email per unsubscription.'),
                        (string)__('Proof of consent is kept with each request: where it came from (popup or newsletter form), the time and visitor address of the request and of the confirmation, and the popup texts the visitor saw. The codes grid shows the source and both addresses.'),
                        (string)__('A new account with the newsletter box ticked is subscribed as Magento does it, and gets the code at once.'),
                    ]],
                    ['type' => 'ul', 'items' => [
                        (string)__('Nothing for existing subscribers, nor for anyone who unsubscribes and subscribes again.'),
                        (string)__('Nothing for an address, or a customer account, that already has an order (cancelled orders do not count), unless Also Customers Who Ordered Before is Yes: then the code is valid on the next order.'),
                        (string)__('One code per address in its life. Addresses are compared without case, +tags and, for Gmail, dots: jane.doe+shop@gmail.com is janedoe@gmail.com.'),
                    ]],
                ],
            ],
            [
                'id' => 'use',
                'title' => (string)__('4. Using the code'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The customer enters the code in the cart or at checkout. It is refused, with the reason, when it was used already, when it has expired, when the order\'s email is not the one the code was sent to, or, for a first-order code, when the address already has an order. A guest\'s cart has no email yet: those two checks run again when the order is placed, and the order is stopped with the reason until the code is removed.')],
                    ['type' => 'p', 'text' => (string)__('When no product in the cart qualifies (all discounted, or outside the rule\'s categories) the customer reads that the code applies only to eligible products that are not already discounted.')],
                    ['type' => 'note', 'text' => (string)__('Magento itself frees a coupon when its order is cancelled. The module keeps its own record, so a used code stays used unless "Code Valid Again when the Order Is Cancelled" is Yes.')],
                ],
            ],
            [
                'id' => 'manual',
                'title' => (string)__('5. Sending a code by hand'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('SMCstylus Tools > Newsletter Coupon > Send a Code: an address, an optional name, the store view (the email\'s language), the rule, the validity, whether it is for a first order only, and a note for yourself. The code is generated and emailed at once, and works only with that address.')],
                ],
            ],
            [
                'id' => 'codes',
                'title' => (string)__('6. The list of codes'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('SMCstylus Tools > Newsletter Coupon > Codes lists every code: name, email, code, store view, source, whether the email left, expiry, when it was used and on which order. Filter and export to CSV. A subscription waiting for confirmation shows without a code.')],
                    ['type' => 'warn', 'text' => (string)__('The list holds names and email addresses: give the role only to people who may see customer data.')],
                ],
            ],
            [
                'id' => 'abuse',
                'title' => (string)__('7. Protection'),
                'blocks' => [
                    ['type' => 'ul', 'items' => [
                        (string)__('Nobody is subscribed without confirming from their own mailbox, and an address already subscribed gets no email.'),
                        (string)__('A hidden field catches robots, and one visitor address can try 20 times an hour. Behind Cloudflare the visitor\'s own address counts: Cloudflare\'s CF-Connecting-IP header, believed only when the request really comes from Cloudflare\'s networks.'),
                        (string)__('One confirmation email per address (again only after an unconfirmed link expired) and one code email in its life, so the forms cannot be used to send mail repeatedly.'),
                    ]],
                    ['type' => 'note', 'text' => (string)__('With SMCstylus Google Captcha the popup can be protected too, without changing either module: in its custom forms add the selector .smc-nlc__form and the path /smcnewslettercoupon/subscribe/index (per store view if needed). Remove the two lines to turn it off. The popup sends the captcha\'s token with the form and asks for a new one on every try.')],
                ],
            ],
            [
                'id' => 'urls',
                'title' => (string)__('8. Address of the vouchers page'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The vouchers page is part of the customer account. Its address is a setting for each store view (Storefront URLs > My Vouchers Page): write the word in that store\'s language, and the links in the shop and in emails use it as /<key>.')],
                    ['type' => 'note', 'text' => (string)__('A key that is empty, or not made of lowercase letters, digits and hyphens, falls back to `vouchers`. The native address `/customer/account/?section=vouchers` keeps working.')],
                ],
            ],
        ];
    }
}
