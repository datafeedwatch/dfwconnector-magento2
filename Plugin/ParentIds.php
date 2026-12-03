<?php
/**
 * Created by Qoliber
 *
 * @category    DataFeedWatch
 * @package     DataFeedWatch_Connector
 * @author      Maciej Buchert <maciej@qsolutionsstudio.com>
 * @author      Wojciech M. Wnuk <wwnuk@qoliber.com>
 */

namespace DataFeedWatch\Connector\Plugin;

use Magento\Catalog\Model\Product;

class ParentIds extends ExtensionAttributeAbstract
{
    protected function setExtensionAttribute(Product $product): Product
    {
        return $product->getTypeId() == 'simple' ? parent::setExtensionAttribute($product) : $product;
    }

    protected function getExtensionData(Product $product)
    {
        return $this->productData->get($product, 'ParentIds');
    }

    protected function getDataVar(): string
    {
        return 'ParentIds';
    }
}
