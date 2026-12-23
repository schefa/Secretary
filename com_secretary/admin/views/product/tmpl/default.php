<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$user = \Secretary\Joomla::getUser();
$business	= \Secretary\Application::company('currency,taxvalue');
$currency	= $business['currency'];

$categoryTitle = Secretary\Database::getQuery('folders',$this->item->catid,'id','title','loadResult');
$businessTitle = Secretary\Database::getQuery('businesses',$this->item->business,'id','title','loadResult');
$locationTitle = Secretary\Database::getQuery('locations',$this->item->location,'id','title','loadResult');
?>

<div class="secretary-main-container">
<div class="secretary-main-area entry-default">

    <div class="secretary-toolbar">
        <div class="secretary-title">
            <span><a href="<?php echo Secretary\Route::create('products'); ?>"> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCTS'); ?></a>&nbsp;<i class="fa fa-angle-right"></i>&nbsp;</span>
            <span><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT'); ?></span>
        </div>
        
		<?php if ($this->checkedOut == false && (\Secretary\Helpers\Access::edit('product',$this->item->id,$this->item->created_by)))
		{
            ?>
        <a class="secretary-btn secretary-btn-primary" href="index.php?option=com_secretary&task=product.edit&id=<?php echo $this->item->id;?>&catid=<?php echo $this->item->catid;?>"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOOLBAR_EDIT'); ?></a>
		<?php } ?>
        
        <div class="secretary-btn-group secretary-push-end">
            <div class="secretary-btn"><?php echo $businessTitle; ?></div>
            <div class="secretary-btn" style="width:50px;"><?php echo $this->item->year; ?></div>
        </div>
    </div>
    
    <hr />
    
    <ul class="secretary-tabs" role="tablist">
        <li><a href="#home" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a></li>
        <li><a href="#history" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENTS', true); ?></a></li>
        <li><a href="#fields" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS', true); ?></a></li>
    </ul>
     
    <div class="secretary-tab-panels">
    
        <div class="secretary-tab-panel active" id="home">
    
            <div class="secretary-columns">
                <div class="secretary-col-9">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('title'); ?></div>
                        <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->title); ?></div>
                    </div>
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('description'); ?></div>
                        <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::formatted($this->item->description); ?></div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('upload'); ?></div>
                        <div class="secretary-field-control">
                        <?php
                        if (!empty($this->item->upload))
                        {
                            $logoImage = Secretary\Database::getQuery('uploads', $this->item->upload, 'id');
                            echo '<div class="upload-file">'. \Secretary\Helpers\Uploads::getUploadFile($logoImage, '', 200, TRUE) .'</div>';
                        } 
                        ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="secretary-columns">
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('taxRate'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->taxRate; ?></div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('catid'); ?></div>
                        <div class="secretary-field-control">
                        <?php if (!empty($categoryTitle))
                        {
                            echo $categoryTitle; }
                        else
                        {
                            echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE'); } ?>
                        </div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('entity'); ?></div>
                        <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->entity); ?></div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('location'); ?></div>
                        <div class="secretary-field-control">
                        <?php if (!empty($locationTitle))
                        {
                            echo $locationTitle; }
                        else
                        {
                            echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE'); } ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <hr />
            
            <div>
            
            <div class="secretary-columns">
                <div class="secretary-col-6">
                    <h3 class="title title-edit"><?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_EINGANG"); ?></h3>
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('priceCost'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->priceCost; ?></div>
                    </div>
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('totalBought'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->totalBought; ?></div>
                    </div>
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('quantityBought'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->quantityBought; ?></div>
                    </div>
                </div>
                
                <div class="secretary-col-6">
                    <h3 class="title title-edit"><?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_AUSGANG"); ?></h3>
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('priceSale'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->priceSale; ?></div>
                    </div>
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('total'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->total; ?></div>
                    </div>
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('quantity'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->quantity; ?></div>
                    </div>
                </div>
            </div>
                
            </div>
            <hr />
            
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
                <h3 class="title"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?></h3>
        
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
        
    </div>
    
</div>
</div>
 
<?php echo $this->form->getInput('id'); ?>
