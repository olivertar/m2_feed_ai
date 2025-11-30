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
 * Generate Feed Controller
 */
class Generate extends Action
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
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $storeId = (int)$this->getRequest()->getParam('store_id');

        try {
            if ($storeId) {
                // Generate for specific store
                $this->feedGenerator->generate($storeId);
                $this->messageManager->addSuccessMessage(
                    __('Feed generated successfully for store ID %1', $storeId)
                );
            } else {
                // Generate for all stores
                $storeManager = \Magento\Framework\App\ObjectManager::getInstance()
                    ->get(\Magento\Store\Model\StoreManagerInterface::class);
                
                $generatedCount = 0;
                foreach ($storeManager->getStores() as $store) {
                    $this->feedGenerator->generate((int)$store->getId());
                    $generatedCount++;
                }
                $this->messageManager->addSuccessMessage(
                    __('Feeds generated successfully for %1 store(s)', $generatedCount)
                );
            }
        } catch (\Exception $e) {
            $this->logger->error('Manual feed generation failed: ' . $e->getMessage());
            $this->messageManager->addErrorMessage(
                __('Feed generation failed: %1', $e->getMessage())
            );
        }
        
        return $resultRedirect->setPath('*/*/index');
    }
}
