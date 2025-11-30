<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Chunk Size Source Model
 */
class ChunkSize implements OptionSourceInterface
{
    /**
     * Get options
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => '0', 'label' => __('No Chunking (Single File)')],
            ['value' => '100', 'label' => __('100 products per chunk')],
            ['value' => '250', 'label' => __('250 products per chunk')],
            ['value' => '500', 'label' => __('500 products per chunk (Recommended)')],
            ['value' => '1000', 'label' => __('1000 products per chunk')],
            ['value' => '2000', 'label' => __('2000 products per chunk')],
        ];
    }
}
