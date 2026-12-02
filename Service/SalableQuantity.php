<?php
namespace DataFeedWatch\Connector\Service;

use Magento\Catalog\Model\Product;
use Magento\Framework\App\ObjectManager;
use Magento\InventorySalesApi\Api\Data\SalesChannelInterface;
use Magento\Store\Model\StoreManagerInterface;

class SalableQuantity
{
    public function __construct(private StoreManagerInterface $storeManager)
    {
    }

    /**
     * Resolve each website's stock once, retaining Magento's salable quantity calculation.
     * MSI services are resolved only when Inventory is enabled.
     *
     * @param Product[] $products
     * @return array<int, float>
     */
    public function executeForProducts(array $products): array
    {
        $quantities = [];
        $stockIds = [];
        $stockResolver = null;
        $getProductSalableQty = null;
        foreach ($products as $product) {
            $key = spl_object_id($product);
            $quantities[$key] = 0.0;
            if ($product->getTypeInstance()->isComposite($product)) {
                continue;
            }
            $stockResolver = $stockResolver ?? ObjectManager::getInstance()->get(
                \Magento\InventorySalesApi\Api\StockResolverInterface::class
            );
            $getProductSalableQty = $getProductSalableQty ?? ObjectManager::getInstance()->get(
                \Magento\InventorySalesApi\Api\GetProductSalableQtyInterface::class
            );
            $websiteCode = $this->storeManager->getWebsite($product->getWebsiteId())->getCode();
            if (!isset($stockIds[$websiteCode])) {
                $stockIds[$websiteCode] = $stockResolver->execute(
                    SalesChannelInterface::TYPE_WEBSITE, $websiteCode
                )->getStockId();
            }
            $quantities[$key] = $getProductSalableQty->execute($product->getSku(), $stockIds[$websiteCode]);
        }
        return $quantities;
    }
}
