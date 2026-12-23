<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
?>

<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('title'); ?></div>
    <div class="secretary-field-control"><?php echo $this->form->getInput('title'); ?></div>
</div>
<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('description'); ?></div>
    <div class="secretary-field-control"><?php echo $this->form->getInput('description'); ?></div>
</div>

<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('extension'); ?></div>
    <div class="secretary-field-control"><?php echo $this->form->getInput('extension'); ?></div>
</div>

<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('closeTask'); ?></div>
    <div class="secretary-field-control"><?php echo $this->form->getInput('closeTask'); ?></div>
</div>
<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('class'); ?></div>
    <div class="secretary-field-control"><?php echo $this->form->getInput('class'); ?></div>
</div>
<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('icon'); ?></div>
    <div class="secretary-field-control"><?php echo $this->form->getInput('icon'); ?></div>
</div>