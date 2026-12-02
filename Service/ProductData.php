<?php
namespace DataFeedWatch\Connector\Service;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Visibility;
use Magento\CatalogInventory\Helper\Minsaleqty;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Module\Manager;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/** Data for the current repository result only. Never persisted or reused by prepare(). */
class ProductData
{
    private array $data = [];

    public function __construct(
        private ResourceConnection $resource,
        private Manager $modules,
        private StoreManagerInterface $stores,
        private ScopeConfigInterface $config,
        private Minsaleqty $minSaleQty,
        private SalableQuantity $salableQuantity
    ) {
    }

    public function get(Product $product, string $attribute)
    {
        return $this->data[spl_object_id($product)][$attribute] ?? null;
    }

    /** @param Product[] $products */
    public function prepare(array $products, bool $addStock): void
    {
        $this->data = [];
        if (!$products) {
            return;
        }
        $connection = $this->resource->getConnection();
        $ids = [];
        $stores = [];
        foreach ($products as $product) {
            $ids[] = (int)$product->getId();
            $stores[(int)$product->getStoreId()][] = $product;
            $this->data[spl_object_id($product)] = [
                'ParentIds' => [], 'ProductUrl' => '', 'AdditionalUrls' => [],
                'CatalogPrice' => false, 'Quantity' => 0, 'ProductImages' => [],
            ];
        }
        $ids = array_unique($ids);
        $select = $connection->select()->from(
            ['r' => $this->resource->getTableName('catalog_product_relation')], ['child_id']
        )->where('r.child_id IN (?)', $ids);
        if ($this->modules->isEnabled('Magento_Staging')) {
            $select->join(
                ['e' => $this->resource->getTableName('catalog_product_entity')],
                'r.parent_id = e.row_id', ['parent_id' => 'e.entity_id']
            );
        } else {
            $select->columns('parent_id');
        }
        $parents = [];
        foreach ($connection->fetchAll($select) as $row) {
            $parents[$row['child_id']][] = $row['parent_id'];
        }
        $stockRows = [];
        $msi = $this->modules->isEnabled('Magento_Inventory');
        if (!$msi || $addStock) {
            $select = $connection->select()->from($this->resource->getTableName('cataloginventory_stock_item'))
                ->where('product_id IN (?)', $ids);
            foreach ($connection->fetchAll($select) as $row) {
                $stockRows[$row['product_id']][] = $row;
            }
        }
        $quantities = $msi ? $this->salableQuantity->executeForProducts($products) : [];
        foreach ($stores as $storeId => $items) {
            $store = $this->stores->getStore($storeId);
            $storeIds = array_map(static fn(Product $p) => (int)$p->getId(), $items);
            $visibleIds = array_map(static fn(Product $p) => (int)$p->getId(), array_filter(
                $items, static fn(Product $p) => $p->getVisibility() != Visibility::VISIBILITY_NOT_VISIBLE
            ));
            $urls = [];
            if ($visibleIds) {
                $select = $connection->select()->from($this->resource->getTableName('url_rewrite'),
                    ['entity_id', 'request_path', 'metadata', 'redirect_type'])
                    ->where('entity_type = ?', 'product')->where('store_id = ?', $storeId)
                    ->where('entity_id IN (?)', $visibleIds);
                foreach ($connection->fetchAll($select) as $row) {
                    $urls[$row['entity_id']][] = $row;
                }
            }
            // Preserve existing price selection semantics; price correctness is a separate change.
            $date = date('Y-m-d');
            $group = $this->config->getValue('customer/create_account/default_group', ScopeInterface::SCOPE_STORE, $storeId) ?? 1;
            $select = $connection->select()->from($this->resource->getTableName('catalogrule_product_price'), ['product_id', 'rule_price'])
                ->where('product_id IN (?)', $storeIds)->where('website_id = ?', $store->getWebsiteId())
                ->where('customer_group_id = ?', $group)->where('latest_start_date <= ?', $date)
                ->where('earliest_end_date IS NULL OR earliest_end_date > ?', $date);
            $prices = [];
            foreach ($connection->fetchAll($select) as $row) {
                if (!array_key_exists($row['product_id'], $prices)) {
                    $prices[$row['product_id']] = $row['rule_price'];
                }
            }
            foreach ($items as $product) {
                $id = $product->getId();
                $data = &$this->data[spl_object_id($product)];
                $data['ParentIds'] = $parents[$id] ?? [];
                $data['CatalogPrice'] = $prices[$id] ?? false;
                foreach ($urls[$id] ?? [] as $row) {
                    if ($row['metadata'] !== null) {
                        $data['AdditionalUrls'][] = rtrim($store->getUrl($row['request_path']), '/');
                    } elseif (!$row['redirect_type'] && $data['ProductUrl'] === '') {
                        $data['ProductUrl'] = rtrim($store->getUrl($row['request_path']), '/');
                    }
                }
                $images = $product->getMediaGalleryImages();
                if ($images instanceof \Magento\Framework\Data\Collection) {
                    foreach ($images as $image) {
                        $data['ProductImages'][] = $image->getData('url');
                    }
                }
                $rows = array_values(array_filter($stockRows[$id] ?? [], static fn(array $row) =>
                    !$product->getWebsiteId() || $row['website_id'] == $product->getWebsiteId()
                ));
                $data['Quantity'] = $msi ? $quantities[spl_object_id($product)] : array_sum(array_map(
                    static fn(array $row) => $row['is_in_stock'] ? (float)$row['qty'] : 0, $rows
                ));
                if ($addStock && !in_array($product->getTypeId(), ['configurable', 'grouped', 'bundle'])) {
                    try {
                        $row = $rows[0] ?? [];
                        $data['QtyAndStock'] = [
                            'qty' => $data['Quantity'],
                            'manage_stock' => (bool)(!empty($row['use_config_manage_stock'])
                                ? $this->config->getValue('cataloginventory/item_options/manage_stock') : ($row['manage_stock'] ?? false)),
                            'is_in_stock' => $msi ? (bool)$product->isSalable() : array_sum(array_column($rows, 'is_in_stock')) > 0,
                            'min_sale_qty' => !empty($row['use_config_min_sale_qty'])
                                ? ($this->minSaleQty->getConfigValue(0) ?? 1) : ($row['min_sale_qty'] ?? 1),
                        ];
                    } catch (\Magento\Framework\Exception\LocalizedException $e) {
                        // Optional stock attributes must not prevent the product export.
                    }
                }
                unset($data);
            }
        }
    }
}
