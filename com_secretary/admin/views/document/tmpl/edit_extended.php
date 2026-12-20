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

<div class="row">
    
    <div class="col-md-4">
        <div class="document-additional">
            <div id="productUsage" class="control-group">
                <h3 class="title"><i class="fa fa-shopping-cart"></i> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_USAGE');?></h3>
                <?php echo $this->productUsageOption ;?>       
                <div class="secretary-desc margin-top"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_USAGE_DESC');?></div>
            </div>
        </div>
    </div>
    
    <div class="col-md-5">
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
            <select id="document-repetition-check" type="text" class="form-control" name="jform[repetition][check]" >
                <?php
                $rows = array( 0	=>"JNO", 1	=>"JYES", ); $check	= array();
                
                foreach ($rows AS $key => $value)
                {
                    $check[]	= \Joomla\CMS\HTML\HTMLHelper::_('select.option',	$key, \Joomla\CMS\Language\Text::_($value)); }
                $repetitionChecked = (isset($this->item->repetition)) ? $this->item->repetition['check'] : 0;
                echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $check, 'value', 'text', $repetitionChecked, true);
                ?>
            </select>
            
            <div class="repetition-container clearfix <?php if ($repetitionChecked == 1)
            {
                echo 'out';}?>">

                <table>
                
                	<tr>
                    	<td><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION_PLAN');?></td>
                    	<td><input name="jform[repetition][endTime]" type="number" step="1" min="1" class="form-control" value="<?php 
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
                        <input name="jform[repetition][zyklus]" class="form-control" type="number" step="1" min="1" value="<?php if (isset($this->item->repetition['zyklus']))
                        {
                            echo $this->item->repetition['zyklus']; }
                                                                                                                           else
                                                                                                                           {
                                                                                                                                                                                                                               echo 1; } ?>" placeholder="Interval" />
                        
                        <select type="text" name="jform[repetition][type]" class="form-control">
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
    
    
    <div class="col-md-12">
        <div class="document-additional">
            <h3 class="title"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?></h3>
            <div class="secretary-desc margin-bottom"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS_FIELDS_DESC');?></div>
            
            <div class="fields-items"></div>
            <div class="field-add-container clearfix">
                <?php echo Secretary\HTML::_('datafields.listOptions', $this->extension, array('pUsage','template','emailtemplate','docsSoll','docsSollTax','docsHaben','docsHabenTax','anrede') ); ?>
                <div id="field-add" counter="<?php echo 0 + $this->item->datafields['count']; ?>"><span class="fa fa-plus"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NEW'); ?></div>
            </div>
        </div>
    </div>
    
</div>				
         