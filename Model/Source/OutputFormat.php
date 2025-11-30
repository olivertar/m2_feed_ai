<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Output Format Source Model
 */
class OutputFormat implements OptionSourceInterface
{
    /**
     * Get options
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'json', 'label' => __('JSON (Standard)')],
        ];
    }
}
