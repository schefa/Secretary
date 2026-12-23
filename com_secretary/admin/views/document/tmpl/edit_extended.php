<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$user = \Secretary\Joomla::getUser();
$canUpload = $user->authorise('core.upload', 'com_secretary');
?>

<div class="document-settings">

    <div class="document-additional">
        <h3 class="title"><i class="fa fa-money"></i> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ENTRY_PAYMENTINFORMATIONEN'); ?></h3>
        <div class="secretary-field">
            <?php echo $this->form->getLabel('state'); ?>
            <div class="secretary-field-control"><?php echo $this->form->getInput('state'); ?></div>
        </div>
        <div class="secretary-field">
            <?php echo $this->form->getLabel('deadline'); ?>
            <div class="secretary-field-control"><?php echo $this->form->getInput('deadline'); ?></div>
        </div>
        <div class="secretary-field">
            <?php echo $this->form->getLabel('paid'); ?>
            <div class="secretary-field-control">
                <div class="secretary-input-group">
                    <div class="secretary-input-group-left"><?php echo $this->form->getInput('paid'); ?></div>
                    <div class="secretary-input-group-right currency-control"><?php echo $this->item->currencySymbol; ?></div>
                </div>
            </div>
        </div>
        <div class="secretary-field">
            <?php echo $this->form->getLabel('currency'); ?>
            <div class="secretary-field-control"><?php echo $this->form->getInput('currency'); ?></div>
        </div>
    </div>

    <div class="document-additional">
        <h3 class="title"><i class="fa fa-file-text-o"></i> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TEMPLATES'); ?></h3>
        <div class="secretary-field">
            <h4 class="title"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TEMPLATE'); ?>&nbsp;<a href="index.php?option=com_secretary&view=templates&extension=documents" target="_blank"><i class="fa fa-external-link"></i></a></h4>
            <?php echo $this->itemtemplates; ?>
        </div>
        <?php if (isset($this->item->message['template']))
        {
            ?>
            <div class="secretary-field">
                <h4 class="title"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL'); ?>&nbsp;<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TEMPLATE'); ?></h4>
                <?php echo $this->emailtemplates; ?>
                <?php
                if (isset($this->item->message['subject']))
                {
                    ?>
                    <input type="hidden" name="jform[fields][message][subject]" value="<?php echo $this->escape($this->item->message['subject']); ?>" />
                <?php } ?>
                <?php
                if (isset($this->item->message['id']))
                {
                    ?>
                    <input type="hidden" name="jform[fields][message][id]" value="<?php echo (int) $this->item->message['id']; ?>" />
                <?php } ?>
                <?php
                if (isset($this->item->message['text']))
                {
                    ?>
                    <input type="hidden" name="jform[fields][message][text]" value="<?php echo $this->escape($this->item->message['text']); ?>" />
                <?php } ?>
                <?php
                if (isset($this->item->message['emailed']))
                {
                    ?>
                    <input type="hidden" name="jform[fields][message][emailed]" value="<?php echo $this->item->message['emailed']; ?>" />
                <?php } ?>
            </div>
        <?php } ?>

        <?php if ($this->state->params->get('documents_frontend') == 1 && !empty($this->item->id) && $this->item->template > 0)
        {
            $key = md5($this->item->id . $this->item->createdEntry . $this->item->subjectid . $this->item->total);
            $fontendlink = \Joomla\CMS\Uri\Uri::root() . 'index.php?option=com_secretary&view=document&id=' . $this->item->id . '&key=' . $key;
            ?>
            <div class="secretary-field">
                <p class="secretary-desc"><a href="<?php echo $fontendlink ?>" target="_blank"><?php echo $fontendlink; ?></a></p>
            </div>
        <?php } ?>
    </div>

    <div class="document-additional">
        <div id="productUsage" class="secretary-field">
            <h3 class="title"><i class="fa fa-shopping-cart"></i> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_USAGE');?></h3>
            <?php echo $this->productUsageOption ;?>       
            <div class="secretary-desc secretary-margin-top"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_USAGE_DESC');?></div>
        </div>
    </div>

    <div class="document-additional">
        <h3 class="title"><i class="fa fa-building-o"></i> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_LOCATION_DOCUMENTS'); ?>&nbsp;<a href="index.php?option=com_secretary&view=locations&extension=documents" target="_blank"><i class="fa fa-external-link"></i></a></h3>
        <div class="secretary-field-control"><?php echo $this->form->getInput('office'); ?></div>
    </div>

    <div class="document-additional">
        <h3 class="title"><i class="fa fa-paperclip"></i> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT_DESC'); ?>&nbsp;<a href="index.php?option=com_secretary&view=items&extension=uploads" target="_blank"><i class="fa fa-external-link"></i></a></h3>
        <div class="secretary-field-control"><?php echo $this->form->getInput('upload'); ?></div>
    </div>

    <div id="document-repetition" class="document-additional">
        
        <h3 class="title"><i class="fa fa-calendar"></i> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION');?></h3>
        <?php
        if (empty($this->item->id))
        {
            echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION_CONDITION_TO_USE');
        }
        else
        {
            ?>
        <select id="document-repetition-check" type="text" class="secretary-input" name="jform[repetition][check]" >
            <?php
            $rows = array( 0	=>"JNO", 1	=>"JYES", ); $check	= array();
            
            foreach ($rows AS $key => $value)
            {
                $check[]	= \Joomla\CMS\HTML\HTMLHelper::_('select.option',	$key, \Joomla\CMS\Language\Text::_($value)); }
            $repetitionChecked = (isset($this->item->repetition)) ? $this->item->repetition['check'] : 0;
            echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $check, 'value', 'text', $repetitionChecked, true);
            ?>
        </select>
        
        <div class="repetition-container <?php if ($repetitionChecked == 1)
        {
            echo 'out';}?>">

            <table>
            
            	<tr>
                	<td><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION_PLAN');?></td>
                	<td><input name="jform[repetition][endTime]" type="number" step="1" min="1" class="secretary-input" value="<?php 
                    if (isset($this->item->repetition['endTime']))
                    {
                        echo $this->item->repetition['endTime']; }
                    else
                    {
                        echo 1;}?>" placholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_END');?>" /> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ENTRIES');?></td>
                </tr>
                
            	<tr>
                	<td colspan="2"><div class="repetition-container-hint"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION_PLAN_DESC');?></div>
                    </td>
                </tr>
            
            	<tr>
                	<td><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION_PERIOD');?></td>
                	<td>
                    <input name="jform[repetition][zyklus]" class="secretary-input" type="number" step="1" min="1" value="<?php if (isset($this->item->repetition['zyklus']))
                    {
                        echo $this->item->repetition['zyklus']; }
                                                                                                                          else
                                                                                                                          {
                                                                                                                                                                                                                           echo 1; } ?>" placeholder="Interval" />
                    
                    <select type="text" name="jform[repetition][type]" class="secretary-input">
                        <?php
                        $rows = array( 'days' =>"COM_SECRETARY_DAYS", 'weeks' =>"COM_SECRETARY_WEEKS", 'months' =>"COM_SECRETARY_MONTHS" ); $type = array();
                        
                        foreach ($rows AS $key => $value)
                        {
                            $type[]	= \Joomla\CMS\HTML\HTMLHelper::_('select.option',	$key, \Joomla\CMS\Language\Text::_($value)); }
                        echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $type, 'value', 'text', $this->item->repetition['type'] ?? '', true);
                        ?>
                    </select>
                    </td>
                </tr>
                
            	<tr>
                	<td colspan="2"><div class="repetition-container-hint"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION_PERIOD_DESC');?></div>
                    </td>
                </tr>
            	<tr>
                	<td colspan="2"><div class="repetition-container-hint"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION_PERIOD_EXAMPLE');?></div>
                    </td>
                </tr>
                
            </table>
            
            
        </div>
                    <?php } ?>
        
    </div>

</div>

<div class="document-additional">
    <h3 class="title"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?></h3>
    <div class="secretary-desc secretary-margin-bottom"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS_FIELDS_DESC');?></div>
    
    <div class="fields-items"></div>
    <div class="field-add-container">
        <?php echo Secretary\HTML::_('datafields.listOptions', $this->extension, array('pUsage','template','emailtemplate','docsSoll','docsSollTax','docsHaben','docsHabenTax','anrede') ); ?>
        <div id="field-add" counter="<?php echo 0 + $this->item->datafields['count']; ?>"><span class="fa fa-plus"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NEW'); ?></div>
    </div>
</div>
