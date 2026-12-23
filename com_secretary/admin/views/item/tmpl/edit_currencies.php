<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
?>

<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('currency'); ?></div>
    <div class="secretary-field-control"><?php echo $this->form->getInput('currency'); ?></div>
</div>
<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('title'); ?></div>
    <div class="secretary-field-control"><?php echo $this->form->getInput('title'); ?></div>
</div>
<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('symbol'); ?></div>
    <div class="secretary-field-control"><?php echo $this->form->getInput('symbol'); ?></div>
</div>
