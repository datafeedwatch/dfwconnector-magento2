<?php
/**
 * Created by Q-Solutions Studio
 * Date: 30.09.2019
 *
 * @category    DataFeedWatch
 * @package     DataFeedWatch_Connector
 * @author      Wojciech M. Wnuk <wojtek@qsolutionsstudio.com>
 */

namespace DataFeedWatch\Connector\Plugin;

use Magento\Catalog\Model\Product;

class Quantity extends ExtensionAttributeAbstract
{
    protected function getExtensionData(Product $product)
    {
        return $this->productData->get($product, 'Quantity');
    }

    protected function getDataVar(): string
    {
        return 'Quantity';
    }
}
