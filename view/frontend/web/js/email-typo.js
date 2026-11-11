/**
 * SMCstylus_NewsletterCoupon – "Did you mean …@yahoo.com?" under the checkout's email fields.
 *
 * A mistyped domain (yahoo.con) sends the code check, the order email and the invoice nowhere.
 * An ending that is not a real top-level domain (IANA list) is always a mistake: the nearest common
 * ending is offered, or a warning when there is none. Known mailbox providers catch typos in the
 * name too (gmial.com). Only a hint: nothing changes until the customer clicks it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */
define(['jquery', 'SMCstylus_NewsletterCoupon/js/tlds'], function ($, tlds) {
    'use strict';

    // the most used mailbox providers (global, then by country); typos are matched against the whole domain
    var DOMAINS = [
        'gmail.com', 'googlemail.com', 'yahoo.com', 'ymail.com', 'rocketmail.com', 'outlook.com', 'hotmail.com',
        'live.com', 'msn.com', 'icloud.com', 'me.com', 'mac.com', 'aol.com', 'aim.com', 'proton.me', 'protonmail.com',
        'pm.me', 'zoho.com', 'yandex.com', 'yandex.ru', 'mail.ru', 'gmx.com', 'gmx.net', 'mail.com', 'fastmail.com',
        'tutanota.com', 'hey.com', 'comcast.net', 'verizon.net', 'att.net', 'sbcglobal.net', 'bellsouth.net',
        'cox.net', 'charter.net', 'earthlink.net', 'optonline.net',
        'yahoo.ro', 'yahoo.fr', 'yahoo.de', 'yahoo.it', 'yahoo.es', 'yahoo.co.uk', 'yahoo.ca', 'yahoo.com.au',
        'yahoo.in', 'yahoo.gr', 'yahoo.ie', 'yahoo.be', 'yahoo.nl', 'hotmail.fr', 'hotmail.it', 'hotmail.de',
        'hotmail.es', 'hotmail.co.uk', 'hotmail.be', 'hotmail.nl', 'outlook.fr', 'outlook.de', 'outlook.it',
        'outlook.es', 'live.fr', 'live.it', 'live.de', 'live.co.uk', 'live.nl', 'live.be',
        'orange.fr', 'wanadoo.fr', 'free.fr', 'sfr.fr', 'neuf.fr', 'laposte.net', 'bbox.fr', 'numericable.fr',
        'aliceadsl.fr', 'club-internet.fr', 'gmx.fr', 'gmx.de', 'gmx.at', 'gmx.ch', 'web.de', 't-online.de',
        'freenet.de', 'arcor.de', 'posteo.de', 'mailbox.org', 'libero.it', 'virgilio.it', 'alice.it', 'tiscali.it',
        'tin.it', 'email.it', 'fastwebnet.it', 'btinternet.com', 'sky.com', 'virginmedia.com', 'ntlworld.com',
        'talktalk.net', 'telefonica.net', 'terra.es', 'skynet.be', 'telenet.be', 'ziggo.nl', 'kpnmail.nl',
        'bluewin.ch', 'seznam.cz', 'wp.pl', 'o2.pl', 'onet.pl', 'interia.pl', 'abv.bg', 'freemail.hu', 'rdslink.ro',
        'clicknet.ro', 'xnet.ro'
    ];
    // endings offered for an invalid one, in order of preference on a tie
    var COMMON_TLDS = ['com', 'ro', 'fr', 'de', 'it', 'net', 'org', 'eu', 'info'];

    function distance(a, b) {
        var row = [], i, j, prev, tmp;
        for (j = 0; j <= b.length; j++) {
            row[j] = j;
        }
        for (i = 1; i <= a.length; i++) {
            prev = row[0];
            row[0] = i;
            for (j = 1; j <= b.length; j++) {
                tmp = row[j];
                row[j] = Math.min(row[j] + 1, row[j - 1] + 1, prev + (a[i - 1] === b[j - 1] ? 0 : 1));
                prev = tmp;
            }
        }
        return row[b.length];
    }

    function isTld(tld) {
        // internationalized endings are not in the list: never call them wrong
        return /[^a-z]/.test(tld) || tlds.indexOf(' ' + tld + ' ') !== -1;
    }

    function nearestCommonTld(tld) {
        var best = '', bestDistance = 3;
        COMMON_TLDS.forEach(function (common) {
            var d = distance(tld, common);
            if (d < bestDistance) {
                bestDistance = d;
                best = common;
            }
        });
        return best;
    }

    /**
     * {fixed: corrected address or '', badTld: the invalid ending when nothing better can be offered}.
     * With a real ending, only a provider with the same last label is offered (orange.ro never becomes orange.fr).
     */
    function suggest(email) {
        var at = email.lastIndexOf('@'), domain, dot, tld, valid, best = '', bestDistance = 99, common;
        if (at < 1) {
            return { fixed: '', badTld: '' };
        }
        domain = email.slice(at + 1).toLowerCase();
        dot = domain.lastIndexOf('.');
        if (dot < 1 || dot === domain.length - 1 || DOMAINS.indexOf(domain) !== -1) {
            return { fixed: '', badTld: '' };
        }
        tld = domain.slice(dot + 1);
        valid = isTld(tld);
        DOMAINS.forEach(function (known) {
            var d;
            if (valid && known.slice(known.lastIndexOf('.') + 1) !== tld) {
                return;
            }
            d = distance(domain, known);
            if (d <= (domain.length >= 8 ? 2 : 1) && d < bestDistance) {
                bestDistance = d;
                best = known;
            }
        });
        if (!best && !valid) {
            common = nearestCommonTld(tld);
            if (!common) {
                return { fixed: '', badTld: tld };
            }
            best = domain.slice(0, dot + 1) + common;
        }
        return { fixed: best ? email.slice(0, at + 1) + best : '', badTld: '' };
    }

    return function (config) {
        $(document).on('change blur', 'input[type=email]', function () {
            var input = this,
                $hint = $(input).siblings('.smc-nlc-typo'),
                result = suggest($.trim(input.value)),
                $link,
                parts;

            if (!result.fixed && !result.badTld) {
                $hint.remove();
                return;
            }
            if (!$hint.length) {
                $hint = $('<div class="smc-nlc-typo" role="status"></div>').css({ marginTop: '6px', fontSize: '13px' });
                $(input).after($hint);
            }
            if (result.badTld) {
                $hint.text(String(config.badTld).replace('%1', '.' + result.badTld));
                return;
            }
            $link = $('<a href="#"></a>').text(result.fixed).css({ fontWeight: 'bold', textDecoration: 'underline' });
            parts = String(config.text).split('%1');
            $hint.empty().append(document.createTextNode(parts[0]), $link, document.createTextNode(parts[1] || ''));
            $link.on('click', function (event) {
                event.preventDefault();
                input.value = result.fixed;
                $(input).trigger('input').trigger('keyup').trigger('change');
                $hint.remove();
                input.focus();
            });
        });
    };
});
