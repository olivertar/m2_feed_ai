<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\Feed\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * Class ManualLink
 */
class ManualLink extends Field
{
    /**
     * Retrieve element HTML
     *
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $url = $this->getUrl('productfeed/manual/index');
        $label = __('Click here to view the User Manual');
        
        return '<div class="control-value"><a href="' . $url . '" target="_blank">' . $label . '</a></div>';
    }
}
