<?php
/**
 * SMCstylus_NewsletterCoupon – Codes as CSV, with the grid's filters.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-newsletter-coupon
 */

declare(strict_types=1);

namespace SMCstylus\NewsletterCoupon\Controller\Adminhtml\Code;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use SMCstylus\NewsletterCoupon\Block\Adminhtml\Code\Grid;

class ExportCsv extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_NewsletterCoupon::codes';

    /** @var FileFactory */
    private FileFactory $fileFactory;

    /**
     * @param Context $context
     * @param FileFactory $fileFactory
     */
    public function __construct(Context $context, FileFactory $fileFactory)
    {
        parent::__construct($context);
        $this->fileFactory = $fileFactory;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $grid = $this->_view->getLayout()->createBlock(Grid::class);

        return $this->fileFactory->create(
            'newsletter-coupon-codes.csv',
            $grid->getCsvFile(),
            DirectoryList::VAR_DIR
        );
    }
}
