<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Service;

use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Store\Model\StoreManagerInterface;
use Orangecat\Feed\Model\Config;
use Orangecat\Feed\Model\Feed;
use Orangecat\Feed\Model\FeedFactory;
use Orangecat\Feed\Model\ResourceModel\Feed as FeedResource;
use Psr\Log\LoggerInterface;

/**
 * Feed Generator Service
 */
class FeedGenerator
{
    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var FeedFactory
     */
    private FeedFactory $feedFactory;

    /**
     * @var FeedResource
     */
    private FeedResource $feedResource;

    /**
     * @var ProductDataCollector
     */
    private ProductDataCollector $productDataCollector;

    /**
     * @var CollectionFactory
     */
    private CollectionFactory $productCollectionFactory;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @var Filesystem
     */
    private Filesystem $filesystem;

    /**
     * @var WriteInterface
     */
    private WriteInterface $mediaDirectory;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @param Config $config
     * @param FeedFactory $feedFactory
     * @param FeedResource $feedResource
     * @param ProductDataCollector $productDataCollector
     * @param CollectionFactory $productCollectionFactory
     * @param StoreManagerInterface $storeManager
     * @param Filesystem $filesystem
     * @param LoggerInterface $logger
     * @throws FileSystemException
     */
    public function __construct(
        Config $config,
        FeedFactory $feedFactory,
        FeedResource $feedResource,
        ProductDataCollector $productDataCollector,
        CollectionFactory $productCollectionFactory,
        StoreManagerInterface $storeManager,
        Filesystem $filesystem,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->feedFactory = $feedFactory;
        $this->feedResource = $feedResource;
        $this->productDataCollector = $productDataCollector;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->storeManager = $storeManager;
        $this->filesystem = $filesystem;
        $this->mediaDirectory = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $this->logger = $logger;
    }

    /**
     * Generate feed for store
     *
     * @param int $storeId
     * @return void
     * @throws LocalizedException
     */
    public function generate(int $storeId): void
    {
        if (!$this->config->isEnabled($storeId)) {
            return;
        }

        $store = $this->storeManager->getStore($storeId);
        $storeCode = $store->getCode();
        $this->logger->info("Starting feed generation for store: {$storeCode}");

        try {
            // Suppress deprecated warnings from Magento core (PHP 8.1 compatibility)
            $errorLevel = error_reporting();
            error_reporting($errorLevel & ~E_DEPRECATED);
            
            $totalProducts = $this->getProductCount($storeId);
            $chunkSize = $this->config->getChunkSize($storeId);

            if ($chunkSize > 0 && $totalProducts > $chunkSize) {
                $this->generateChunkedFeed($storeId, $totalProducts, $chunkSize);
            } else {
                $this->generateSingleFeed($storeId, $totalProducts);
            }
            
            // Restore error reporting
            error_reporting($errorLevel);

            $this->logger->info("Feed generation completed for store: {$storeCode}");
        } catch (\Exception $e) {
            // Restore error reporting
            error_reporting($errorLevel ?? E_ALL);
            
            $this->logger->error("Feed generation failed for store {$storeCode}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Generate chunked feed
     *
     * @param int $storeId
     * @param int $totalProducts
     * @param int $chunkSize
     * @return void
     * @throws LocalizedException
     */
    /**
     * Generate chunked feed
     *
     * @param int $storeId
     * @param int $totalProducts
     * @param int $chunkSize
     * @return void
     * @throws LocalizedException
     */
    public function generateChunkedFeed(int $storeId, int $totalProducts, int $chunkSize): void
    {
        $totalChunks = (int)ceil($totalProducts / $chunkSize);

        // Generate index file
        $this->generateIndexFile($storeId, $totalProducts, $totalChunks, $chunkSize);

        // Generate each chunk
        for ($chunk = 1; $chunk <= $totalChunks; $chunk++) {
            $this->generateChunk($storeId, $chunk, $chunkSize, $totalChunks);
        }
    }

    /**
     * Generate single feed file
     *
     * @param int $storeId
     * @param int $totalProducts
     * @return void
     * @throws LocalizedException
     */
    /**
     * Generate single feed file
     *
     * @param int $storeId
     * @param int $totalProducts
     * @return void
     * @throws LocalizedException
     */
    public function generateSingleFeed(int $storeId, int $totalProducts): void
    {
        $products = $this->productDataCollector->collectChunkData($storeId, 1, $totalProducts);

        $feedData = $this->buildFeedData($storeId, $products, 0, 1);
        $filePath = $this->writeFeedFile($storeId, 'index', $feedData);

        // Save feed record
        $this->saveFeedRecord($storeId, 0, 1, $filePath, count($products));
    }

    /**
     * Generate single chunk
     *
     * @param int $storeId
     * @param int $chunkNumber
     * @param int $chunkSize
     * @param int $totalChunks
     * @return void
     * @throws LocalizedException
     */
    /**
     * Generate single chunk
     *
     * @param int $storeId
     * @param int $chunkNumber
     * @param int $chunkSize
     * @param int $totalChunks
     * @return void
     * @throws LocalizedException
     */
    public function generateChunk(int $storeId, int $chunkNumber, int $chunkSize, int $totalChunks): void
    {
        $products = $this->productDataCollector->collectChunkData($storeId, $chunkNumber, $chunkSize);

        $feedData = $this->buildFeedData($storeId, $products, $chunkNumber, $totalChunks);
        $filePath = $this->writeFeedFile($storeId, "chunk-{$chunkNumber}", $feedData);

        // Save feed record
        $this->saveFeedRecord($storeId, $chunkNumber, $totalChunks, $filePath, count($products));
    }

    /**
     * Generate index file for chunked feed
     *
     * @param int $storeId
     * @param int $totalProducts
     * @param int $totalChunks
     * @param int $chunkSize
     * @return void
     * @throws LocalizedException
     */
    /**
     * Generate index file for chunked feed
     *
     * @param int $storeId
     * @param int $totalProducts
     * @param int $totalChunks
     * @param int $chunkSize
     * @return void
     * @throws LocalizedException
     */
    public function generateIndexFile(int $storeId, int $totalProducts, int $totalChunks, int $chunkSize): void
    {
        $store = $this->storeManager->getStore($storeId);
        $baseUrl = $store->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
        $storeCode = $store->getCode();

        $chunks = [];
        for ($i = 1; $i <= $totalChunks; $i++) {
            $chunks[] = [
                'chunk' => $i,
                'url' => $baseUrl . "feed/{$storeCode}/chunk-{$i}.json",
                'products' => min($chunkSize, $totalProducts - (($i - 1) * $chunkSize))
            ];
        }

        $indexData = [
            'version' => '1.0',
            'store_code' => $storeCode,
            'store_name' => $store->getName(),
            'generated_at' => date('c'),
            'total_products' => $totalProducts,
            'total_chunks' => $totalChunks,
            'chunk_size' => $chunkSize,
            'chunks' => $chunks
        ];

        $filePath = $this->writeFeedFile($storeId, 'index', $indexData);

        // Save feed record for index file
        $this->saveFeedRecord($storeId, 0, $totalChunks, $filePath, $totalProducts);
    }

    /**
     * Build feed data structure
     *
     * @param int $storeId
     * @param array $products
     * @param int $chunkNumber
     * @param int $totalChunks
     * @return array
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    private function buildFeedData(int $storeId, array $products, int $chunkNumber, int $totalChunks): array
    {
        $store = $this->storeManager->getStore($storeId);

        $data = [
            'version' => '1.0',
            'store_code' => $store->getCode(),
            'generated_at' => date('c'),
            'products' => $products
        ];

        if ($chunkNumber > 0) {
            $data['chunk'] = $chunkNumber;
            $data['total_chunks'] = $totalChunks;
        }

        return $data;
    }

    /**
     * Write feed file
     *
     * @param int $storeId
     * @param string $filename
     * @param array $data
     * @return string
     * @throws LocalizedException
     */
    private function writeFeedFile(int $storeId, string $filename, array $data): string
    {
        try {
            $store = $this->storeManager->getStore($storeId);
            $storeCode = $store->getCode();
            $feedFilename = $this->config->getFeedFilename($storeId);

            $dir = "feed/{$storeCode}";
            $this->mediaDirectory->create($dir);

            $filePath = "{$dir}/{$filename}.json";
            $content = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            $this->mediaDirectory->writeFile($filePath, $content);

            return $filePath;
        } catch (\Exception $e) {
            throw new LocalizedException(__('Error writing feed file: %1', $e->getMessage()));
        }
    }

    /**
     * Save feed record
     *
     * @param int $storeId
     * @param int $chunkNumber
     * @param int $totalChunks
     * @param string $filePath
     * @param int $productCount
     * @return void
     */
    private function saveFeedRecord(int $storeId, int $chunkNumber, int $totalChunks, string $filePath, int $productCount): void
    {
        try {
            $fileSize = $this->mediaDirectory->stat($filePath)['size'] ?? 0;

            /** @var Feed $feed */
            $feed = $this->feedFactory->create();
            $feed->setStoreId($storeId)
                ->setChunkNumber($chunkNumber)
                ->setTotalChunks($totalChunks)
                ->setFilePath($filePath)
                ->setProductCount($productCount)
                ->setFileSize($fileSize)
                ->setStatus(Feed::STATUS_COMPLETED)
                ->setProgress(100)
                ->setCurrentChunk($chunkNumber);

            $this->feedResource->save($feed);
        } catch (\Exception $e) {
            $this->logger->error('Error saving feed record: ' . $e->getMessage());
        }
    }

    /**
     * Get product count for store
     *
     * @param int $storeId
     * @return int
     */
    /**
     * Get product count for store
     *
     * @param int $storeId
     * @return int
     */
    public function getProductCount(int $storeId): int
    {
        $collection = $this->productCollectionFactory->create();
        $collection->addStoreFilter($storeId)
            ->addAttributeToFilter('status', \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED);

        return $collection->getSize();
    }

    /**
     * Get generation steps
     *
     * @param int $storeId
     * @return array
     */
    public function getGenerationSteps(int $storeId): array
    {
        $totalProducts = $this->getProductCount($storeId);
        $chunkSize = $this->config->getChunkSize($storeId);
        $steps = [];

        if ($chunkSize > 0 && $totalProducts > $chunkSize) {
            $totalChunks = (int)ceil($totalProducts / $chunkSize);
            
            // Step 1: Generate Index
            $steps[] = [
                'action' => 'index',
                'store_id' => $storeId,
                'total_products' => $totalProducts,
                'total_chunks' => $totalChunks,
                'chunk_size' => $chunkSize,
                'label' => __('Generating Index File')
            ];

            // Steps 2+: Generate Chunks
            for ($i = 1; $i <= $totalChunks; $i++) {
                $steps[] = [
                    'action' => 'chunk',
                    'store_id' => $storeId,
                    'chunk_number' => $i,
                    'chunk_size' => $chunkSize,
                    'total_chunks' => $totalChunks,
                    'label' => __('Generating Chunk %1 of %2', $i, $totalChunks)
                ];
            }
        } else {
            // Single file generation
            $steps[] = [
                'action' => 'single',
                'store_id' => $storeId,
                'total_products' => $totalProducts,
                'label' => __('Generating Feed File')
            ];
        }

        return $steps;
    }
}
