<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Service;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Media\Config as MediaConfig;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;
use Orangecat\Feed\Model\Config;
use Psr\Log\LoggerInterface;

/**
 * Product Data Collector Service
 */
class ProductDataCollector
{
    private const MEMORY_THRESHOLD = 0.8;
    private const BATCH_SIZE = 100;

    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var CollectionFactory
     */
    private CollectionFactory $productCollectionFactory;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @var MediaConfig
     */
    private MediaConfig $mediaConfig;

    /**
     * @var FaqDataCollector
     */
    private FaqDataCollector $faqDataCollector;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @param Config $config
     * @param CollectionFactory $productCollectionFactory
     * @param StoreManagerInterface $storeManager
     * @param MediaConfig $mediaConfig
     * @param FaqDataCollector $faqDataCollector
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        CollectionFactory $productCollectionFactory,
        StoreManagerInterface $storeManager,
        MediaConfig $mediaConfig,
        FaqDataCollector $faqDataCollector,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->storeManager = $storeManager;
        $this->mediaConfig = $mediaConfig;
        $this->faqDataCollector = $faqDataCollector;
        $this->logger = $logger;
    }

    /**
     * Collect products data for chunk with batch processing
     *
     * @param int $storeId
     * @param int $chunkNumber
     * @param int $chunkSize
     * @return array
     * @throws LocalizedException
     */
    public function collectChunkData(int $storeId, int $chunkNumber, int $chunkSize): array
    {
        $offset = ($chunkNumber - 1) * $chunkSize;
        $products = [];
        $processed = 0;

        while ($processed < $chunkSize) {
            $this->checkMemory();

            $batch = $this->getProductBatch($storeId, $offset + $processed, self::BATCH_SIZE);

            if (empty($batch)) {
                break;
            }

            foreach ($batch as $product) {
                // Check if product should be included in feed
                if ($this->shouldIncludeProduct($product)) {
                    $products[] = $this->collectProductData($product, $storeId);
                }
                
                $product->clearInstance();
                unset($product);
            }

            $processed += count($batch);
            unset($batch);

            gc_collect_cycles();
        }

        return $products;
    }
    
    /**
     * Check if product should be included in feed
     *
     * @param Product $product
     * @return bool
     */
    private function shouldIncludeProduct(Product $product): bool
    {
        $visibility = $product->getVisibility();
        
        // If product is visible individually, include it
        if ($visibility == \Magento\Catalog\Model\Product\Visibility::VISIBILITY_BOTH ||
            $visibility == \Magento\Catalog\Model\Product\Visibility::VISIBILITY_IN_CATALOG ||
            $visibility == \Magento\Catalog\Model\Product\Visibility::VISIBILITY_IN_SEARCH) {
            return true;
        }
        
        // If not visible individually, check if it has a configurable parent
        if ($visibility == \Magento\Catalog\Model\Product\Visibility::VISIBILITY_NOT_VISIBLE) {
            return $this->hasConfigurableParent($product);
        }
        
        return false;
    }
    
    /**
     * Check if product has a configurable parent
     *
     * @param Product $product
     * @return bool
     */
    private function hasConfigurableParent(Product $product): bool
    {
        try {
            $parentIds = $this->getConfigurableParentIds($product);
            return !empty($parentIds);
        } catch (\Exception $e) {
            $this->logger->error('Error checking configurable parent: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get configurable parent IDs
     *
     * @param Product $product
     * @return array
     */
    private function getConfigurableParentIds(Product $product): array
    {
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $configurableType = $objectManager->get(\Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable::class);
        return $configurableType->getParentIdsByChild($product->getId());
    }

    /**
     * Get product batch
     *
     * @param int $storeId
     * @param int $offset
     * @param int $limit
     * @return array
     */
    private function getProductBatch(int $storeId, int $offset, int $limit): array
    {
        $collection = $this->productCollectionFactory->create();
        $collection->addStoreFilter($storeId)
            ->addAttributeToFilter('status', \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED)
            ->addAttributeToSelect($this->getRequiredAttributes())
            ->addAttributeToSelect($this->getRequiredAttributes());
            
        $collection->getSelect()->limit($limit, $offset);

        return $collection->getItems();
    }

    /**
     * Collect single product data
     *
     * @param Product $product
     * @param int $storeId
     * @return array
     */
    private function collectProductData(Product $product, int $storeId): array
    {
        // Set store context for proper URL generation
        $product->setStoreId($storeId);
        
        $data = [
            'product_id' => (int)$product->getId(),
            'sku' => $product->getSku(),
            'name' => $product->getName(),
            'price' => (float)$product->getFinalPrice(),
            'url' => $this->getProductUrl($product, $storeId),
        ];
        
        // Add description
        $description = $product->getShortDescription() ?: $product->getDescription();
        if ($description) {
            $data['description'] = strip_tags($description);
        }

        // Add image if configured
        if ($this->config->includeImage($storeId)) {
            $imageUrl = $this->getProductImageUrl($product, $storeId);
            if ($imageUrl) {
                $data['image'] = $imageUrl;
            }
        }

        // Add custom attributes
        $selectedAttributes = $this->config->getSelectedAttributes($storeId);
        if (!empty($selectedAttributes)) {
            $attributes = [];
            foreach ($selectedAttributes as $attrCode) {
                $value = $this->getAttributeValue($product, $attrCode);
                if ($value !== null && $value !== '') {
                    $attributes[$attrCode] = $value;
                }
            }
            if (!empty($attributes)) {
                $data['attributes'] = $attributes;
            }
        }

        // Add FAQs if configured
        if ($this->config->includeFaqs($storeId)) {
            $faqs = $this->faqDataCollector->getFaqsForProduct((int)$product->getId(), $storeId);
            
            // If no FAQs and product is not visible individually, try to get parent's FAQs
            if (empty($faqs) && $product->getVisibility() == \Magento\Catalog\Model\Product\Visibility::VISIBILITY_NOT_VISIBLE) {
                try {
                    $parentIds = $this->getConfigurableParentIds($product);
                    if (!empty($parentIds)) {
                        // Get first parent's FAQs
                        $parentId = $parentIds[0];
                        $faqs = $this->faqDataCollector->getFaqsForProduct((int)$parentId, $storeId);
                    }
                } catch (\Exception $e) {
                    $this->logger->error('Error getting parent product FAQs: ' . $e->getMessage());
                }
            }
            
            if (!empty($faqs)) {
                $data['faqs'] = $faqs;
            }
        }

        return $data;
    }
    
    /**
     * Get product URL
     *
     * @param Product $product
     * @param int $storeId
     * @return string
     */
    private function getProductUrl(Product $product, int $storeId): string
    {
        try {
            $store = $this->storeManager->getStore($storeId);
            $baseUrl = $store->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_WEB);
            
            // Check if product is not visible individually and has a configurable parent
            $visibility = $product->getVisibility();
            if ($visibility == \Magento\Catalog\Model\Product\Visibility::VISIBILITY_NOT_VISIBLE) {
                $parentIds = $this->getConfigurableParentIds($product);
                if (!empty($parentIds)) {
                    // Use first parent's URL
                    $parentId = $parentIds[0];
                    $parentProduct = $this->productCollectionFactory->create()
                        ->addAttributeToSelect('url_key')
                        ->addFieldToFilter('entity_id', $parentId)
                        ->setStoreId($storeId)
                        ->getFirstItem();
                    
                    if ($parentProduct && $parentProduct->getId()) {
                        $urlKey = $parentProduct->getUrlKey();
                        if ($urlKey) {
                            return rtrim($baseUrl, '/') . '/' . ltrim($urlKey . '.html', '/');
                        }
                    }
                }
            }
            
            // Get URL key or use product ID
            $urlKey = $product->getUrlKey();
            if ($urlKey) {
                $urlPath = $urlKey . '.html';
            } else {
                // Fallback to catalog/product/view URL
                $urlPath = 'catalog/product/view/id/' . $product->getId();
            }
            
            return rtrim($baseUrl, '/') . '/' . ltrim($urlPath, '/');
        } catch (\Exception $e) {
            $this->logger->error('Error getting product URL: ' . $e->getMessage());
            return '';
        }
    }
    
    /**
     * Get attribute value with proper text rendering
     *
     * @param Product $product
     * @param string $attrCode
     * @return mixed
     */
    private function getAttributeValue(Product $product, string $attrCode)
    {
        $attribute = $product->getResource()->getAttribute($attrCode);
        if (!$attribute) {
            return $product->getData($attrCode);
        }
        
        // Get frontend value (text) for select/multiselect attributes
        if ($attribute->usesSource()) {
            return $product->getAttributeText($attrCode) ?: $product->getData($attrCode);
        }
        
        return $product->getData($attrCode);
    }

    /**
     * Get product image URL
     *
     * @param Product $product
     * @param int $storeId
     * @return string|null
     */
    private function getProductImageUrl(Product $product, int $storeId): ?string
    {
        $image = $product->getImage();
        
        // Check if product has valid image
        if ($image && $image !== 'no_selection') {
            try {
                $store = $this->storeManager->getStore($storeId);
                return $store->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA)
                    . 'catalog/product' . $image;
            } catch (\Exception $e) {
                $this->logger->error('Error getting product image URL: ' . $e->getMessage());
            }
        }
        
        // If no image and product is not visible individually, try to get parent's image
        $visibility = $product->getVisibility();
        if ($visibility == \Magento\Catalog\Model\Product\Visibility::VISIBILITY_NOT_VISIBLE) {
            try {
                $parentIds = $this->getConfigurableParentIds($product);
                if (!empty($parentIds)) {
                    // Get first parent's image
                    $parentId = $parentIds[0];
                    $parentProduct = $this->productCollectionFactory->create()
                        ->addAttributeToSelect('image')
                        ->addFieldToFilter('entity_id', $parentId)
                        ->setStoreId($storeId)
                        ->getFirstItem();
                    
                    if ($parentProduct && $parentProduct->getId()) {
                        $parentImage = $parentProduct->getImage();
                        if ($parentImage && $parentImage !== 'no_selection') {
                            $store = $this->storeManager->getStore($storeId);
                            return $store->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA)
                                . 'catalog/product' . $parentImage;
                        }
                    }
                }
            } catch (\Exception $e) {
                $this->logger->error('Error getting parent product image: ' . $e->getMessage());
            }
        }
        
        return null;
    }

    /**
     * Get required attributes
     *
     * @return array
     */
    private function getRequiredAttributes(): array
    {
        return array_merge(
            ['sku', 'name', 'price', 'status', 'image', 'url_key', 'short_description', 'description', 'visibility'],
            $this->config->getSelectedAttributes()
        );
    }

    /**
     * Check memory usage
     *
     * @return void
     * @throws \RuntimeException
     */
    private function checkMemory(): void
    {
        $limit = $this->getMemoryLimitInBytes();
        $usage = memory_get_usage(true);

        if (($usage / $limit) > self::MEMORY_THRESHOLD) {
            gc_collect_cycles();

            $usage = memory_get_usage(true);
            if (($usage / $limit) > self::MEMORY_THRESHOLD) {
                throw new \RuntimeException(
                    'Memory limit approaching: ' . round(($usage / $limit) * 100) . '%'
                );
            }
        }
    }

    /**
     * Get memory limit in bytes
     *
     * @return int
     */
    private function getMemoryLimitInBytes(): int
    {
        $memoryLimit = ini_get('memory_limit');
        if ($memoryLimit == -1) {
            return PHP_INT_MAX;
        }

        $unit = strtolower(substr($memoryLimit, -1));
        $value = (int)$memoryLimit;

        switch ($unit) {
            case 'g':
                $value *= 1024;
            // no break
            case 'm':
                $value *= 1024;
            // no break
            case 'k':
                $value *= 1024;
        }

        return $value;
    }
}
