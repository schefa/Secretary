<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$user = Secretary\Joomla::getUser();
 
$this->datafields   = \Secretary\Helpers\Items::makeFieldsReadyForList($this->item->fields);
?>

<div class="secretary-main-container">
<?php echo Secretary\HTML::_('datafields.item'); ?>

<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=location&layout=edit&id=' . (int) $this->item->id); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="adminForm" class="form-validate">

    <div class="secretary-main-area">
    
        <div class="secretary-toolbar secretary-edit-header">
            <div class="secretary-title">
                <div class="select-arrow"><?php echo $this->form->getInput('catid');?></div>
                <i class="fa fa-angle-right"></i>
                <span><?php echo $this->title; ?></span>
            </div>
            <div class="secretary-edit-actions"><?php $this->addToolbar(); ?></div>
        </div>
        
        <ul class="secretary-tabs secretary-margin-bottom" role="tablist">
            <li>
                <a href="#home" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a>
            </li>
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
            
                <div class="secretary-columns secretary-margin-bottom">
                
                    <div class="secretary-col-5">
                        
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('title'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->form->getInput('title'); ?></div>
                        </div>
                        
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('currency'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->form->getInput('currency'); ?></div>
                        </div>
                        
                        <?php if (!isset( $this->extension ))
                        {
                            ?>
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('extension'); ?></div>
                                <div class="secretary-field-control">
                                    <div class="select-arrow select-large select-arrow-white">
                                        <select name="jform[extension]" id="jform_extension">
                                            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', \Secretary\Helpers\Locations::$options, 'id', 'title', $this->item->extension, true);?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        <?php }
                        else
                        {
                            ?>
                            <input type="hidden" name="jform[extension]" value="<?php echo $this->extension; ?>" />
                        <?php } ?>
                        
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('state'); ?></div>
                            <div class="secretary-field-control">
                            	<div class="select-arrow select-large select-arrow-white"><?php echo $this->form->getInput('state'); ?></div>
                            </div>
                        </div>
                        
                    </div>
                    
                    <div class="secretary-col-6 secretary-push-end">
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
                    </div>
                </div>
    
        
                <div class="secretary-field">
                    <div class="secretary-field-label"><?php echo $this->form->getLabel('upload'); ?></div>
                    <div class="secretary-field-control"><?php echo $this->form->getInput('upload'); ?></div>
                </div>
                
                <div class="secretary-field secretary-margin-bottom">
                    <div class="secretary-field-label"><?php echo $this->form->getLabel('description'); ?></div>
                    <div class="secretary-field-control"><?php echo $this->form->getInput('description'); ?></div>
                </div>
                    
                <?php 
				if (!empty($this->item->contacts))
				{
					echo "<ul>";
					
                    foreach ($this->item->contacts as $contact)
                    {
						echo "<li>". $contact->firstname .' '. $contact->lastname ."</li>";
                    }
					echo "</ul>";
				}
				?>
			</div>
		 
            <div class="secretary-tab-panel" id="fields">
                <div>
                    <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?></h3>
                    
                    <div class="fields-items"></div>
                    <div class="field-add-container">
            			<?php echo Secretary\HTML::_('datafields.listOptions', 'locations' ); ?>
                        <div id="field-add" counter="<?php echo 0 + ($this->datafields['count'] ?? 0); ?>"><span class="fa fa-plus"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NEW'); ?></div>
                    </div>

                </div>
            </div>
            
            <?php if ($user->authorise('core.admin', 'com_secretary'))
            {
                ?>
            <div class="secretary-tab-panel" id="permission">
                <div class="secretary-field">
                    <?php echo $this->form->getLabel('access'); ?>
                    <div class="secretary-field-control"><?php echo $this->form->getInput('access'); ?></div>
                </div>
                <?php echo $this->form->getInput('rules'); ?>
            </div>
            <?php } ?>
            
        </div>
         
	</div>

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