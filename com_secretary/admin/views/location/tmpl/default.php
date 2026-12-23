<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$user = Secretary\Joomla::getUser();

$extension	= 'locations';
$this->areas = array(
		  'businesses' => \Joomla\CMS\Language\Text::_('Standorte (Unternehmen)'),
		  'documents' => \Joomla\CMS\Language\Text::_('Abteilungen (Dokumente)'),
		  'products' => \Joomla\CMS\Language\Text::_('Lager (Produkte)'),
		  'times' => \Joomla\CMS\Language\Text::_('Veranstaltungsorte (Zeiten)')
		);
?>

<div class="secretary-main-container">
<?php echo Secretary\HTML::_('datafields.item'); ?>

<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=location&layout=edit&id=' . (int) $this->item->id); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="location-form" class="form-validate">

    <div class="secretary-main-area entry-default">
    
        <div>
            
            <div class="secretary-toolbar">
                <div class="secretary-title">
                    <span><a href="<?php echo Secretary\Route::create('locations'); ?>"> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_LOCATIONS'); ?></a>&nbsp;<i class="fa fa-angle-right"></i>&nbsp;</span>
                    <span><?php echo $this->title; ?></span>
                </div>
				<?php 
                if ($this->checkedOut == false && (\Secretary\Helpers\Access::edit('location',$this->item->id,$this->item->created_by)))
                {
                    ?>
                <a class="secretary-btn secretary-btn-primary" href="index.php?option=com_secretary&task=location.edit&id=<?php echo $this->item->id;?>"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOOLBAR_EDIT'); ?></a>
                <?php } ?>
            </div>
        
            <ul class="secretary-tabs secretary-margin-bottom" role="tablist">
                <li>
                    <a href="#home" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a>
                </li>
                
                <li><a href="#fields" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS', true); ?></a></li>
                
                <?php if ($user->authorise('core.admin', 'com_secretary'))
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
                                <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->title); ?></div>
                            </div>
                            
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('extension'); ?></div>
                                <div class="secretary-field-control"><?php echo \Secretary\Helpers\Locations::$options[$this->item->extension] ?? ''; ?></div>
                            </div>
                            
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('catid'); ?></div>
                                <div class="secretary-field-control"><?php echo $this->item->catid;?></div>
                            </div>
                            
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('state'); ?></div>
                                <div class="secretary-field-control"><?php echo $this->item->state;?></div>
                            </div>
                            
                        </div>
                        
                        <div class="secretary-col-6 secretary-push-end">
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
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('country'); ?></div>
                                <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->country); ?></div>
                            </div>
                        </div>
                    </div>
        
            
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('upload'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->upload; ?></div>
                    </div>
                    
                    <div class="secretary-field secretary-margin-bottom">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('description'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->description; ?></div>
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
                                    
                        <div class="fields-items">
                            <?php if (!empty($this->item->fields) && ($fields = json_decode($this->item->fields, true)))
                            {
                                ?>
                                <?php foreach ($fields as $field)
                                {
                                    ?>
                                            
                                    <div class="secretary-field">
                                        <div class="secretary-field-label"><label><?php echo $field[1]; ?></label></div>
                                        <div class="secretary-field-control"><?php echo $field[2]; ?></div>
                                    </div>
            
                                <?php } ?>
                            <?php } ?>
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
    </div>
      

<?php echo $this->form->getInput('id'); ?>

<input type="hidden" name="task" value="" />
<?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
</form>
  
</div>