<?php
/**
 * Created by Q-Solutions Studio
 *
 * @category    DataFeedWatch
 * @package     DataFeedWatch_Connector
 * @author      Wojciech M. Wnuk <wojtek@qsolutionsstudio.com>
 */

namespace DataFeedWatch\Connector\Plugin;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Api\Data\ProductExtensionFactory;
use DataFeedWatch\Connector\Service\ProductData;
use DataFeedWatch\Connector\Model\QtyAndStockFactory;

class QtyAndStock extends ExtensionAttributeAbstract
{
    public function __construct(
        ProductExtensionFactory $extensionFactory,
        ProductData $productData,
        private QtyAndStockFactory $qtyAndStockFactory
    ) {
        parent::__construct($extensionFactory, $productData);
    }

    protected function setExtensionAttribute(Product $product): Product
    {
        return $this->productData->get($product, 'QtyAndStock') !== null
            ? parent::setExtensionAttribute($product) : $product;
    }

    protected function getExtensionData(Product $product)
    {
        return $this->qtyAndStockFactory->create(['data' => $this->productData->get($product, 'QtyAndStock')]);
    }

    protected function getDataVar(): string
    {
        return 'QtyAndStock';
    }
}
