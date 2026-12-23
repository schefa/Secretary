<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

// Get Business Data
$user			= Secretary\Joomla::getUser();
$currency		= $this->business['currencySymbol'];
$listOrder		= $this->state->get('list.ordering');
$listDirn		= $this->state->get('list.direction');
$filterZeitraum = $this->state->get('filter.zeitraum');
$filterZeitraum = (empty($filterZeitraum)) ? 1 : $filterZeitraum;

if ($this->canDo->get('core.show'))
{
    ?>
<div class="secretary-main-container dashboard">
		
<form action="<?php echo Secretary\Route::create('reports'); ?>" method="post" name="adminForm" id="adminForm">

	<?php echo \Secretary\Helpers\Access::getAccessMissingMsg($this->view); ?>

	<div class="secretary-main-area">

    	<div class="secretary-bar">
        <h2 class="documents-title">
        <span class="documents-title-first"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPORTS', true); ?></span>
        </h2>
        
        <fieldset id="filter-bar" class="secretary-bar secretary-push-end">
            <div class="secretary-input-prepend">
                <div class="secretary-add-on"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PERIOD'); ?></div>
                <div class="select-arrow select-arrow-white">
                <select id="filter_zeitraum" class="secretary-input" onchange="this.form.submit()" name="filter_zeitraum"><?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $this->zeitraumoptions, 'value', 'text', $filterZeitraum, true);?></select> 
                </div>
            </div>
            <div class="secretary-input-prepend">
                <div class="secretary-add-on"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FILTER_DATE_START'); ?></div>
                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('calendar', $this->state->get('reports_start_date'), 'reports_start_date', 'reports_start_date', "%Y-%m-%d", array('class'=>'input-date')); ?>
            </div>
            <div class="secretary-input-prepend">
                <div class="secretary-add-on"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FILTER_DATE_END'); ?></div>
            	<?php echo \Joomla\CMS\HTML\HTMLHelper::_('calendar', $this->state->get('reports_end_date'), 'reports_end_date', 'reports_end_date', "%Y-%m-%d", array('class'=>'input-date')); ?>
            </div>
            <button class="secretary-btn secretary-btn-primary" type="submit"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FILTER_DATE_GO'); ?></button>
        </fieldset>
        </div>

        <div style="height: 20px;"></div>

        <ul class="secretary-tabs" role="tablist">
            <li><a href="#documents" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENTS', true); ?></a></li>
            <li><a href="#contacts" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECTS', true); ?></a></li>
            <li><a href="#products" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCTS', true); ?></a></li>
            <li class="secretary-push-end"><a rel="nofollow" onclick="window.open(this.href,'win2','status=no,toolbar=no,scrollbars=yes,titlebar=no,menubar=no,resizable=yes,width=900,height=480,directories=no,location=no'); return false;" title="Print" href="index.php?option=com_secretary&view=reports&layout=modal&tmpl=component&print=1&page=" class="secretary-tab"><span class="fa fa-print"></span><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRINT'); ?></a></li>
        </ul>
        
        <div class="secretary-tab-panels">
        
            <div class="secretary-tab-panel active" id="documents">
                <?php echo $this->loadTemplate('documents'); ?>
    		</div>
    
            <div class="secretary-tab-panel" id="contacts">
                <?php echo $this->loadTemplate('contacts'); ?>
            </div>
            
            <div class="secretary-tab-panel" id="products">
                <?php echo $this->loadTemplate('products'); ?>
            </div>
            
        </div>
		
	</div>

    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />
    <input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" />
    <input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>" />
    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
    
</form>
 

</div>

<?php }
else
{
    ?>
    <div class="secretary-message secretary-message-danger"><?php echo \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'); ?></div>
<?php } ?> 
 