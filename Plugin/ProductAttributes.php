<?php
namespace DataFeedWatch\Connector\Plugin;

use DataFeedWatch\Connector\Service\ProductData;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Api\Data\ProductSearchResultsInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\RequestInterface;

class ProductAttributes
{
    public function __construct(
        private ProductData $productData,
        private RequestInterface $request,
        private ParentIds $parentIds,
        private Quantity $quantity,
        private QtyAndStock $qtyAndStock,
        private ProductUrl $productUrl,
        private AdditionalUrls $additionalUrls,
        private ProductImages $productImages,
        private CatalogPrice $catalogPrice
    ) {
    }

    public function afterGet(ProductRepositoryInterface $subject, Product $product): Product
    {
        $this->apply([$product]);
        return $product;
    }

    public function afterGetList(
        ProductRepositoryInterface $subject,
        ProductSearchResultsInterface $result
    ): ProductSearchResultsInterface {
        $this->apply($result->getItems());
        return $result;
    }

    private function apply(array $products): void
    {
        $this->productData->prepare($products, (bool)$this->request->getParam('add_stock', false));
        foreach ($products as $product) {
            foreach ([$this->parentIds, $this->quantity, $this->qtyAndStock, $this->productUrl,
                $this->additionalUrls, $this->productImages, $this->catalogPrice] as $attribute) {
                $attribute->apply($product);
            }
        }
    }
}
