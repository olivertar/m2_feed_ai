<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Orangecat\Feed\Model\Feed;

/**
 * Feed Status Source Model
 */
class FeedStatus implements OptionSourceInterface
{
    /**
     * Get options
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Feed::STATUS_PENDING, 'label' => __('Pending')],
            ['value' => Feed::STATUS_PROCESSING, 'label' => __('Processing')],
            ['value' => Feed::STATUS_COMPLETED, 'label' => __('Completed')],
            ['value' => Feed::STATUS_FAILED, 'label' => __('Failed')],
        ];
    }
}
