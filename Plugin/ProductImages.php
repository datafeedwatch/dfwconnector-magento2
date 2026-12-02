<?php
/**
 * Created by Q-Solutions Studio
 * Date: 17.10.2019
 *
 * @category    DataFeedWatch
 * @package     DataFeedWatch_Connector
 * @author      Wojciech M. Wnuk <wojtek@qsolutionsstudio.com>
 */

namespace DataFeedWatch\Connector\Plugin;

use Magento\Catalog\Model\Product;

class ProductImages extends ExtensionAttributeAbstract
{
    protected function getExtensionData(Product $product)
    {
        return $this->productData->get($product, 'ProductImages');
    }

    protected function getDataVar(): string
    {
        return 'ProductImages';
    }
}
