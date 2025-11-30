<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Service;

use Magento\Framework\Module\Manager as ModuleManager;
use Psr\Log\LoggerInterface;

/**
 * FAQ Data Collector Service
 */
class FaqDataCollector
{
    /**
     * @var ModuleManager
     */
    private ModuleManager $moduleManager;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @var \Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory|null
     */
    private $faqCollectionFactory;

    /**
     * @var \Orangecat\Faqs\Model\Config|null
     */
    private $faqConfig;

    /**
     * @param ModuleManager $moduleManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        ModuleManager $moduleManager,
        LoggerInterface $logger
    ) {
        $this->moduleManager = $moduleManager;
        $this->logger = $logger;
    }

    /**
     * Get FAQs for product
     *
     * @param int $productId
     * @param int $storeId
     * @return array
     */
    public function getFaqsForProduct(int $productId, int $storeId): array
    {
        // Check if Faqs module is enabled
        if (!$this->moduleManager->isEnabled('Orangecat_Faqs')) {
            return [];
        }

        try {
            // Lazy load FAQ dependencies
            if ($this->faqCollectionFactory === null) {
                $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
                $this->faqCollectionFactory = $objectManager->get(
                    \Orangecat\Faqs\Model\ResourceModel\Faq\CollectionFactory::class
                );
                $this->faqConfig = $objectManager->get(\Orangecat\Faqs\Model\Config::class);
            }

            // Check if FAQ feed is enabled
            if (!$this->faqConfig->isFaqFeedEnabled()) {
                return [];
            }

            // Get FAQs
            $collection = $this->faqCollectionFactory->create();
            $collection->addFieldToFilter('enabled', 1)
                ->addFieldToFilter('in_feed', 1)
                ->addProductFilter($productId)
                ->setTranslationStoreId($storeId)
                ->setOrder('position', 'ASC');

            $faqs = [];
            foreach ($collection as $faq) {
                $faqs[] = [
                    'question' => $faq->getQuestion(),
                    'answer' => strip_tags($faq->getData('answer'))
                ];
            }

            return $faqs;
        } catch (\Exception $e) {
            $this->logger->error('Error collecting FAQs for product: ' . $e->getMessage());
            return [];
        }
    }
}
