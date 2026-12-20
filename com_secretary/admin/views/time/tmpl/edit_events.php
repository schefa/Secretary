<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$extension = 'times';

$user = \Secretary\Joomla::getUser(); 
?>
               
<ul class="nav nav-tabs fullwidth" id="myTab" role="tablist">
    <li class="nav-item"><a href="#home" role="tab" data-bs-toggle="tab" class="nav-link active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a></li>
    <li class="nav-item"><a href="#attendees" role="tab" data-bs-toggle="tab" class="nav-link"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TIME_CONTACTS', true); ?></a></li>
    <li class="nav-item"><a href="#fields" role="tab" data-bs-toggle="tab" class="nav-link"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS', true); ?></a></li>
    <?php 
    if ($user->authorise('core.admin', 'com_secretary'))
    {
        ?>
    <li class="nav-item"><a href="#permission" role="tab" data-bs-toggle="tab" class="nav-link"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSIONS', true); ?></a></li>
    <?php } ?>
</ul>

<div class="tab-content">

    <div class="tab-pane active" id="home">
    
        <div class="row">
            <div class="col-md-9">
            
            <fieldset class="adminform">
            
                <div class="row-fluid">
                
                    <div class="col-md-6">
                        <div class="control-label"><?php echo $this->form->getLabel('title'); ?></div>
                        <div class="controls"><?php echo $this->form->getInput('title'); ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="control-label"><?php echo $this->form->getLabel('catid'); ?></div>
                        <div class="controls"><?php echo $this->form->getInput('catid'); ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="control-label"><?php echo $this->form->getLabel('state'); ?></div>
                        <div class="controls"><?php echo $this->form->getInput('state'); ?></div>
                    </div>
                    
                    <div class="col-md-12"><hr /></div>
                    
                    <div class="col-md-6">
                        <div class="control-group">
                            <div class="control-label"><?php echo $this->form->getLabel('startDate'); ?></div>
                            <div class="controls"><?php echo $this->form->getInput('startDate'); ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="control-group">
                            <div class="control-label"><?php echo $this->form->getLabel('endDate'); ?></div>
                            <div class="controls"><?php echo $this->form->getInput('endDate'); ?></div>
                        </div>
                    </div>
                    
                    <div id="entry-repetition" class="col-md-12">
            <label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION');?></label>
            <?php 
			if (empty($this->item->id))
			{
				echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION_CONDITION_TO_USE');
			}
            else
            {
                ?>
            <select id="document-repetition-check" type="text" class="form-control" name="jform[repetition][check]" >
                <option value="0" <?php if (isset($this->item->repetition) && $this->item->repetition['check'] == 0)
                {
                    echo ' selected="selected"' ?>><?php echo \Joomla\CMS\Language\Text::_('JNO');
                                  } ?></option>
                <option value="1" <?php 
                if (isset($this->item->repetition) && $this->item->repetition['check'] == 1)
                {
                                echo ' selected="selected"' ?>><?php echo \Joomla\CMS\Language\Text::_('JYES');
                } ?></option>
            </select>
            
            <div class="repetition-container clearfix <?php if (isset($this->item->repetition) && $this->item->repetition['check'] == 1)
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
                    
                    <div class="col-md-12">
                    <hr />
                        <div class="control-label"><?php echo $this->form->getLabel('text'); ?></div>
                        <div class="controls"><?php echo $this->form->getInput('text'); ?></div>
                    </div>
                    
                </div>
                
            </fieldset>
                
            </div>
            <div class="col-md-3">
                <div class="row-fluid">
                
                    <div class="control-group">
                        <div class="control-label"><?php echo $this->form->getLabel('upload'); ?></div>
                        <div class="controls"><?php echo $this->form->getInput('upload'); ?></div>
                    </div>
                    
                    <div class="control-group">
                        <div class="control-label">
                        	<label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_LOCATION_TIMES').Secretary\HTML::_('search.locations','','times');?></label>
                        </div>
                        <div class="controls"> 
                            <?php echo $this->form->getInput('location_id'); ?>
                        </div>
                    </div>
                    
                    <hr>
                    <h4><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUDGET'); ?></h4>
                    <div class="control-group">
                        <div class="control-label">
                        	<label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT').Secretary\HTML::_('search.documents');?></label>
                        </div>
                        <div class="controls"> 
							<?php echo $this->form->getInput('document_id'); ?>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
    
    </div>
    
    <div class="tab-pane" id="attendees">

        <div class="control-group">
            <div class="control-label"><?php echo $this->form->getLabel('access'); ?></div>
            <div class="controls"><?php echo $this->form->getInput('access'); ?></div>
        </div>      
        <div class="control-group">
            <div class="control-label"><?php echo $this->form->getLabel('maxContacts'); ?></div>
            <div class="controls"><?php echo $this->form->getInput('maxContacts'); ?></div>
        </div>
        <div class="control-group">
            <div class="control-label"><?php echo $this->form->getLabel('contacts'); ?></div>
            <div class="posts multiple-input-selection clearfix" data-counter="<?php echo $this->contactsCounts; ?>">
                <div>
                <input class="search-features uk-form-blank" type="text" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SEARCH'); ?>" >
                </div>
            </div>
        </div>
        
    </div>
    
    <div class="tab-pane" id="fields">
        <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?></h3>
        
        <div class="fields-items"></div>
        <div class="field-add-container clearfix">
            <?php echo Secretary\HTML::_('datafields.listOptions', $extension ); ?>
            <div id="field-add" counter="<?php echo 0 + $this->datafields['count']; ?>"><span class="fa fa-plus"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NEW'); ?></div>
        </div>
    </div>
    
    <?php if ($user->authorise('core.admin', 'com_secretary'))
    {
        ?>
        <div class="tab-pane" id="permission">
            <fieldset>
                <?php echo $this->form->getInput('rules'); ?>
            </fieldset>
        </div>
	<?php } ?>
</div>	
         