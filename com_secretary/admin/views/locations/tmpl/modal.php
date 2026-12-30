<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die; 

$input     = Secretary\Joomla::getApplication()->input; 
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>

<div class="secretary-contacts-modal">

<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=locations&layout=modal&tmpl=component&extension='.$input->getCmd('extension').'&excluded=' . $input->get('excluded', '', 'BASE64'));?>" method="post" name="adminForm" id="adminForm">
	<fieldset>
		<div id="filter-bar" class="secretary-bar secretary-filters">
			<div class="secretary-search secretary-btn-group">
				<label for="filter_search" class="secretary-visually-hidden"><?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER'); ?></label>
				<input type="text" name="filter_search" id="filter_search" placeholder="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER'); ?>" value="<?php echo $this->escape($this->state->get('filter.search')); ?>" title="<?php echo $this->escape(\Joomla\CMS\Language\Text::_('COM_SECRETARY_SEARCH')); ?>"/>
			</div>
			<div class="secretary-btn-group">
				<button type="submit" class="secretary-btn" title="<?php echo $this->escape(\Joomla\CMS\Language\Text::_('JSEARCH_FILTER_SUBMIT')); ?>"><i class="fa fa-search"></i></button>
				<button type="button" class="secretary-btn" title="<?php echo $this->escape(\Joomla\CMS\Language\Text::_('JSEARCH_FILTER_CLEAR')); ?>" onclick="document.getElementById('filter_search').value='';this.form.submit();"><i class="fa fa-remove"></i></button>
				<button type="button" class="secretary-btn" onclick="if (window.parent) window.parent.jSelectLocation('','','','','','');"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE'); ?></button>
			</div>
		</div>
	</fieldset>

	<table class="secretary-table secretary-table-striped">

        <thead>
            <tr>
                <th width="1%" class="secretary-nowrap secretary-text-center secretary-hide-phone">
                    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?>
                </th>
                <th>
                    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_NAME', 'a.title', $listDirn, $listOrder); ?>
                </th>
                <th>
                    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_SECTION', 'a.extension', $listDirn, $listOrder); ?>
                </th>
                <th>
                	<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CURRENCY'); ?>
                </th>
                <th>
                    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort','COM_SECRETARY_CATEGORY','category', $listDirn, $listOrder); ?>
                </th>
            </tr>
        </thead>
        
		<tbody>
		<?php foreach ($this->items as $i => $item)
        {
            ?>

            <tr class="row<?php echo $i % 2 ; ?>">
            
                <td class="secretary-text-center secretary-hide-phone"><?php echo (int) $item->id; ?></td>
                
                <td>
                    <?php $extension = (!empty($this->extension)) ? "&extension=".$this->extension : ""; ?>
                    
                    <a onclick="<?php echo \Secretary\HTML::_('javascript.pick', 'jSelectLocation', array((int) $item->id, \Secretary\Utilities::cleaner(\Joomla\CMS\Language\Text::_($item->title), true), $item->extension, \Secretary\Utilities::cleaner($item->category, true))); ?>"><?php echo \Joomla\CMS\Language\Text::_($item->title); ?></a>
                
                </td>
                
                <td><?php echo $this->sections->getIcon($item->extension).' '.\Joomla\CMS\Language\Text::_('COM_SECRETARY_'.strtoupper($item->extension)); ?></td>
                <td><?php echo \Secretary\Utilities\Text::html($item->currency, false); ?></td>
                <td><?php echo $item->category; ?></td>
                
            </tr>
            
		<?php } ?>
		</tbody>
	</table>
	<?php if (!empty($this->items))
	{
		?>
	<div class="secretary-list-footer">
		<?php echo Secretary\HTML::_('pagination.footer', $this->pagination); ?>
	</div>
	<?php } ?>

	<input type="hidden" name="task" value="" />
	<input type="hidden" name="boxchecked" value="0" />
	<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" />
	<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>" />
	<?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>

</form>
</div>
