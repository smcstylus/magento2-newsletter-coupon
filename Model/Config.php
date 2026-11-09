<?php
/**
 * SMCstylus_NewsletterCoupon – Module settings.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const PREFIX = 'smc_newsletter_coupon/';
    public const MAX_DAYS = 90;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Codes are sent on this store view: enabled, with a rule chosen.
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->flag('general/enabled', $storeId) && $this->getRuleId($storeId) > 0;
    }

    public function getRuleId(?int $storeId = null): int
    {
        return (int)$this->value('general/rule_id', $storeId);
    }

    /**
     * How long a new code is valid, in seconds; 0 for never expiring.
     */
    public function getValiditySeconds(?int $storeId = null): int
    {
        return self::validitySeconds(
            (int)$this->value('general/validity_days', $storeId),
            (int)$this->value('general/validity_hours', $storeId)
        );
    }

    /**
     * Days plus hours, at most MAX_DAYS in all; 0 for never expiring.
     */
    public static function validitySeconds(int $days, int $hours): int
    {
        return min(max(0, $days) * 86400 + max(0, $hours) * 3600, self::MAX_DAYS * 86400);
    }

    public function isForPastBuyers(?int $storeId = null): bool
    {
        return $this->flag('general/past_buyers', $storeId);
    }

    public function isRestoredOnCancel(?int $storeId = null): bool
    {
        return $this->flag('general/restore_on_cancel', $storeId);
    }

    public function getEmailTemplate(?int $storeId = null): string
    {
        return (string)$this->value('email/template', $storeId);
    }

    public function getConfirmTemplate(?int $storeId = null): string
    {
        return (string)$this->value('email/confirm_template', $storeId);
    }

    public function getEmailIdentity(?int $storeId = null): string
    {
        return (string)$this->value('email/identity', $storeId);
    }

    public function isPopupEnabled(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId) && $this->flag('popup/enabled', $storeId);
    }

    /**
     * A popup setting: delay, repeat_days, close_retries, ask_name, title, text, button, success, note.
     */
    public function getPopup(string $field, ?int $storeId = null): string
    {
        return trim((string)$this->value('popup/' . $field, $storeId));
    }

    private function value(string $path, ?int $storeId)
    {
        return $this->scopeConfig->getValue(self::PREFIX . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    private function flag(string $path, ?int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
