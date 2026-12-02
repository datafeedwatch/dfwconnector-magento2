<?php
/**
 * Created by Q-Solutions Studio
 *
 * @category    DataFeedWatch
 * @package     DataFeedWatch_Connector
 * @author      Wojciech M. Wnuk <wojtek@qsolutionsstudio.com>
 */

namespace DataFeedWatch\Connector\Plugin;

use Magento\Catalog\Api\Data\ProductExtensionFactory;
use Magento\Catalog\Model\Product;

/**
 * Class ExtensionAttributeAbstract
 * @package DataFeedWatch\Connector\Plugin
 */
abstract class ExtensionAttributeAbstract
{
    public function __construct(
        protected ProductExtensionFactory $extensionFactory,
        protected \DataFeedWatch\Connector\Service\ProductData $productData
    ) {
    }

    public function apply(Product $product): Product
    {
        return $this->setExtensionAttribute($product);
    }

    /**
     * Get data for extension attribute(s)
     *
     * @param Product $product
     * @return mixed
     */
    abstract protected function getExtensionData(Product $product);

    /**
     * Get extension attribute data variable name
     *
     * @return string
     */
    abstract protected function getDataVar(): string;

    /**
     * Set extension attribute data to the product
     *
     * @param Product $product
     * @return Product
     */
    protected function setExtensionAttribute(Product $product): Product
    {
        $extensionAttributes = $product->getExtensionAttributes();
        $extensionAttributes = $extensionAttributes ?? $this->extensionFactory->create();
        $extensionAttributes->{'set' . $this->getDataVar()}($this->getExtensionData($product));
        $product->setExtensionAttributes($extensionAttributes);

        return $product;
    }
}
