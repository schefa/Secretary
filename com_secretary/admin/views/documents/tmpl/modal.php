<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
  
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>

<div class="secretary-contacts-modal">

<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=documents&layout=modal&tmpl=component&excluded=' . \Secretary\Joomla::getApplication()->input->get('excluded', '', 'BASE64'));?>" method="post" name="adminForm" id="adminForm">
	<fieldset>
		<div id="filter-bar" class="secretary-bar secretary-filters">
			<div class="secretary-search secretary-btn-group">
				<label for="filter_search" class="secretary-visually-hidden"><?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER'); ?></label>
				<input type="text" name="filter_search" id="filter_search" placeholder="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER'); ?>" value="<?php echo $this->escape($this->state->get('filter.search')); ?>" title="<?php echo $this->escape(\Joomla\CMS\Language\Text::_('COM_SECRETARY_SEARCH')); ?>"/>
			</div>
			<div class="secretary-btn-group">
				<button type="submit" class="secretary-btn" title="<?php echo $this->escape(\Joomla\CMS\Language\Text::_('JSEARCH_FILTER_SUBMIT')); ?>"><i class="fa fa-search"></i></button>
				<button type="button" class="secretary-btn" title="<?php echo $this->escape(\Joomla\CMS\Language\Text::_('JSEARCH_FILTER_CLEAR')); ?>" onclick="document.getElementById('filter_search').value='';this.form.submit();"><i class="fa fa-remove"></i></button>
				<button type="button" class="secretary-btn" onclick="if (window.parent) window.parent.jSelectDocument('','','','','','');"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE'); ?></button>
			</div>
		</div>
	</fieldset>

	<table class="secretary-table secretary-table-striped">

        <thead>
            <tr>
                <th class='secretary-text-center'>
                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort','COM_SECRETARY_NR', 'a.nr', $listDirn, $listOrder); ?>
                </th>
                <th>
                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_DATE', 'a.created', $listDirn, $listOrder) ." / ". \Joomla\CMS\HTML\HTMLHelper::_('grid.sort','COM_SECRETARY_FOLDER', 'a.catid', $listDirn, $listOrder) ; ?>
                </th> 
                <th>
                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_SUBJECT', 'subject', $listDirn, $listOrder); ?>
                </th>
                <th class='secretary-text-end'>
                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_TOTAL', 'a.total', $listDirn, $listOrder); ?>
                </th>
            </tr>
        </thead>
        
		<tbody>
		<?php foreach ($this->items as $i => $item)
        {
            ?>

            <tr class="row<?php echo $i % 2 ; ?>"> 
                
                <td class="secretary-text-center">
                    <?php echo (!empty($item->nr)) ? $item->nr :  " - "; ?>
                </td>
                
                <td>
                    <a onclick="<?php echo \Secretary\HTML::_('javascript.pick', 'jSelectDocument', array((int) $item->id, \Secretary\Utilities::cleaner($item->nr, true), $item->created . ' / ' . \Secretary\Utilities::cleaner($item->category_title, true), '', \Secretary\Utilities::cleaner(\Secretary\Utilities\Number::getNumberFormat($item->total, $item->currencySymbol), true))); ?>">
                    <?php echo $item->created. ' / '. $item->category_title; ?>
                    </a>
                </td>
                
                <td><?php echo $item->contact_name; ?></td>
                
                <td class="secretary-text-end">
                    <span class="total-amount"><?php echo Secretary\Utilities\Number::getNumberFormat($item->total,$item->currencySymbol); ?></span>
                </td>
                
            </tr>
            
		<?php }  ?>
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
