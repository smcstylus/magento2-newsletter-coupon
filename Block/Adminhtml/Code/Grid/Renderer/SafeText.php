<?php
/**
 * SMCstylus_NewsletterCoupon – Text typed by people, safe in the CSV export.
 *
 * A cell starting with =, +, -, @, a tab or a carriage return becomes a formula in a
 * spreadsheet; the export puts an apostrophe in front, which spreadsheets do not show.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Block\Adminhtml\Code\Grid\Renderer;

use Magento\Backend\Block\Widget\Grid\Column\Renderer\Text;
use Magento\Framework\DataObject;

class SafeText extends Text
{
    /**
     * @inheritdoc
     */
    public function renderExport(DataObject $row)
    {
        // the raw value: the grid's own rendering is HTML-escaped
        return self::forSpreadsheet((string)$row->getData($this->getColumn()->getIndex()));
    }

    public static function forSpreadsheet(string $value): string
    {
        return $value !== '' && strpbrk($value[0], "=+-@\t\r") !== false ? "'" . $value : $value;
    }
}
