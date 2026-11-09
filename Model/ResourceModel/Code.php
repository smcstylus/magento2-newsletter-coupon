<?php
/**
 * SMCstylus_NewsletterCoupon – Codes table.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Sales\Model\Order;
use SMCstylus\NewsletterCoupon\Model\Code as CodeModel;

class Code extends AbstractDb
{
    public const TABLE = 'smcstylus_newsletter_coupon';

    /** @var bool[] hasOrders() answers for this request: totals are collected many times */
    private array $hasOrders = [];

    /** @var bool[] Codes this request claimed, by coupon code */
    private array $claimed = [];

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(self::TABLE, 'code_id');
    }

    /**
     * Id of the subscription row of an address, issued or awaiting confirmation; 0 if none.
     */
    public function getSubscriptionRowId(string $emailKey): int
    {
        $connection = $this->getConnection();

        return (int)$connection->fetchOne(
            $connection->select()
                ->from($this->getMainTable(), ['code_id'])
                ->where('email_key = ?', $emailKey)
                ->where('source = ?', CodeModel::SOURCE_SUBSCRIPTION)
                ->order('code_id ASC')
                ->limit(1)
        );
    }

    /**
     * Takes a code for the order being placed: true for exactly one caller, so two
     * orders placed at the same moment cannot both use it.
     */
    public function claim(string $couponCode): bool
    {
        $connection = $this->getConnection();
        $claimed = $connection->update(
            $this->getMainTable(),
            ['used_at' => gmdate('Y-m-d H:i:s')],
            [
                'coupon_code = ?' => $couponCode,
                'order_id IS NULL',
                // free, or claimed by a placement that never finished
                $connection->quoteInto('used_at IS NULL OR used_at < ?', gmdate('Y-m-d H:i:s', time() - CodeModel::CLAIM_SECONDS)),
            ]
        ) === 1;
        if ($claimed) {
            $this->claimed[$couponCode] = true;
        }

        return $claimed;
    }

    /**
     * Gives back a code this request claimed for an order that was not placed.
     */
    public function release(string $couponCode): void
    {
        if (!isset($this->claimed[$couponCode])) {
            return;
        }
        unset($this->claimed[$couponCode]);
        $this->getConnection()->update(
            $this->getMainTable(),
            ['used_at' => null],
            ['coupon_code = ?' => $couponCode, 'order_id IS NULL']
        );
    }

    /**
     * Whether an address, or a customer account, has an order that was not cancelled.
     *
     * Order emails are compared as email keys, so jane.doe@gmail.com's orders also
     * count for janedoe+shop@gmail.com.
     */
    public function hasOrders(string $email, int $customerId = 0, ?string $before = null): bool
    {
        $key = CodeModel::emailKey($email);
        $cacheKey = $key . '|' . $customerId . '|' . $before;
        if (isset($this->hasOrders[$cacheKey])) {
            return $this->hasOrders[$cacheKey];
        }
        $connection = $this->getConnection();
        $domain = (string)substr($key, (int)strrpos($key, '@') + 1);
        $domains = $domain === 'gmail.com' ? ['gmail.com', 'googlemail.com'] : [$domain];
        $byEmail = '(' . implode(' OR ', array_map(
            static fn (string $d) => $connection->quoteInto('customer_email LIKE ?', '%@' . $d),
            $domains
        )) . ') AND ' . $connection->quoteInto(self::emailKeySql('customer_email') . ' = ?', $key);
        $who = $customerId > 0 ? '(' . $byEmail . ') OR ' . $connection->quoteInto('customer_id = ?', $customerId) : $byEmail;

        $select = $connection->select()
            ->from($this->getTable('sales_order'), ['entity_id'])
            ->where('state <> ?', Order::STATE_CANCELED)
            ->where($who)
            ->limit(1);
        $before !== null && $before !== '' && $select->where('created_at < ?', $before);

        return $this->hasOrders[$cacheKey] = (bool)$connection->fetchOne($select);
    }

    /**
     * Code::emailKey() in SQL: lower case, no +tag, googlemail as gmail, Gmail without dots.
     */
    private static function emailKeySql(string $column): string
    {
        $email = "LOWER(TRIM($column))";
        $local = "SUBSTRING_INDEX(SUBSTRING_INDEX($email, '@', 1), '+', 1)";
        $domain = "SUBSTRING_INDEX($email, '@', -1)";

        return "CONCAT(IF($domain IN ('gmail.com', 'googlemail.com'), REPLACE($local, '.', ''), $local), '@', "
            . "IF($domain = 'googlemail.com', 'gmail.com', $domain))";
    }
}
