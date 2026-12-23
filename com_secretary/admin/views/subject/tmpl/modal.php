<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die; 

\Joomla\CMS\HTML\HTMLHelper::_('behavior.formvalidator');

$app = \Secretary\Joomla::getApplication();

$input = $app->input;
$assoc = \Joomla\CMS\Language\Associations::isEnabled();

\Joomla\CMS\Factory::getDocument()->addScriptDeclaration('
	Joomla.submitbutton = function(task)
	{
		if (task == "subject.cancel" || document.formvalidator.isValid(document.getElementById("subject-form")))
		{

			if (window.opener && (task == "subject.save" || task == "subject.cancel"))
			{
				window.opener.document.closeEditWindow = self;
				window.opener.setTimeout("window.document.closeEditWindow.close()", 1000);
			}

			Joomla.submitform(task, document.getElementById("subject-form"));
		}
	};
');

// Fieldsets to not automatically render by /layouts/joomla/edit/params.php
$this->ignore_fieldsets = array('details', 'display', 'email', 'item_associations');
?>
<div>

<div class="secretary-bar secretary-justify-end">
	<button class="secretary-btn secretary-btn-primary" type="button" onclick="Joomla.submitbutton('subject.apply');"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOOLBAR_APPLY') ?></button>
	<button class="secretary-btn secretary-btn-primary" type="button" onclick="Joomla.submitbutton('subject.save');"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOOLBAR_SAVE') ?></button>
	<button class="secretary-btn" type="button" onclick="Joomla.submitbutton('subject.cancel');"><?php echo \Joomla\CMS\Language\Text::_('JCANCEL') ?></button>
</div>

<hr />

<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&layout=modal&tmpl=component&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="subject-form" class="form-validate">


    <div class="secretary-columns">

        <div class="secretary-col-6">
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CATEGORY'); ?></div>
                <div class="secretary-field-control select-arrow select-arrow-white"><?php echo $this->form->getInput('catid'); ?></div>
            </div>
            <hr />
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('gender'); ?></div>
                <div class="secretary-field-control select-arrow select-arrow-white"><?php echo $this->form->getInput('gender'); ?></div>
            </div>
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('firstname'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('firstname'); ?></div>
            </div>
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('lastname'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('lastname'); ?></div>
            </div>
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('street'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('street'); ?></div>
            </div>
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('zip'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('zip'); ?></div>
            </div>
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('location'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('location'); ?></div>
            </div>
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('email'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('email'); ?></div>
            </div>
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('phone'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('phone'); ?></div>
            </div>
            
        </div>
        
        <div class="secretary-col-6">
        
            <div class="secretary-field">
            <div class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_IMAGE'); ?></div>
            <?php 
            if (!empty($this->item->upload))
            {
                $logoImage = Secretary\Database::getQuery('uploads', $this->item->upload,'id','business,title,folder');?>
                <div class="upload-file">
                            <?php \Secretary\Helpers\Uploads::getUploadFile($logoImage, '', 200); ?>
                </div>
                            <?php if ($canUpload)
                            {
                                ?>
                <div class="upload-file-delete">
                    <input type="checkbox" name="deleteDocument" >&nbsp;<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DELETE');?>
					<input id="jform_upload_title" type="hidden" value="<?php echo $this->item->upload; ?>" name="jform[upload_title]">
                </div>
                <?php } ?>
            <?php } ?>
			<?php 
            if ($canUpload)
            {
                ?>
            <div class="upload-file"><?php echo $this->form->getInput('upload');?></div>	
            <p class="secretary-desc"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT_SIZE_ALLOWED') .' '. \Secretary\Utilities\Number::human_filesize($documentSize) . 'B'; ?></p>
            <?php } ?>
            </div>
            
            <?php if (!empty($this->item->id))
            {
                ?>
            <div class="secretary-field">
            
                <?php $document = \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT'); ?>
                <h3 class="title"><?php echo \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_CREATE_THIS', $document); ?></h3>
                
                <?php 
                $documents	= array();
                
                foreach ($this->documents as $document)
                {
                    $documents[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $document->id, \Joomla\CMS\Language\Text::_($document->title)); }
                ?>
                <select id="add_new_document" data-subject="<?php echo $this->item->id;?>" class="secretary-input">
                    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $documents, 'value', 'text');?>
                </select>
                <div id="add_document" class="secretary-btn secretary-btn-primary"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NEW'); ?></div>
                <script>
                (function($){
                    $('#add_document').click(function(){
                        var subjectId = $('#add_new_document').data('subject');
                        var documentId = $('#add_new_document').val();
                        var url = 'index.php?option=com_secretary&view=document&layout=edit&catid='+documentId+'&subject='+subjectId;
                        window.location.href = url;
                    })
                })(jQuery);
                </script>
            </div>
            <?php } ?>
            
            <hr />
            <div class="secretary-field">
                <h3 class="title title-edit"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CONNECTIONS'); ?></h3>
                <div class="posts multiple-input-selection" data-source="subjects" data-counter="<?php echo $this->contactsCounts; ?>">
                    <div>
                    <input class="search-features" type="text" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SEARCH'); ?>" >
                    </div>
                </div>
            </div>
            <hr />
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('state'); ?></div>
                <div class="secretary-field-control select-arrow select-arrow-white"><?php echo $this->form->getInput('state'); ?></div>
            </div>
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('created'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('created'); ?></div>
            </div>
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('created_by'); ?></div>
                <div class="secretary-field-control"><?php echo $this->form->getInput('created_by'); ?></div>
            </div>
        </div>
    
    </div>
    
	<input type="hidden" name="task" value="" />
	<?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
</form>
