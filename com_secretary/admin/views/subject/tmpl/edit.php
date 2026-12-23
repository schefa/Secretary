<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
 
$this->datafields   = \Secretary\Helpers\Items::makeFieldsReadyForList($this->item->fields);

$user = \Secretary\Joomla::getUser(); 
?>

<div class="secretary-main-container">
<?php echo Secretary\HTML::_('datafields.item'); ?>
 
<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=subject&layout=edit&id=' . (int) $this->item->id); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="adminForm" class="form-validate">
    
	<div class="secretary-main-area">
    
        <div class="secretary-toolbar secretary-edit-header">
            <div class="secretary-title">
                <div class="select-arrow"><?php echo $this->form->getInput('catid');?></div>
                <i class="fa fa-angle-right"></i>
                <?php echo Secretary\HTML::_('layout.categoryTitle', 'subjects', $this->form->getValue('catid'), 'COM_SECRETARY_SUBJECT'); ?>
            </div>
            <div class="secretary-edit-actions"><?php $this->addToolbar(); ?></div>
        </div>
    
        <ul class="secretary-tabs" role="tablist">
            <li><a href="#home" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a></li>
            <li><a href="#connections" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CONNECTIONS', true); ?></a></li>
            <li><a href="#documents" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENTS', true); ?></a></li>
            <?php 
            if ($user->authorise('core.admin', 'com_secretary'))
            {
                ?>
            <li><a href="#permission" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSIONS', true); ?></a></li>
            <?php } ?>
            
            <?php if ($this->item->id > 0 && COM_SECRETARY_PDF && !empty($this->defaultTemplate))
            {
                ?>
            <li class="secretary-push-end">
                <a class="secretary-btn secretary-btn-link secretary-btn-pdf" data-joomla-dialog='{"popupType": "iframe", "src": "<?php echo Secretary\Route::create('subject', array('format'=>'pdf', 'id'=> $this->item->id )); ?>"}'><img src="<?php echo SECRETARY_MEDIA_PATH; ?>/images/pdf-20.png" />&nbsp;<?php echo 'PDF'; ?></a>
            </li>
            <?php }  ?>
            
        </ul>
                
        <div class="secretary-tab-panels">
        
            <div class="secretary-tab-panel active" id="home">
             
                <div class="secretary-columns">
    
                    <div class="secretary-col-6"> 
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
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('country'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->form->getInput('country'); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('email'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->form->getInput('email'); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('phone'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->form->getInput('phone'); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('number'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->form->getInput('number'); ?></div>
                        </div>
                        
                    </div>
                    
                    <div class="secretary-col-6">
                    
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ATTACHMENT'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->form->getInput('upload'); ?></div>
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
                            <input name="sync" type="checkbox" value="1" /><?php echo (' synchronization SECRETARY - Joomla user data'); ?>
                        </div>
                        <hr />
                        <div class="secretary-field"> 
                            <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TEMPLATE');?>&nbsp;<a href="index.php?option=com_secretary&view=templates&extension=subjects" target="_blank"><i class="fa fa-external-link"></i></a></label></div>
                            <div class="secretary-field-control"><?php echo $this->itemtemplates; ?></div>
                        </div>
                        
                        <?php if (!empty($this->item->id) && $user->authorise('core.create','com_secretary.document'))
                        {
                            ?>
                        <hr />
                        <div class="secretary-field">
                        
                            <?php $document = \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT'); ?>
                            <h3 class="title"><?php echo \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_CREATE_THIS', $document); ?></h3>
                            
                            <?php 
                            $documents	= array();
                            
                            foreach ($this->document_categories as $document)
                            {
                                $documents[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $document->id, \Joomla\CMS\Language\Text::_($document->title)); }
                            ?>
                            <select id="add_new_document" data-subject="<?php echo $this->item->id;?>">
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

                    </div>

                </div>

                <hr />

                <div>
                    <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?></h3>

                    <div class="fields-items"></div>
                    <div class="field-add-container">
                        <?php echo Secretary\HTML::_('datafields.listOptions', 'subjects' ); ?>
                        <div id="field-add" counter="<?php echo 0 + ($this->datafields['count'] ?? 0); ?>"><span class="fa fa-plus"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NEW'); ?></div>
                    </div>

                </div>

                <hr />
                
            </div>
            
            <div class="secretary-tab-panel" id="connections">
                <?php echo $this->loadTemplate('connections'); ?>
			</div>
            <div class="secretary-tab-panel" id="documents">
                <?php if (!empty($this->item->documents))
                {
                    echo $this->loadTemplate('documents');
                } ?>
			</div>
                
            <?php if ($user->authorise('core.admin', 'com_secretary'))
            {
                ?>
                <div class="secretary-tab-panel" id="permission">
                    <div>
                        <?php echo $this->form->getInput('rules'); ?>
                    </div>
                </div>
            <?php } ?>
        
        </div>
        
	</div>

    <input type="hidden" value="<?php echo $this->item->catid; ?>" name="catid" id="catid" />
	<?php echo $this->form->getInput('id'); ?>
	<input type="hidden" name="task" value="" />
	<?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>

</form>

<?php
$fields	= (isset($this->datafields['fields'])) ? $this->datafields['fields'] : '';
$javaScript = 'Secretary.printFields( ['. $fields .'] );';
$this->document->addScriptDeclaration($javaScript);
?>

</div>
