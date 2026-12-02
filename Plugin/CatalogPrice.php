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

class CatalogPrice extends ExtensionAttributeAbstract
{
    protected function getExtensionData(Product $product)
    {
        return $this->productData->get($product, 'CatalogPrice');
    }

    protected function getDataVar(): string
    {
        return 'CatalogPrice';
    }
}
