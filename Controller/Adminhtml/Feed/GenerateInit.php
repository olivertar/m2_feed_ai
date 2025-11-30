<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Controller\Adminhtml\Feed;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Orangecat\Feed\Service\FeedGenerator;
use Psr\Log\LoggerInterface;

/**
 * Init Generation Controller
 */
class GenerateInit extends Action
{
    public const ADMIN_RESOURCE = 'Orangecat_Feed::feed_generate';

    /**
     * @var FeedGenerator
     */
    private FeedGenerator $feedGenerator;

    /**
     * @var JsonFactory
     */
    private JsonFactory $jsonFactory;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @param Context $context
     * @param FeedGenerator $feedGenerator
     * @param JsonFactory $jsonFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        FeedGenerator $feedGenerator,
        JsonFactory $jsonFactory,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->feedGenerator = $feedGenerator;
        $this->jsonFactory = $jsonFactory;
        $this->logger = $logger;
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $result = $this->jsonFactory->create();
        $storeId = (int)$this->getRequest()->getParam('store_id');

        try {
            $steps = [];
            if ($storeId) {
                // Generate for specific store
                $steps = $this->feedGenerator->getGenerationSteps($storeId);
            } else {
                // Generate for all stores
                $storeManager = \Magento\Framework\App\ObjectManager::getInstance()
                    ->get(\Magento\Store\Model\StoreManagerInterface::class);
                
                foreach ($storeManager->getStores() as $store) {
                    $storeSteps = $this->feedGenerator->getGenerationSteps((int)$store->getId());
                    $steps = array_merge($steps, $storeSteps);
                }
            }

            // Calculate estimated time (very rough heuristic: 0.1s per product)
            $totalProducts = 0;
            foreach ($steps as $step) {
                if (isset($step['total_products'])) {
                    $totalProducts += $step['total_products'];
                } elseif (isset($step['chunk_size'])) {
                     // For chunks, we don't have exact product count per chunk easily available here without calc
                     // But total_products is in index step or single step.
                }
            }
            
            // Refined total products calculation
            // Actually, if we iterate steps, we might double count if we sum up index step total_products.
            // Let's just sum up 'single' steps and 'index' steps total_products.
            $totalProducts = 0;
            foreach ($steps as $step) {
                if ($step['action'] === 'single' || $step['action'] === 'index') {
                    $totalProducts += $step['total_products'];
                }
            }

            $estimatedSeconds = ceil($totalProducts * 0.05); // Assume 50ms per product
            $estimatedTime = $estimatedSeconds < 60 
                ? $estimatedSeconds . ' seconds' 
                : ceil($estimatedSeconds / 60) . ' minutes';

            return $result->setData([
                'success' => true,
                'steps' => $steps,
                'total_steps' => count($steps),
                'estimated_time' => $estimatedTime
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Feed generation init failed: ' . $e->getMessage());
            return $result->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}
