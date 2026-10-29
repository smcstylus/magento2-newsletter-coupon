<?php
/**
 * SMCstylus_NewsletterCoupon – Codes collection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Model\ResourceModel\Code;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use SMCstylus\NewsletterCoupon\Model\Code;
use SMCstylus\NewsletterCoupon\Model\ResourceModel\Code as CodeResource;

class Collection extends AbstractCollection
{
    /** @var string */
    protected $_idFieldName = 'code_id';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(Code::class, CodeResource::class);
    }
}
