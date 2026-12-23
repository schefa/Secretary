<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
?>

<div class="secretary-main-container">
 
<?php if ($this->extension == 'fields')
{
    ?>
<div class="field-item" style="display:none;">
	<div class="field-item-title">
		<input id="jform_values_##counter##_key" type="text" class="secretary-input" name="jform[values][##counter##][key]" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_KEY');?>" value="##key##" />
    </div>
	<div class="field-item-values">
		<input id="jform_values_##counter##_value" type="text" class="secretary-input" name="jform[values][##counter##][value]" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NAME');?>" value="##value##" />
    </div>
    <div class="secretary-btn field-remove"><i class="fa fa-remove"></i></div>
</div>
<?php } ?>

<div class="secretary-main-area">
 
	<div class="secretary-toolbar secretary-edit-header">
		<div class="secretary-title">
			<span><?php echo $this->title; ?></span>
		</div>
		<div class="secretary-edit-actions"><?php $this->addToolbar(); ?></div>
	</div>
        
    <fieldset>   
        <form action="<?php echo Secretary\Route::create('item', array('layout'=>'edit','extension'=>$this->extension,'id'=> (int) $this->item->id)); ?>" 
        method="post" enctype="multipart/form-data" name="adminForm" id="adminForm">
        
        	<?php  echo $this->loadTemplate($this->extension); ?>
        	
            <input type="hidden" name="extension" value="<?php echo $this->extension; ?>" />
            <input type="hidden" name="task" value="" />
            <?php echo $this->form->getInput('id'); ?>
            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
        </form>
    </fieldset>

    <?php if ($this->extension == 'settings' && \Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary'))
    :
        ?>
    <div class="secretary-tab-panels">
        <div class="secretary-tab-panel" id="settings_access">

            <div>

                <ul class="secretary-tabs" role="tablist">
                    <?php foreach ($this->rulesList as $title => $rule)
                    :
                        ?>
                    <li><a class="secretary-tab<?php echo ($title == 'component') ? ' active' : ''; ?>" role="tab" href="#permission-<?php echo $title; ?>"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_'. strtoupper($title)); ?></a></li>
                    <?php endforeach; ?>
                </ul>

                <div class="secretary-tab-panels">
                    <?php foreach ($this->rulesList as $title => $rule)
                    :
                        ?>
                    <div id="permission-<?php echo $title ?>" class="secretary-tab-panel<?php echo ($title == 'component') ? ' active' : ''; ?>"><?php echo $rule; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

            </div>

            <div class="secretary-message secretary-message-info"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_RULES_SETTING_NOTES_ITEM');?></div>

        </div>
    </div>
    <?php endif; ?>

</div>

</div>