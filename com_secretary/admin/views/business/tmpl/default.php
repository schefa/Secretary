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
            <span><a href="<?php echo Secretary\Route::create('businesses'); ?>"> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESSES'); ?></a>&nbsp;<i class="fa fa-angle-right"></i>&nbsp;</span>
            <span><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS'); ?></span>
        </div>
		<?php 
        if ($this->checkedOut == false && (\Secretary\Helpers\Access::edit('business',$this->item->id,$this->item->created_by)))
        {
            ?>
        <a class="secretary-btn secretary-btn-primary" href="index.php?option=com_secretary&task=business.edit&id=<?php echo $this->item->id;?>"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOOLBAR_EDIT'); ?></a>
        <?php } ?>
    </div>
            
    <ul class="secretary-tabs" role="tablist">
        <li><a href="#home" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a></li>
    </ul>
    
    <div class="secretary-tab-panels">
        <div class="secretary-tab-panel active" id="home">
        
            <div class="secretary-field">
                <div class="secretary-field-label"><?php echo $this->form->getLabel('title'); ?></div>
                <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->title); ?></div>
            </div>
            
            <hr />
            
            <div class="secretary-columns">
            
                <div class="secretary-col-6">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('address'); ?></div>
                        <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::formatted($this->item->address); ?></div>
                    </div>
                </div>
                
                <div class="secretary-col-6">
                
                    <div class="secretary-field">
                    <?php echo $this->form->getLabel('upload'); ?>
                    <?php 
                    if (!empty($this->item->upload))
                    {
                        $logoImage = Secretary\Database::getQuery('uploads', $this->item->upload,'id','business,title,folder');?>
                        <div class="upload-file">
                                            <?php \Secretary\Helpers\Uploads::getUploadFile( $logoImage, NULL, 200); ?>
                        </div>
                                        <?php } ?>
                    </div>
                    
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('slogan'); ?></div>
                        <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::formatted($this->item->slogan); ?></div>
                    </div>
                    
                </div>
                
            </div>
            
            <hr />
            
        <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS_PREFERENCE'); ?></h3>
        <p><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS_PREFERENCE_DESC'); ?></p>
            <div class="secretary-columns">
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CURRENCY'); ?></label></div>
                        <div class="secretary-field-control"><?php echo $this->item->currency; ?></div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS_TAXVALUE'); ?></label></div>
                        <div class="secretary-field-control"><?php echo $this->item->taxvalue; ?></div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TAX'); ?></label></div>
                        <div class="secretary-field-control"><?php echo $this->item->taxPrepo; ?></div>
                    </div>
                </div>
                <div class="secretary-col-3">
                    <div class="secretary-field">
                        <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS_DEFAULTNOTE'); ?></label></div>
                        <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::formatted($this->item->defaultNote); ?></div>
                    </div>
                </div>
            </div>
            <hr />
        
            <div class="secretary-columns">
            
                <div class="secretary-col-12">
                    <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS_DOCUMENTS'); ?></h3>
                    <p class="secretary-desc"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS_DOCUMENTS_DESC'); ?></p>
                </div>
                
                <div class="secretary-col-3">
                    <div class="secretary-field-control">
                    <?php echo \Secretary\HTML::_('business.selectedCategories',$this->item->selectedFolders['documents']);?>
                    </div>
                </div>
                
                <div class="secretary-col-3">
                    <div class="secretary-field-control">
                    <?php echo \Secretary\HTML::_('business.selectedCategories',$this->item->selectedFolders['subjects']);?>
                    </div>
				</div>
                
                <div class="secretary-col-3">
                    <div class="secretary-field-control">
                    <?php echo \Secretary\HTML::_('business.selectedCategories',$this->item->selectedFolders['products']);?>
                    </div>
				</div>

            </div>
            
            <hr />
            
            <div class="secretary-columns">
            
                <div class="secretary-col-4">
                    <h4><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPORTS'); ?></h4>
                    
                    <div class="secretary-field">
                        <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPORTS_WINNING'); ?></label></div>
                    	<p class="secretary-desc"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPORTS_WINNING_DESC'); ?></p>
                        <div class="secretary-field-control">
                    	<?php echo \Secretary\HTML::_('business.selectedCategories',$this->item->guv1);?> 
                        </div>
                    </div>
                    
                    
                    <div class="secretary-field">
                        <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPORTS_LOSING'); ?></label></div>
                    	<p class="secretary-desc"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPORTS_LOSING_DESC'); ?></p>
                        <div class="secretary-field-control">
                    	<?php echo \Secretary\HTML::_('business.selectedCategories',$this->item->guv2);?>
                    	</div>
                    </div>
                    
                </div>
                
                <div class="secretary-col-8">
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
               
            </div>
            
        </div>
    </div>

    <div class="secretary-columns">
        <div class="secretary-col-4">
            <div class="secretary-field">
                <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CREATED'); ?></label></div>
                <div class="secretary-field-control"><?php echo date('H:i:s d.m.Y', $this->item->createdEntry);?></div>
            </div>
        </div>
        <div class="secretary-col-4">
            <div class="secretary-field">
                <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('ID'); ?></label></div>
                <div class="secretary-field-control"><?php echo $this->item->id;?></div>
            </div>
        </div>
        <div class="secretary-col-4">
            <div class="secretary-field">
                <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('JDEFAULT'); ?></label></div>
                <div class="secretary-field-control"><?php echo $this->item->home;?></div>
            </div>
        </div>
    </div> 
    
</div>
</div>

