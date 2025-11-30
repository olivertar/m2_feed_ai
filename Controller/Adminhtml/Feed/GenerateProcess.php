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
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Process Generation Step Controller
 */
class GenerateProcess extends Action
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
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @param Context $context
     * @param FeedGenerator $feedGenerator
     * @param JsonFactory $jsonFactory
     * @param LoggerInterface $logger
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Context $context,
        FeedGenerator $feedGenerator,
        JsonFactory $jsonFactory,
        LoggerInterface $logger,
        StoreManagerInterface $storeManager
    ) {
        parent::__construct($context);
        $this->feedGenerator = $feedGenerator;
        $this->jsonFactory = $jsonFactory;
        $this->logger = $logger;
        $this->storeManager = $storeManager;
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $result = $this->jsonFactory->create();
        $stepData = $this->getRequest()->getParam('step');

        if (!$stepData) {
            return $result->setData([
                'success' => false,
                'message' => __('Invalid step data')
            ]);
        }

        try {
            $action = $stepData['action'];
            $storeId = (int)$stepData['store_id'];
            $feedUrl = null;

            switch ($action) {
                case 'index':
                    $this->feedGenerator->generateIndexFile(
                        $storeId,
                        (int)$stepData['total_products'],
                        (int)$stepData['total_chunks'],
                        (int)$stepData['chunk_size']
                    );
                    $feedUrl = $this->getFeedUrl($storeId, 'index.json');
                    break;

                case 'chunk':
                    $this->feedGenerator->generateChunk(
                        $storeId,
                        (int)$stepData['chunk_number'],
                        (int)$stepData['chunk_size'],
                        (int)$stepData['total_chunks']
                    );
                    break;

                case 'single':
                    $this->feedGenerator->generateSingleFeed(
                        $storeId,
                        (int)$stepData['total_products']
                    );
                    $feedUrl = $this->getFeedUrl($storeId, 'index.json');
                    break;

                default:
                    throw new \Exception("Unknown action: {$action}");
            }

            return $result->setData([
                'success' => true,
                'feed_url' => $feedUrl
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Feed generation step failed: ' . $e->getMessage());
            return $result->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get feed URL
     *
     * @param int $storeId
     * @param string $filename
     * @return string
     */
    private function getFeedUrl(int $storeId, string $filename): string
    {
        $store = $this->storeManager->getStore($storeId);
        $baseUrl = $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
        $storeCode = $store->getCode();
        return $baseUrl . "feed/{$storeCode}/{$filename}";
    }
}
