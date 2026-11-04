# Changelog

All notable changes to this module are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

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
