<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Model;

use Magento\Framework\Model\AbstractModel;
use Orangecat\Feed\Model\ResourceModel\Feed as FeedResource;

/**
 * Feed Model
 */
class Feed extends AbstractModel
{
    /**
     * Status constants
     */
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(FeedResource::class);
    }

    /**
     * Get feed ID
     *
     * @return int|null
     */
    public function getFeedId(): ?int
    {
        return $this->getData('feed_id') ? (int)$this->getData('feed_id') : null;
    }

    /**
     * Get store ID
     *
     * @return int
     */
    public function getStoreId(): int
    {
        return (int)$this->getData('store_id');
    }

    /**
     * Set store ID
     *
     * @param int $storeId
     * @return $this
     */
    public function setStoreId(int $storeId): self
    {
        return $this->setData('store_id', $storeId);
    }

    /**
     * Get chunk number
     *
     * @return int
     */
    public function getChunkNumber(): int
    {
        return (int)$this->getData('chunk_number');
    }

    /**
     * Set chunk number
     *
     * @param int $chunkNumber
     * @return $this
     */
    public function setChunkNumber(int $chunkNumber): self
    {
        return $this->setData('chunk_number', $chunkNumber);
    }

    /**
     * Get total chunks
     *
     * @return int
     */
    public function getTotalChunks(): int
    {
        return (int)$this->getData('total_chunks');
    }

    /**
     * Set total chunks
     *
     * @param int $totalChunks
     * @return $this
     */
    public function setTotalChunks(int $totalChunks): self
    {
        return $this->setData('total_chunks', $totalChunks);
    }

    /**
     * Get file path
     *
     * @return string
     */
    public function getFilePath(): string
    {
        return (string)$this->getData('file_path');
    }

    /**
     * Set file path
     *
     * @param string $filePath
     * @return $this
     */
    public function setFilePath(string $filePath): self
    {
        return $this->setData('file_path', $filePath);
    }

    /**
     * Get product count
     *
     * @return int
     */
    public function getProductCount(): int
    {
        return (int)$this->getData('product_count');
    }

    /**
     * Set product count
     *
     * @param int $count
     * @return $this
     */
    public function setProductCount(int $count): self
    {
        return $this->setData('product_count', $count);
    }

    /**
     * Get file size
     *
     * @return int
     */
    public function getFileSize(): int
    {
        return (int)$this->getData('file_size');
    }

    /**
     * Set file size
     *
     * @param int $size
     * @return $this
     */
    public function setFileSize(int $size): self
    {
        return $this->setData('file_size', $size);
    }

    /**
     * Get status
     *
     * @return string
     */
    public function getStatus(): string
    {
        return (string)$this->getData('status');
    }

    /**
     * Set status
     *
     * @param string $status
     * @return $this
     */
    public function setStatus(string $status): self
    {
        return $this->setData('status', $status);
    }

    /**
     * Get progress
     *
     * @return int
     */
    public function getProgress(): int
    {
        return (int)$this->getData('progress');
    }

    /**
     * Set progress
     *
     * @param int $progress
     * @return $this
     */
    public function setProgress(int $progress): self
    {
        return $this->setData('progress', $progress);
    }

    /**
     * Get current chunk
     *
     * @return int
     */
    public function getCurrentChunk(): int
    {
        return (int)$this->getData('current_chunk');
    }

    /**
     * Set current chunk
     *
     * @param int $chunk
     * @return $this
     */
    public function setCurrentChunk(int $chunk): self
    {
        return $this->setData('current_chunk', $chunk);
    }

    /**
     * Get error message
     *
     * @return string|null
     */
    public function getErrorMessage(): ?string
    {
        return $this->getData('error_message');
    }

    /**
     * Set error message
     *
     * @param string|null $message
     * @return $this
     */
    public function setErrorMessage(?string $message): self
    {
        return $this->setData('error_message', $message);
    }
}
