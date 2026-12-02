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

class AdditionalUrls extends ExtensionAttributeAbstract
{
    protected function setExtensionAttribute(Product $product): Product
    {
        return $product->getVisibility() != \Magento\Catalog\Model\Product\Visibility::VISIBILITY_NOT_VISIBLE ? parent::setExtensionAttribute($product) : $product;
    }

    protected function getExtensionData(Product $product)
    {
        return $this->productData->get($product, 'AdditionalUrls');
    }

    protected function getDataVar(): string
    {
        return 'AdditionalUrls';
    }
}
