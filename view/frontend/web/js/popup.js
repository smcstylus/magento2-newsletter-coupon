/**
 * SMCstylus_NewsletterCoupon – Subscription popup.
 *
 * Opens after the delay unless the visitor subscribed from it, is a signed-in customer who is already subscribed
 * ("customer" section, see Plugin/CustomerSubscribed), or closed it
 * fewer than repeatDays ago (remembered in this browser). A closing only starts
 * that pause after closeRetries closings: before, the popup comes back on the
 * next page, in case it was closed by mistake.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */
define(['jquery', 'Magento_Customer/js/customer-data', 'mage/cookies'], function ($, customerData) {
    'use strict';

    var KEY = 'smcNewsletterCoupon';

    function read() {
        try {
            return JSON.parse(window.localStorage.getItem(KEY) || '{}') || {};
        } catch (e) {
            return {};
        }
    }

    function write(state) {
        try {
            window.localStorage.setItem(KEY, JSON.stringify(state));
        } catch (e) {
            // private window: the popup simply comes back
        }
    }

    return function (config, element) {
        var root = $(element),
            state = read(),
            lastFocus = null;

        if (state.done || (state.closed && Date.now() - state.closed < config.repeatDays * 86400000)) {
            return;
        }

        function close() {
            root.removeClass('is-open').prop('hidden', true);
            $(document).off('keydown.smcNlc');
            var now = read();
            if (!now.done) {
                var closes = (now.closes || 0) + 1;
                // the pause starts after the last allowed closing; the count starts again once it is over
                write(closes > (config.closeRetries || 0) ? {closed: Date.now(), closes: 0} : {closes: closes});
            }
            // back to where the visitor was, only if that element is still on the page
            if (lastFocus && document.body.contains(lastFocus)) {
                lastFocus.focus();
            }
            lastFocus = null;
        }

        function isOpen() {
            return document.body.contains(element) && root.hasClass('is-open') && !root.prop('hidden');
        }

        function open() {
            if (customerData.get('customer')().smc_nl_subscribed) {
                return;
            }
            lastFocus = document.activeElement;
            root.prop('hidden', false).addClass('is-open');
            // the dialog, not a field: on phones a focused field opens the keyboard at once
            root.find('.smc-nlc__panel').trigger('focus');
            // Esc closes this popup only while it is open (never steals focus from other dialogs)
            $(document).off('keydown.smcNlc').on('keydown.smcNlc', function (event) {
                if (event.key !== 'Escape') {
                    return;
                }
                if (isOpen()) {
                    close();
                } else {
                    $(document).off('keydown.smcNlc');
                }
            });
        }

        root.on('click', '[data-role="close"]', close);
        root.on('click', function (event) {
            if (event.target === element) {
                close();
            }
        });
        root.find('form').on('submit', function (event) {
            var form = $(this),
                button = form.find('button[type="submit"]'),
                message = root.find('[data-role="message"]');

            event.preventDefault();
            button.prop('disabled', true);
            message.text('').removeClass('is-error');
            $.ajax({
                url: config.url,
                type: 'POST',
                dataType: 'json',
                // the whole form: a captcha attached to it adds its token field
                data: form.serialize() + '&form_key=' + encodeURIComponent($.mage.cookies.get('form_key') || '')
            }).done(function (reply) {
                message.text(reply.message || '').toggleClass('is-error', !reply.success);
                if (reply.success) {
                    form.prop('hidden', true);
                    write({done: 1});
                }
            }).fail(function (xhr) {
                // a captcha refusal comes back as JSON with its own message
                message.text((xhr.responseJSON && xhr.responseJSON.message) || config.errorText).addClass('is-error');
            }).always(function () {
                // a captcha token is good once: an empty field makes the captcha fetch a new one
                form.find('input[name="token"], [name="g-recaptcha-response"]').val('');
                button.prop('disabled', false);
            });
        });

        window.setTimeout(open, Math.max(0, config.delay) * 1000);
    };
});
