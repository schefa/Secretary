<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$extension = 'times';

$user = \Secretary\Joomla::getUser(); 

$locationTitle = Secretary\Database::getQuery('locations',$this->item->location_id,'id','title','loadResult');
?>
               
<ul class="secretary-tabs" role="tablist">
    <li><a href="#home" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a></li>
    <li><a href="#fields" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS', true); ?></a></li>
    <?php 
    if ($user->authorise('core.admin', 'com_secretary'))
    {
        ?>
    <li><a href="#permission" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSIONS', true); ?></a></li>
    <?php } ?>
</ul>

<div class="secretary-tab-panels">

    <div class="secretary-tab-panel active" id="home">
    
    <fieldset class="secretary-fieldset">
    
        <div class="secretary-columns">
        
            <div class="secretary-col-3">
                <div class="secretary-field">
                <div class="secretary-field-label">
                	<label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_LOCATION_TIMES').Secretary\HTML::_('search.locations','','times');?></label>
                </div>
                <div class="secretary-field-control"> 
                    <?php echo $this->form->getInput('location_id'); ?>
                </div>
                </div>
            </div>
            <div class="secretary-col-4">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('title'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('title'); ?></div>
            </div>
            <div class="secretary-col-3">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('catid'); ?></div>
                <div class="secretary-field-control select-arrow select-arrow-white select-large"><?php echo $this->form->getInput('catid'); ?></div>
            </div>
            <div class="secretary-col-2">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('state'); ?></div>
                <div class="secretary-field-control select-arrow select-arrow-white select-large"><?php echo $this->form->getInput('state'); ?></div>
            </div>
            
			<div class="secretary-col-12"><hr /></div>
            
            <div class="secretary-col-4">
                <div class="secretary-field">
                    <div class="secretary-field-label"><?php echo $this->form->getLabel('startDate'); ?></div>
                    <div class="secretary-field-control"><?php echo $this->form->getInput('startDate'); ?></div>
                </div>
            </div>
            <div class="secretary-col-4">
                <div class="secretary-field">
                    <div class="secretary-field-label"><?php echo $this->form->getLabel('endDate'); ?></div>
                    <div class="secretary-field-control"><?php echo $this->form->getInput('endDate'); ?></div>
                </div>
            </div>
            <div class="secretary-col-4">
                <div class="secretary-field">
                    <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECTS'); ?></label></div>
                    <div class="posts multiple-input-selection" data-counter="<?php echo $this->contactsCounts; ?>">
                        <div>
                        <input class="search-features" type="text" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SEARCH'); ?>" >
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="secretary-col-12">
            <hr />
                <div class="secretary-field-label"><?php echo $this->form->getLabel('text'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('text'); ?></div>
            </div>
            
        </div>
        
    
        <div class="secretary-field">
            <div class="secretary-field-label"><?php echo $this->form->getLabel('upload'); ?></div>
            <div class="secretary-field-control"><?php echo $this->form->getInput('upload'); ?></div>
        </div>
    
        <hr />
        
        
        
    </fieldset>
        
        
    
    </div>
    
    <div class="secretary-tab-panel" id="fields">
        <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?></h3>
        
        <div class="fields-items"></div>
        <div class="field-add-container">
            <?php echo Secretary\HTML::_('datafields.listOptions', $extension ); ?>
            <div id="field-add" counter="<?php echo 0 + $this->datafields['count']; ?>"><span class="fa fa-plus"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NEW'); ?></div>
        </div>
    </div>
    
    <?php if ($user->authorise('core.admin', 'com_secretary'))
    {
        ?>
        <div class="secretary-tab-panel" id="permission">
            <fieldset>
                <?php echo $this->form->getInput('rules'); ?>
            </fieldset>
        </div>
	<?php } ?>
    
</div>	
         