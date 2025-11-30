<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Class ViewAction
 */
class ViewAction extends Column
{
    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param StoreManagerInterface $storeManager
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        StoreManagerInterface $storeManager,
        array $components = [],
        array $data = []
    ) {
        $this->storeManager = $storeManager;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (isset($dataSource['data']['items'])) {
            $mediaUrl = $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
            
            foreach ($dataSource['data']['items'] as & $item) {
                if (isset($item['file_path'])) {
                    // file_path is stored relative to media dir, e.g. feed/default/index.json
                    // But wait, in FeedGenerator.php:
                    // $filePath = "{$dir}/{$filename}.json"; -> feed/store_code/index.json
                    // And mediaDirectory->writeFile writes relative to media dir.
                    // So file_path in DB is likely relative to media dir.
                    
                    // Let's check FeedGenerator.php again to be sure what is saved.
                    // $this->mediaDirectory->writeFile($filePath, $content);
                    // $this->saveFeedRecord(..., $filePath, ...);
                    // Yes, it saves the relative path.
                    
                    // However, sometimes file_path might contain 'pub/media' if not careful, but based on code it seems clean.
                    // Let's assume it's relative to media root.
                    
                    $url = $mediaUrl . $item['file_path'];
                    
                    $item[$this->getData('name')] = sprintf(
                        '<a href="%s" target="_blank">%s</a>',
                        $url,
                        __('View')
                    );
                }
            }
        }

        return $dataSource;
    }
}
