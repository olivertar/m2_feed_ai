<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Cron;

use Orangecat\Feed\Model\Config;
use Orangecat\Feed\Model\ResourceModel\Feed\CollectionFactory;
use Orangecat\Feed\Model\ResourceModel\Feed as FeedResource;
use Psr\Log\LoggerInterface;

/**
 * Cron job to clean up old feed logs
 */
class CleanupFeedLogs
{
    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var CollectionFactory
     */
    private CollectionFactory $collectionFactory;

    /**
     * @var FeedResource
     */
    private FeedResource $feedResource;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @param Config $config
     * @param CollectionFactory $collectionFactory
     * @param FeedResource $feedResource
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        CollectionFactory $collectionFactory,
        FeedResource $feedResource,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->collectionFactory = $collectionFactory;
        $this->feedResource = $feedResource;
        $this->logger = $logger;
    }

    /**
     * Execute cron job
     *
     * @return void
     */
    public function execute(): void
    {
        try {
            $retentionDays = $this->config->getRetentionDays();
            
            if ($retentionDays <= 0) {
                return; // Keep forever
            }

            $date = new \DateTime();
            $date->modify('-' . $retentionDays . ' days');
            $cutoffDate = $date->format('Y-m-d H:i:s');

            $collection = $this->collectionFactory->create();
            $collection->addFieldToFilter('generated_at', ['lt' => $cutoffDate]);

            $count = $collection->getSize();
            if ($count > 0) {
                foreach ($collection as $feed) {
                    // Delete record only, as requested
                    $this->feedResource->delete($feed);
                }
                
                $this->logger->info(sprintf('Cleaned up %d old feed logs (older than %d days)', $count, $retentionDays));
            }
        } catch (\Exception $e) {
            $this->logger->error('Feed log cleanup failed: ' . $e->getMessage());
        }
    }
}
