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

    <div>

        <div class="secretary-toolbar">
            <div class="secretary-title">
    			<span><a href="<?php echo Secretary\Route::create('subjects'); ?>"> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECTS'); ?></a>&nbsp;<i class="fa fa-angle-right"></i>&nbsp;</span>
           		<span><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECT'); ?></span>
            </div>
                    
			<?php if ($this->checkedOut == false && (\Secretary\Helpers\Access::edit('subject',$this->item->id,$this->item->created_by)))
			{
                ?>
            <a class="secretary-btn secretary-btn-primary" href="index.php?option=com_secretary&task=subject.edit&id=<?php echo $this->item->id;?>&catid=<?php echo $this->item->catid;?>"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOOLBAR_EDIT'); ?></a>
            <?php } ?>
        </div>
                
        <ul class="secretary-tabs" role="tablist">
            <li><a href="#home" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a></li>
            <li><a href="#documents" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENTS', true); ?></a></li>
            <li><a href="#projects" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PROJECTS', true); ?></a></li>
        </ul>
                
        <div class="secretary-tab-panels">
        
            <div class="secretary-tab-panel active" id="home">
             
                <div class="secretary-columns">
    
                    <div class="secretary-col-6">
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CATEGORY'); ?></div>
                            <div class="secretary-field-control">
                            <?php if (isset($this->item->catid))
                            {
                                $catTitle = Secretary\Database::getQuery('folders', $this->item->catid,'id','title','loadResult'); 
                                echo \Joomla\CMS\Language\Text::_($catTitle);
                            }
                            ?>
                            </div>
                        </div>
                        <hr />
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('gender'); ?></div>
                            <div class="secretary-field-control"><?php echo Secretary\Utilities::getGender($this->item->gender); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('firstname'); ?></div>
                            <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->firstname); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('lastname'); ?></div>
                            <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->lastname); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('street'); ?></div>
                            <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->street); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('zip'); ?></div>
                            <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->zip); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('location'); ?></div>
                            <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->location); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('email'); ?></div>
                            <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->email); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('phone'); ?></div>
                            <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->phone); ?></div>
                        </div>
                        
                    </div>
                    
                    <div class="secretary-col-6">
                    
                        <?php if (!empty($this->item->id) && !empty($this->documents))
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
                        <hr />
                        <?php } ?>
                        <?php
						if ($this->item->upload > 0 && $logoImage = Secretary\Database::getQuery('uploads', $this->item->upload,'id','id,business,title,folder,extension,itemID'))
						{
							\Secretary\Helpers\Uploads::getUploadFile($logoImage, 'subject-logo', 180);
							echo '<hr />';
						}
						?>
                        <div class="secretary-field">
                            <h3 class="title title-edit"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CONNECTIONS'); ?></h3>
                            <ul>
                                <?php
                                if (!empty($this->myConnections))
                                {
									foreach ($this->myConnections as $idx => $connection)
									{
									    $connectedPersonId = ($this->item->id != $connection->one) ? $connection->one : $connection->two;
									    $contact = Secretary\Database::getQuery('subjects',$connectedPersonId);
									    
                                        if (isset($contact->id))
                                        {
                                            ?>
                                    	<li>
                                    	<a href="index.php?option=com_secretary&view=subject&id=<?php echo $connectedPersonId; ?>"><?php echo \Secretary\Utilities\Text::html($contact->firstname . ' ' . $contact->lastname); ?></a><br>
                                    	<p class="secretary-desc"><?php echo \Secretary\Utilities\Text::html($connection->note); ?></p>
                                    	</li>
                                    <?php }
									}
                                } ?>
                            </ul>
                        </div>
                        <hr />
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('state'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->item->state; ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('created'); ?></div>
                            <div class="secretary-field-control"><?php echo \Joomla\CMS\HTML\HTMLHelper::_('date', ($this->item->created ?? '') ?: 'now', \Joomla\CMS\Language\Text::_('DATE_FORMAT_LC2')); ?></div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('created_by'); ?></div>
                            <div class="secretary-field-control"><?php echo \Joomla\CMS\Factory::getUser($this->item->created_by)->username; ?></div>
                        </div>
                    </div>
                
                </div>
                
                <hr />
                
                <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?></h3>
                
                <div class="fields-items">
                <?php if (!empty($this->item->fields) && ($fields = json_decode($this->item->fields, true)))
                {
                    ?>
                    <?php foreach (array_filter($fields, function ($field) { return isset($field[1], $field[2]); }) as $field)
                    {
                        ?>

                        <div class="secretary-field">
                            <div class="secretary-field-label"><label><?php echo \Secretary\Utilities\Text::html($field[1]); ?></label></div>
                            <div class="secretary-field-control"><?php echo (($field[3] ?? '') === 'html') ? \Secretary\Utilities\Text::formatted($field[2], false) : \Secretary\Utilities\Text::html($field[2]); ?></div>
                        </div>

                    <?php } ?>
                <?php } ?>
                </div>
                
            
                <hr />
                
            </div>
        
            <div class="secretary-tab-panel" id="documents">
            <?php
            if (!empty($this->item->documents))
            {
                include_once SECRETARY_ADMIN_PATH .'/views/subject/tmpl/edit_documents.php';
            }
            else
            {
					echo '<div class="secretary-message secretary-message-warning">'.\Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE').'</div>';	
            }
			?>
            </div>

            <div class="secretary-tab-panel" id="projects">
            	<?php 
            	if (!empty($this->item->projects))
            	{
            	    include_once SECRETARY_ADMIN_PATH.'/views/subject/tmpl/edit_times.php';
            	}
                else
                {
            	    echo '<div class="secretary-message secretary-message-warning">'.\Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE').'</div>';
                }
            	?>
            </div>

        </div>
    </div>
    
</div>
</div>
