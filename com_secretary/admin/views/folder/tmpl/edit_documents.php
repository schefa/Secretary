<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

?>

<hr>

<div class="secretary-columns secretary-margin-bottom">
    <div class="secretary-col-4">
        <label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TEMPLATE');?></label>
        <div class="secretary-field">
        <?php echo $this->itemtemplates; ?>
        </div>
    </div>
    <div class="secretary-col-4">
        <label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL_TEMPLATE');?></label>
        <div class="secretary-field">
        <?php echo $this->emailtemplates; ?>
        </div>
    </div>
    <div class="secretary-col-4">
        <label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_USAGE');?></label>
        <div class="secretary-field">
         <?php echo $this->productUsageOption ;?>  
        </div>
    </div>
</div>
