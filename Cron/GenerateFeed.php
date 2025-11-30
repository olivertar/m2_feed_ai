<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Cron;

use Magento\Store\Model\StoreManagerInterface;
use Orangecat\Feed\Model\Config;
use Orangecat\Feed\Service\FeedGenerator;
use Psr\Log\LoggerInterface;

/**
 * Generate Feed Cron Job
 */
class GenerateFeed
{
    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var FeedGenerator
     */
    private FeedGenerator $feedGenerator;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @param Config $config
     * @param FeedGenerator $feedGenerator
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        FeedGenerator $feedGenerator,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->feedGenerator = $feedGenerator;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
    }

    /**
     * Execute cron job
     *
     * @return void
     */
    public function execute(): void
    {
        if (!$this->config->isEnabled()) {
            $this->logger->info('Feed generation is disabled');
            return;
        }

        $this->logger->info('Starting feed generation cron job');

        $stores = $this->storeManager->getStores();

        foreach ($stores as $store) {
            $storeId = (int)$store->getId();

            if (!$this->config->isEnabled($storeId)) {
                continue;
            }

            try {
                $this->feedGenerator->generate($storeId);
                $this->logger->info("Feed generated successfully for store: {$store->getCode()}");
            } catch (\Exception $e) {
                $this->logger->error(
                    "Feed generation failed for store {$store->getCode()}: {$e->getMessage()}"
                );
            }
        }

        $this->logger->info('Feed generation cron job completed');
    }
}
