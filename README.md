<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# Newsletter Coupon

**A newsletter popup for Magento 2 that sends each new subscriber a unique, single-use discount code after they confirm by email — tied to their address, time-limited, first order only, and never on products already discounted.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.8-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.4-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)

[Why](#why) · [What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Features](#features) · [Configuration](#configuration)

<br>

<a href="media/readme/popup.png"><img src="media/readme/popup.png" alt="The subscription popup over a storefront: title with the discount, first name and email fields, a Subscribe to the newsletter button and the small print" width="900"></a>

<sub>The popup: the discount comes from the cart price rule, the texts are set per store view (demo store).</sub>

</div>

---

## Why

"Subscribe and get 10% off your first order" works only if the code cannot be shared, reused or
collected again with a second address, if it does not add to a discount the product already has,
and if nobody can subscribe someone else's address. Magento's cart price rules can generate
codes, but nothing ties a code to a confirmed subscriber, to a first order or to products without
a special price.

## What it does

<table>
<tr>
<td width="33%" valign="top">

### 💬 A popup
Shown after a few seconds, with title, text, button and small print per store view, and an
optional first-name field. Not in the cart or the checkout; once closed it comes back on the next
pages a set number of times (3 by default), then stays away for a set number of days; once used it
does not come back, and a signed-in customer who is already subscribed never sees it.

</td>
<td width="33%" valign="top">

### ✉️ Confirmed subscriptions only
The popup and every newsletter form of the store only send a confirmation link; the address is
subscribed when its owner presses the button on the linked page. Already subscribed: no email.

</td>
<td width="33%" valign="top">

### 🎟️ One code per address
After confirming, a new subscriber gets a unique code by email: for a first order, or, if the store
allows it, for the next order of someone who ordered before. Re-subscribers get none; `+tags` and
Gmail dots do not make a new address.

</td>
</tr>
<tr>
<td valign="top">

### 🔒 Tied to the address
The code works once, with the address it was sent to, before it expires (hours and days, up to
90, or never). A first-order code counts only orders placed before it was sent. Refusals say why,
in the cart and at checkout, naming the masked address the code went to (joh***@yahoo.com).

</td>
<td valign="top">

### 🏷️ No double discounts
A new cart rule condition, **Product Has a Catalog Discount**, leaves out products with a special
price, a catalog price rule or a tier price.

</td>
<td valign="top">

### 🧾 Codes by hand, every code listed
**Send a Code** emails a code to any address with its own discount and validity; the **Codes**
grid lists them all, says why an email did not leave, and offers **Send a code** to someone who
asked and has no code yet.

</td>
</tr>
</table>

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or later (tested up to 2.4.6-p15; 2.4.8 checked against its source)
- PHP 8.1 – 8.4
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.31.0 or later
- A working email transport: Magento's own SMTP or sendmail, or an SMTP module

## Install

```bash
composer require smcstylus/module-newsletter-coupon
bin/magento module:enable SMCstylus_NewsletterCoupon
bin/magento setup:upgrade
bin/magento setup:di:compile   # production mode
bin/magento setup:static-content:deploy <your locales>   # production mode
bin/magento cache:flush
```

**Enabled** is **No** by default: installing the module changes nothing on the storefront. Then:

1. **Marketing → Cart Price Rules → Add New Rule** (one rule per discount you want to offer, e.g. 5%, 10%):
   - Coupon: *Specific Coupon*, tick *Use Auto Generation*; Uses per Coupon **1**, Uses per Customer **1**
   - Customer groups: all who can buy, *NOT LOGGED IN* included
   - Actions: *Percent of product price discount* and the percentage; *Discard subsequent rules*: Yes
   - Actions conditions: **Product Has a Catalog Discount is No**, plus any categories to leave out
   - Labels: a label for every store view, in its language (e.g. *Newsletter coupon*): the cart and the
     order show it as "Discount (label)"; without one Magento shows the rule's description
2. **Stores → Configuration → SMCstylus → Newsletter Coupon**: **Enabled = Yes** and the rule, per
   website or store view.

**Update:** `composer update smcstylus/module-newsletter-coupon`, then the same `setup:upgrade`,
`setup:di:compile`, `setup:static-content:deploy` and `cache:flush`.

## Features

**Subscribing.** A visitor enters an address in the popup or in any form posting to
`newsletter/subscriber/new` (the footer, CMS blocks). Everyone reads the same reply. The address
receives a confirmation email — "someone entered this address… if it was not you, ignore this
email" — whose link opens a page with a **Confirm My Subscription** button; mail scanners that open
links subscribe nobody. After the button, a new subscriber with no orders receives the code.

- One confirmation email per address: none to an address already subscribed, and none to one that
  already asked, confirmed or got a code; a new request changes nothing. The popup's reply asks to
  check the spam folder.
- Links work once and for 7 days; requests nobody confirmed are deleted after 7 days, and only then
  can the address ask again.
- A hidden field catches robots; one visitor address can try 20 times an hour. Behind Cloudflare
  the visitor's own address is used (CF-Connecting-IP, trusted only from Cloudflare's networks).
- Someone who confirmed once and then unsubscribed can subscribe again, with no new code: one
  confirmation email per unsubscription.
- Proof of consent with every request: source, time and visitor address of the request and of the
  confirmation, and the popup texts the visitor saw.
- A new account with the newsletter box ticked is subscribed the way Magento does it, and gets the code at once.

**Using the code.** The code is refused, with the reason, when it was used already, has expired,
the order's email is not the one it was sent to, or the address already has an order (for
first-order codes). The refusal names the masked address the code was sent to (joh***@yahoo.com), so
a typo shows. The address is checked again when the payment is submitted: a code that does not fit is
refused there with that reason, instead of disappearing from the totals, which would place the order
at full price or make a card authenticated (3-D Secure) for the discounted amount fail. Two orders
placed at the same moment cannot share a code. Whether a cancelled order frees its code is a setting.

**Email typos at checkout.** Under the checkout's email fields, a mistyped domain gets a clickable
"Did you mean …@yahoo.com?": an ending that is not a real top-level domain (IANA list, `.con`) is
corrected to the nearest common one, and some 115 mailbox providers (yahoo.co.uk, orange.fr, web.de…)
catch typos in the name too. Nothing changes until the customer clicks.

**Codes**

<a href="media/readme/codes-grid.png"><img src="media/readme/codes-grid.png" alt="The Newsletter Coupon Codes grid: name, email, code, store view, source, first order only, email sent, where it was asked from, request and confirmation addresses, expiry, use, order and note, with CSV export" width="900"></a>

<sub>SMCstylus Tools → Newsletter Coupon → Codes: every code and every pending confirmation (demo data).</sub>

**Send a Code**

<a href="media/readme/send-code.png"><img src="media/readme/send-code.png" alt="The Send a Discount Code form: email, name, store view, cart price rule, validity in days and hours, first order only and a note" width="900"></a>

<sub>A code by hand for any address, with its own discount and validity. The person is not subscribed.</sub>

**Captcha (optional).** With [SMCstylus Google Captcha](https://github.com/smcstylus/magento2-google-captcha)
the popup is protected like any other form, without changing either module: in its custom forms
settings add the selector `.smc-nlc__form` and the path `/smcnewslettercoupon/subscribe/index`.
Remove the two lines to turn it off.

## Configuration

<a href="media/readme/settings.png"><img src="media/readme/settings.png" alt="Stores, Configuration, SMCstylus, Newsletter Coupon: codes, validity, cancelled orders and email settings" width="900"></a>

<sub>Stores → Configuration → SMCstylus → Newsletter Coupon, per website or store view.</sub>

| Setting | Default |
| --- | --- |
| Enabled | No |
| Discount (Cart Price Rule) | — |
| Valid for (days) / and (hours) | 30 / 0 — both 0: never expires; 90 days at most |
| Also Customers Who Ordered Before | No |
| Code Valid Again when the Order Is Cancelled | No |
| Email Template / Confirmation Email Template / Sender | Newsletter Coupon: Your Code / Newsletter Coupon: Confirm Your Subscription / General Contact |
| Show the Popup | Yes |
| Show after (seconds) / Show Again after Closing (days) / Show Again after Being Closed (times) | 5 / 7 / 3 |
| Ask for the First Name | Yes |
| Title, Text, Button, Text after Subscribing, Small Print | translated defaults; `{{discount}}` becomes the rule's discount |
| Storefront URLs → My Vouchers Page | `vouchers`; the address of the customer's vouchers page, in each store view's language (e.g. `/vouchere`). The native `/customer/account/?section=vouchers` keeps working. |

## Uninstall

```bash
bin/magento module:disable SMCstylus_NewsletterCoupon
composer remove smcstylus/module-newsletter-coupon
bin/magento setup:upgrade
```

Left behind: the table `smcstylus_newsletter_coupon` (names and addresses of subscribers and of
codes sent by hand), the settings under `smc_newsletter_coupon/*` in `core_config_data`, the cart
price rules you created and the codes they generated. Drop the table and delete those rows if
you no longer need them; remove the condition "Product Has a Catalog Discount" from your rules
before uninstalling.

## Where things are

- **SMCstylus Tools → Newsletter Coupon → Codes** — every code, CSV export
- **SMCstylus Tools → Newsletter Coupon → Send a Code** — a code by hand
- **SMCstylus Tools → Newsletter Coupon → Help** — the full manual
- Confirmation page: `smcnewslettercoupon/subscribe/confirm`
- Log: `var/log/smcstylus_newslettercoupon.log`

## Links

- Repository: <https://github.com/smcstylus/magento2-newsletter-coupon>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-newsletter-coupon/issues>

## License

MIT. See [LICENSE](LICENSE).

© Mihai Calin Simion · [simion.mihai.calin@gmail.com](mailto:simion.mihai.calin@gmail.com) · [smcstylus.com](https://smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
