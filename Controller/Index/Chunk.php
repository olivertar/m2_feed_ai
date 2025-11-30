<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Controller\Index;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Filesystem;
use Psr\Log\LoggerInterface;

/**
 * Feed Chunk Controller
 * URL: /feed/{store_code}/chunk-{number}.json
 */
class Chunk implements HttpGetActionInterface
{
    /**
     * @var RequestInterface
     */
    private RequestInterface $request;

    /**
     * @var JsonFactory
     */
    private JsonFactory $jsonFactory;

    /**
     * @var Filesystem
     */
    private Filesystem $filesystem;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @param RequestInterface $request
     * @param JsonFactory $jsonFactory
     * @param Filesystem $filesystem
     * @param LoggerInterface $logger
     */
    public function __construct(
        RequestInterface $request,
        JsonFactory $jsonFactory,
        Filesystem $filesystem,
        LoggerInterface $logger
    ) {
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->filesystem = $filesystem;
        $this->logger = $logger;
    }

    /**
     * Execute action
     *
     * @return Json
     */
    public function execute(): Json
    {
        $storeCode = $this->request->getParam('store', 'default');
        $chunkNumber = (int)$this->request->getParam('chunk', 1);
        
        $mediaDirectory = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);
        $filePath = "feed/{$storeCode}/chunk-{$chunkNumber}.json";

        /** @var Json $result */
        $result = $this->jsonFactory->create();

        if (!$mediaDirectory->isFile($filePath)) {
            return $result->setHttpResponseCode(404)
                ->setData(['error' => "Chunk {$chunkNumber} not found for store: {$storeCode}"]);
        }

        try {
            $content = $mediaDirectory->readFile($filePath);
            $data = json_decode($content, true);

            return $result->setData($data)
                ->setHeader('Content-Type', 'application/json', true)
                ->setHeader('Cache-Control', 'public, max-age=3600', true);
        } catch (\Exception $e) {
            $this->logger->error('Error reading chunk file: ' . $e->getMessage());
            return $result->setHttpResponseCode(500)
                ->setData(['error' => 'Error reading chunk file']);
        }
    }
}
