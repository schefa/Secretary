<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
?>

<div class="secretary-main-container">
<div class="secretary-main-area entry-default">


    <div class="secretary-toolbar">
        <div class="secretary-title">
            <span><a href="<?php echo Secretary\Route::create('folders'); ?>"> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FOLDERS'); ?></a>&nbsp;<i class="fa fa-angle-right"></i>&nbsp;</span>
            <span><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FOLDER'); ?></span>
        </div>
		<?php 
        if ($this->checkedOut == false && (\Secretary\Helpers\Access::edit('folder',$this->item->id,$this->item->created_by)))
        {
            ?>
        <a class="secretary-btn secretary-btn-primary" href="index.php?option=com_secretary&task=folder.edit&id=<?php echo $this->item->id;?>&extension=<?php echo $this->item->extension;?>"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOOLBAR_EDIT'); ?></a>
        <?php } ?>
    </div>


<?php if ($this->item->id)
{
    ?>
    <ul class="secretary-tabs secretary-margin-bottom" role="tablist">
        <li><a href="#home" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a></li>
    </ul>
 
    <div class="secretary-tab-panels">
        <div class="secretary-tab-panel active" id="home">
    
            <div class="secretary-columns">
                <div class="secretary-col-6">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('title'); ?></div>
                        <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->title); ?></div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('alias'); ?></div>
                        <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->alias); ?></div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('parent_id'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->parent_id; ?></div>
                    </div>
                </div>
            </div>
            
            <div class="secretary-margin-bottom">
                <div class="secretary-field">
                    <div class="secretary-field-label"><?php echo $this->form->getLabel('description'); ?></div>
                    <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::formatted($this->item->description); ?></div>
                </div>
            </div>
            
            <div class="secretary-columns">
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('number'); ?></div>
                        <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->number); ?></div>
                    </div>
                </div>
                
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('state'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->state; ?></div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('business'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->business; ?></div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EXTENSION'); ?></label></div>
                        <div class="secretary-field-control"><?php echo $this->item->extension; ?></div>
                    </div>
                </div>
            </div>
            
            <hr />
        
            <div>
                <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?></h3>
                
                <div class="fields-items">
                    <?php if (!empty($this->item->fields) && ($fields = json_decode($this->item->fields, true)))
                    {
                        ?>
                        <?php foreach ($fields as $field)
                        {
                            ?>
                                    
                            <div class="secretary-field">
                                <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_($field[1]); ?></label></div>
                                <div class="secretary-field-control"><?php echo $field[2]; ?></div>
                            </div>
    
                        <?php } ?>
                    <?php } ?>
                </div>
                
            </div>
                
        </div>
        
    </div>
    
<?php } ?>    
</div>  
</div>
