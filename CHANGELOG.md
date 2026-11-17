# Changelog

All notable changes to this module are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.8.1] - 2026-11-17

### Fixed

- The popup no longer opens for a signed-in customer who is already subscribed to the newsletter. The `customer` section tells it (`smc_nl_subscribed`), so it also works on pages from the full page cache; the section is reloaded when the subscription changes (account newsletter page, confirmation link).

## [1.8.0] - 2026-11-17

### Added

- Settings > Storefront URLs > My Vouchers Page: the address of the customer's vouchers page for each store view, in its language (default `vouchers`). The native `/customer/account/?section=vouchers` keeps working.
- Requires SMCstylus_MainCore 1.31.0 or later (localized module pages).

## [1.7.0] - 2026-11-14

### Added

- Admin: a tab bar at the top of every page of the module, with the same entries as its menu and in the same order (also on its Settings page in Stores > Configuration). The current page is marked, and an admin only sees the tabs of the pages their role may open.
- Requires SMCstylus_MainCore 1.30.5 or later (the tab bar, with the page buttons on the same row).

### Changed

- Admin menu: "Configuration" is now "Settings", like in the other SMCstylus modules.

## [1.6.0] - 2026-11-10

### Added

- Payment step check: when the payment is submitted (guest or customer), a code that does not fit the address is refused with the reason — "Discount code X: This code was sent to joh***@yahoo.com. Use it with that email address. Correct the email address or remove the code." Before, the totals dropped the code silently: the checkout still showed the discount, the order was placed at full price, or the gateway rejected a card authenticated (3-D Secure) for the discounted amount.
- Checkout email hint: under the email fields, "Did you mean …@yahoo.com?" for a mistyped domain — an ending that is not a real top-level domain (IANA list, `view/frontend/web/js/tlds.js`) becomes the nearest common one, and about 115 mailbox providers catch typos in the name; "Check the address: .xyz is not a valid domain ending." when nothing fits. Texts in en/ro/fr/de/it.

### Changed

- "Sent to another address" now names the masked address the code was sent to, in the cart, at checkout and when the order is placed.

## [1.5.0] - 2026-11-09

### Added

- Setting Also Customers Who Ordered Before (`smc_newsletter_coupon/general/past_buyers`, default No): someone who ordered before and subscribes for the first time also gets a code, valid on their next order.
- Codes grid: a Why Not column (waiting for the confirmation, ordered before, subscribed before or codes off, email not sent, a code sent in another row); Asked from shows Sent by hand, with whether the address is subscribed or unsubscribed now; an Action column with Send a code for someone who asked and has no code, which opens Send a Code with the address, the name, the store of the customer account and First Order Only No. No link when the address has a code in another row or is unsubscribed.
- Send a Code: the note under the rule says what a code of that rule gives, and follows the choice.

### Changed

- A first-order code counts only orders placed before it was issued: an order placed since without the code does not take it away.
- Send a Code and Help no longer say the person is not subscribed to the newsletter.

## [1.4.0] - 2026-11-04

### Added

- Free delivery codes: a cart price rule that gives no discount but free shipping (for example a "Free Delivery" rule with auto-generated codes) is named "free delivery" in the rule list of Send a code, and its email says so: subject "Your free delivery code", "Here is your code for free delivery on your next order" (or first order), without the line about products that are not already discounted. Texts in en/ro/fr/de/it.

### Changed

- The opening sentence of the code email comes from four flags (`intro_free_first`, `intro_free_next`, `intro_discount_first`, `intro_discount_next`), because Magento email templates cannot nest `{{if}}`. Customised copies of the template keep working with the old `first_order` variable.

## [1.3.1] - 2026-11-04

### Fixed

- Esc closes the popup only while it is open. When the popup had left the page without being closed (for example removed by another script), Esc still ran its close and moved the focus away from what the visitor was using, such as another dialog.

## [1.3.0] - 2026-11-02

- Popup setting "Show Again after Being Closed (times)", 0 to 5, default 3: a popup closed by
  mistake comes back on the next pages that many times before the days-long pause starts.

## [1.2.4] - 2026-11-02

- Cart page: the label of the module's cart price rule is shown once, not again right after
  "Discount (label)".
- Admin menu and role resources translated in Romanian, French, German and Italian.

## [1.2.3] - 2026-11-02

- Help and README: give the cart price rule a label for every store view, in its language. The cart
  and the order show it as "Discount (label)"; without one Magento shows the rule's description.

## [1.2.2] - 2026-10-31

- The popup button now reads "Subscribe to the newsletter" (translated) instead of "Send me the
  code": the button only starts the subscription, the code comes after the email confirmation.
  Stores that typed their own button text in the admin keep it.

## [1.2.1] - 2026-10-29

First public release, under the MIT licence. Needs SMCstylus Main Core 1.13.0 or later.

- Subscription popup with texts per store view; the popup and every newsletter form of the store
  subscribe an address only after its owner confirms by email, from a page with a button.
- One confirmation email per address and the same reply for every address; the confirmation email
  carries no offer.
- One unique, single-use discount code per new subscriber without orders, tied to the address,
  valid for a set time (up to 90 days, or never), first order only. Re-subscribing after an
  unsubscribe works, with no new code.
- Proof of consent with each request: source, time and visitor address of the request and of the
  confirmation, and the popup texts shown. Behind Cloudflare the visitor's own address is recorded.
- Cart price rule condition "Product Has a Catalog Discount" to keep the code off products with a
  special price, a catalog price rule or a tier price.
- Codes sent by hand from the admin, a grid of every code with CSV export, an option to free the
  code of a cancelled order.
- Translations: English, Romanian, French, German, Italian.
