<?php
/**
 * SMCstylus_NewsletterCoupon – One issued code.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Model;

use Magento\Framework\Model\AbstractModel;

class Code extends AbstractModel
{
    public const SOURCE_SUBSCRIPTION = 'subscription';
    public const SOURCE_MANUAL = 'manual';

    /** Where a subscription request came from */
    public const REQUEST_POPUP = 'popup';
    public const REQUEST_FORM = 'form';

    /** A claim without an order (the placement failed) frees the code after this long */
    public const CLAIM_SECONDS = 600;

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(ResourceModel\Code::class);
    }

    /**
     * The address one person can reach: lower case, without a +tag, and for Gmail
     * without dots, so jane.doe+1@gmail.com and janedoe@gmail.com are the same.
     */
    public static function emailKey(string $email): string
    {
        $email = mb_strtolower(trim($email));
        $at = strrpos($email, '@');
        if ($at === false) {
            return $email;
        }
        $local = explode('+', substr($email, 0, $at), 2)[0];
        $domain = substr($email, $at + 1);
        if ($domain === 'googlemail.com') {
            $domain = 'gmail.com';
        }
        if ($domain === 'gmail.com') {
            $local = str_replace('.', '', $local);
        }

        return $local . '@' . $domain;
    }

    /**
     * A name typed by a visitor, or '' when it is not one: letters (any script), spaces,
     * hyphens and apostrophes, starting with a letter, at most 50 characters. Keeps
     * links and other text out of the store's email, and formulas out of the CSV export.
     */
    public static function cleanName(string $name): string
    {
        $name = trim((string)preg_replace('/\s+/u', ' ', $name));

        return preg_match("/^\\p{L}[\\p{L}\\p{M} '’-]{0,49}$/u", $name) ? $name : '';
    }

    /**
     * Used on an order, or claimed by an order being placed in the last CLAIM_SECONDS.
     */
    public function isUsed(): bool
    {
        $usedAt = (string)$this->getData('used_at');

        return $this->getData('order_id')
            || ($usedAt !== '' && strtotime($usedAt . ' UTC') > time() - self::CLAIM_SECONDS);
    }

    public function isExpired(): bool
    {
        $expires = (string)$this->getData('expires_at');

        return $expires !== '' && strtotime($expires . ' UTC') <= time();
    }
}
