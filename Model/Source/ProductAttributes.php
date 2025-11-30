<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Model\Source;

use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Product Attributes Source Model
 */
class ProductAttributes implements OptionSourceInterface
{
    /**
     * @var CollectionFactory
     */
    private CollectionFactory $attributeCollectionFactory;

    /**
     * @param CollectionFactory $attributeCollectionFactory
     */
    public function __construct(CollectionFactory $attributeCollectionFactory)
    {
        $this->attributeCollectionFactory = $attributeCollectionFactory;
    }

    /**
     * Get options
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        $options = [];
        
        // Get all product attributes
        $collection = $this->attributeCollectionFactory->create();
        $collection->addFieldToFilter('is_visible', 1)
            ->setOrder('frontend_label', 'ASC');
        
        foreach ($collection as $attribute) {
            $code = $attribute->getAttributeCode();
            
            // Skip required attributes (always included)
            if (in_array($code, ['sku', 'name', 'price'])) {
                continue;
            }
            
            // Skip system attributes
            if (in_array($code, ['entity_id', 'attribute_set_id', 'type_id'])) {
                continue;
            }
            
            $label = $attribute->getFrontendLabel();
            if ($label) {
                $options[] = [
                    'value' => $code,
                    'label' => $label . ' (' . $code . ')'
                ];
            }
        }
        
        return $options;
    }
}
