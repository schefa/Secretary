<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$user               = \Secretary\Joomla::getUser();
$this->datafields   = \Secretary\Helpers\Items::makeFieldsReadyForList($this->item->fields);
$fields             = (isset($this->datafields['fields'])) ? $this->datafields['fields'] : '';
?>

<div class="secretary-main-container">
    
<?php echo Secretary\HTML::_('datafields.item'); ?>

<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=product&layout=edit&id=' . (int) $this->item->id); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="adminForm" class="form-validate">

	<div class="secretary-main-area">

        <div class="secretary-toolbar secretary-edit-header">
            <div class="secretary-title">
                <div class="select-arrow"><?php echo $this->form->getInput('catid');?></div>
                <i class="fa fa-angle-right"></i>
                <?php echo Secretary\HTML::_('layout.categoryTitle', 'products', $this->form->getValue('catid'), 'COM_SECRETARY_PRODUCT'); ?>
            </div>
            <div class="secretary-edit-actions"><?php $this->addToolbar(); ?></div>
        </div>
        
        <ul class="secretary-tabs" role="tablist">
            <li><a href="#home" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a></li>
            <li><a href="#history" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENTS', true); ?></a></li>
            <li><a href="#fields" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS', true); ?></a></li>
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
                <a class="secretary-btn secretary-btn-link secretary-btn-pdf" data-joomla-dialog='{"popupType": "iframe", "src": "<?php echo Secretary\Route::create('product', array('format'=>'pdf', 'id'=> $this->item->id )); ?>"}'><img src="<?php echo SECRETARY_MEDIA_PATH; ?>/images/pdf-20.png" />&nbsp;<?php echo 'PDF'; ?></a>
            </li>
            <?php }  ?>
        </ul>
         
        <div class="secretary-tab-panels">
        
            <div class="secretary-tab-panel active" id="home">
            
                <div class="secretary-columns">
                    <div class="secretary-col-8">
                        <div class="secretary-columns">
                            <div class="secretary-col-9">
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('title'); ?></div>
                                <div class="secretary-field-control"><?php echo $this->form->getInput('title'); ?></div>
                            </div>
                            </div>
                            <div class="secretary-col-3">
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('nr'); ?></div>
                                <div class="secretary-field-control"><?php echo $this->form->getInput('nr'); ?></div>
                            </div>
                            </div>
                        </div>
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('description'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->form->getInput('description'); ?></div>
                        </div>
                        <hr />
                        <div class="secretary-columns">
                            <div class="secretary-col-2">
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('taxRate'); ?></div>
                                <div class="secretary-field-control"><?php echo $this->form->getInput('taxRate'); ?></div>
                            </div>
                            </div>
                            <div class="secretary-col-2">
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('entity'); ?></div>
                                <div class="secretary-field-control"><?php echo $this->form->getInput('entity'); ?></div>
                            </div>
                            </div>
                            <div class="secretary-col-3">
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('template'); ?></div>
                                <div class="secretary-field-control select-large select-arrow select-arrow-white">
                                <?php echo $this->itemtemplates; ?>
                                </div>
                            </div>
                            </div>
                            <div class="secretary-col-3">
                            <div class="secretary-field">
                                <div class="secretary-field-label"><label>&nbsp;</label></div>
                                <div class="secretary-field-control select-large select-arrow select-arrow-white">
                                <?php echo $this->form->getInput('business'); ?>
                                </div>
                            </div>
                            </div>
                            <div class="secretary-col-1">
                            <div class="secretary-field">
                                <div class="secretary-field-label"><label>&nbsp;</label></div>
                                <div class="secretary-field-control" style="width:50px;"><?php echo $this->form->getInput('year'); ?></div>
                            </div>
                            </div>
                        </div>
                        
                        <div class="secretary-columns">
                            <div class="secretary-col-5"><div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('location'); ?></div>
                                <div class="secretary-field-control select-arrow select-arrow-white">
                                    <?php echo $this->form->getInput('location'); ?>
                                </div>
                            </div></div>
                            <div class="secretary-col-3">
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('quantityMin'); ?></div>
                                <div class="secretary-field-control"><?php echo $this->form->getInput('quantityMin'); ?></div>
                            </div></div>
                            <div class="secretary-col-3">
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('quantityMax'); ?></div>
                                <div class="secretary-field-control"><?php echo $this->form->getInput('quantityMax'); ?></div>
                            </div></div>
                        </div>
                    </div>
                    <div class="secretary-col-4">
						<div class="secretary-field"> 
                            <div class="secretary-field">
                            	<div class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ATTACHMENT'); ?></div>
                            	<div class="secretary-field-control"><?php echo $this->form->getInput('upload'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <hr />
                
               	<div>
                    
                	<div class="secretary-columns">
                        <div class="secretary-col-6">
                            <h3 class="title title-edit">
							<?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_EINGANG"); ?> 
                            <a class="secretary-btn secretary-btn-small" href="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=document&layout=edit&pusage=2&pid='.$this->item->id . '&subject='.json_encode($this->suppliers_ids));?>"><?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_BUY"); ?></a>
                            </h3>
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('priceCost'); ?></div>
                                <div class="secretary-field-control"><?php echo $this->form->getInput('priceCost'); ?></div>
                            </div>
                            <div class="secretary-field">
                                <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_QUANTITYBOUGHT'); ?></label></div>
                                <div class="secretary-field-control">
                                <input value="<?php echo Secretary\Utilities\Number::getNumberFormat($this->item->quantityBought); ?>" class="secretary-input" readonly="true" type="text">
                                <?php echo $this->form->getInput('quantityBought'); ?>
                                </div>
                            </div>
                            <div class="secretary-field">
                                <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_TOTALBOUGHT'); ?></label></div>
                                <div class="secretary-field-control">
                                <input value="<?php echo Secretary\Utilities\Number::getNumberFormat($this->item->totalBought); ?>" class="secretary-input" readonly="true" type="text">
                                <?php echo $this->form->getInput('totalBought'); ?>
                                </div>
                            </div>
                            <div class="secretary-field">
                                <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUPPLIERS'); ?>&nbsp;<a href="index.php?option=com_secretary&view=subjects" target="_blank"><i class="fa fa-external-link"></i></a></label></div>
                                <div class="secretary-field-control">
                            <div class="posts multiple-input-selection" data-source="subjects" data-counter="<?php echo $this->contactsCounts; ?>">
                                <div>
                                <input class="search-features" type="text" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SEARCH'); ?>" >
                                </div>
                            </div>
                                
                                </div>
                            </div>
                        </div>
                        
                        <div class="secretary-col-6">
                            <h3 class="title title-edit"><?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_AUSGANG"); ?>
                            <a class="secretary-btn secretary-btn-small" href="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=document&layout=edit&pusage=1&pid='.$this->item->id);?>"><?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_SELL"); ?></a>
                            </h3>
                            <div class="secretary-field">
                                <div class="secretary-field-label"><?php echo $this->form->getLabel('priceSale'); ?></div>
                                <div class="secretary-field-control"><?php echo $this->form->getInput('priceSale'); ?></div>
                            </div>
                            <div class="secretary-field">
                                <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_QUANTITY'); ?></label></div>
                                <div class="secretary-field-control">
                                <input value="<?php echo Secretary\Utilities\Number::getNumberFormat($this->item->quantity); ?>" class="secretary-input" readonly="true" type="text">
                                <?php echo $this->form->getInput('quantity'); ?>
                                </div>
                            </div>
                            <div class="secretary-field">
                                <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_TOTAL'); ?></label></div>
                                <div class="secretary-field-control">
                                <input value="<?php echo Secretary\Utilities\Number::getNumberFormat($this->item->total); ?>" class="secretary-input" readonly="true" type="text">
                                <?php echo $this->form->getInput('total'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
				
                </div>
                
            </div>
                
            <div class="secretary-tab-panel" id="history">
            <?php
            if (!empty($this->item->history))
            {
                include_once SECRETARY_ADMIN_PATH .'/views/product/tmpl/default_documents.php';
            }
            else
            {
    				echo '<div class="secretary-message secretary-message-warning">'.\Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE').'</div>';	
            }
    		?>
            </div>
        
            <div class="secretary-tab-panel" id="fields">
                <div>
                    <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?></h3>
                    
                    <div class="fields-items"></div>
                    <div class="field-add-container">
            			<?php echo Secretary\HTML::_('datafields.listOptions', 'products' ); ?>
                        <div id="field-add" counter="<?php echo 0 + ($this->datafields['count'] ?? 0); ?>"><span class="fa fa-plus"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NEW'); ?></div>
                    </div>

                </div>
            </div>
        
        	<?php if ($user->authorise('core.admin', 'com_secretary'))
            {
                ?>
            <div class="secretary-tab-panel" id="permission">
            	<?php echo $this->form->getInput('rules'); ?>
            </div>
        	<?php } ?>
            
		</div>
        
	</div>

    <?php echo $this->form->getInput('id'); ?>
    <input type="hidden" name="catid" value="<?php echo $this->item->catid ?>" id="catid" />
    <input type="hidden" name="task" value="" />
    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
</form>

<?php
$fields	= (isset($this->datafields['fields'])) ? $this->datafields['fields'] : '';
$javaScript = 'Secretary.printFields( ['. $fields .'] );';
$this->document->addScriptDeclaration($javaScript);
?>

</div>