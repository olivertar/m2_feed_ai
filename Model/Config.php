<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Feed Configuration Model
 */
class Config
{
    /**
     * Configuration paths
     */
    private const XML_PATH_ENABLED = 'orangecat_feed/general/enabled';
    private const XML_PATH_CRON_SCHEDULE = 'orangecat_feed/general/cron_schedule';
    private const XML_PATH_FEED_FILENAME = 'orangecat_feed/general/feed_filename';
    private const XML_PATH_CHUNK_SIZE = 'orangecat_feed/general/chunk_size';
    private const XML_PATH_PRODUCT_ATTRIBUTES = 'orangecat_feed/general/product_attributes';
    private const XML_PATH_INCLUDE_IMAGE = 'orangecat_feed/general/include_image';
    private const XML_PATH_INCLUDE_FAQS = 'orangecat_feed/general/include_faqs';
    private const XML_PATH_OUTPUT_FORMAT = 'orangecat_feed/general/output_format';

    private const XML_PATH_RETENTION_DAYS = 'orangecat_feed/cleanup/retention_days';

    /**
     * @var ScopeConfigInterface
     */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Check if feed generation is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get cron schedule
     *
     * @return string
     */
    public function getCronSchedule(): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_CRON_SCHEDULE,
            ScopeConfigInterface::SCOPE_TYPE_DEFAULT
        ) ?: '0 2 * * *'; // Default: daily at 2 AM
    }

    /**
     * Get feed filename
     *
     * @param int|null $storeId
     * @return string
     */
    public function getFeedFilename(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_FEED_FILENAME,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ) ?: 'products';
    }

    /**
     * Get chunk size
     *
     * @param int|null $storeId
     * @return int
     */
    public function getChunkSize(?int $storeId = null): int
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_CHUNK_SIZE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        return $value ? (int)$value : 500;
    }

    /**
     * Get selected product attributes
     *
     * @param int|null $storeId
     * @return array
     */
    public function getSelectedAttributes(?int $storeId = null): array
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_PRODUCT_ATTRIBUTES,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        
        if (!$value) {
            return [];
        }
        
        return explode(',', $value);
    }

    /**
     * Check if should include product image
     *
     * @param int|null $storeId
     * @return bool
     */
    public function includeImage(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_INCLUDE_IMAGE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Check if should include FAQs
     *
     * @param int|null $storeId
     * @return bool
     */
    public function includeFaqs(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_INCLUDE_FAQS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get output format
     *
     * @param int|null $storeId
     * @return string
     */
    public function getOutputFormat(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_OUTPUT_FORMAT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ) ?: 'json';
    }

    /**
     * Get log retention days
     *
     * @return int
     */
    public function getRetentionDays(): int
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_RETENTION_DAYS,
            ScopeConfigInterface::SCOPE_TYPE_DEFAULT
        );
        // Default to 30 days if not set, allow 0 to mean "keep forever" if explicitly set to 0? 
        // Actually, let's say if it's null/empty, default to 30.
        return ($value === null || $value === '') ? 30 : (int)$value;
    }
}
