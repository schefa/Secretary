<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die; 

$input		= Secretary\Joomla::getApplication()->input;
$email		= $input->getInt('email');

$listOrder	= $this->escape($this->state->get('list.ordering'));
$listDirn	= $this->escape($this->state->get('list.direction'));
?>

<div class="secretary-contacts-modal">

<?php if (!empty($email))
{
    ?>
	<div class="secretary-message secretary-message-info"><?php echo \Joomla\CMS\Language\Text::_('Kontakte mit Email') ?></div>
<?php } ?>

<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=subjects&layout=modal&tmpl=component&excluded=' . $input->get('excluded', '', 'BASE64'));?>" method="post" name="adminForm" id="adminForm">
	<fieldset>
		<div id="filter-bar" class="secretary-bar secretary-filters">
			<div class="secretary-search secretary-btn-group">
				<label for="filter_search" class="secretary-visually-hidden"><?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER'); ?></label>
				<input type="text" name="filter_search" id="filter_search" placeholder="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER'); ?>" value="<?php echo $this->escape($this->state->get('filter.search')); ?>" title="<?php echo $this->escape(\Joomla\CMS\Language\Text::_('COM_USERS_SEARCH_IN_NAME')); ?>"/>
			</div>
			<div class="secretary-btn-group">
				<button type="submit" class="secretary-btn" title="<?php echo $this->escape(\Joomla\CMS\Language\Text::_('JSEARCH_FILTER_SUBMIT')); ?>"><i class="fa fa-search"></i></button>
				<button type="button" class="secretary-btn" title="<?php echo $this->escape(\Joomla\CMS\Language\Text::_('JSEARCH_FILTER_CLEAR')); ?>" onclick="document.getElementById('filter_search').value='';this.form.submit();"><i class="fa fa-remove"></i></button>
				<button type="button" class="secretary-btn" onclick="if (window.parent) window.parent.jSelectUser('', '', '', '', '', '', '', '');"><?php echo \Joomla\CMS\Language\Text::_('JOPTION_NO_USER'); ?></button>
			</div>
		</div>
	</fieldset>

	<table class="secretary-table secretary-table-striped">
		<thead>
			<tr>
				<th>
					<?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort', 'COM_SECRETARY_NAME', 'a.lastname', $listDirn, $listOrder); ?>
				</th>
				<th class="secretary-nowrap" >
					<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_STREET'); ?>
				</th>
				<th class="secretary-nowrap">
					<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_LOCATION'); ?>
				</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($this->items as $i => $item)
        {
				$connections = \Secretary\Helpers\Connections::getConnectionsSubjectData($item->id); ?>
			<tr class="row<?php echo $i % 2; ?>">
				<td>
					<a onclick="<?php echo \Secretary\HTML::_('javascript.pick', 'jSelectUser', array($item->fullname, $item->street, $item->zip, $item->location, $item->phone, $item->email, (int) $item->gender, (int) $item->id, $connections)); ?>">
						<?php echo \Secretary\Utilities\Text::html($item->lastname); ?></a>
                        <?php 
                        if (!empty($item->firstname))
                        {
                            echo ', ' . \Secretary\Utilities\Text::html($item->firstname);
                        } ?>
				</td>
				<td align="center">
					<?php echo \Secretary\Utilities\Text::html($item->street); ?>
				</td>
				<td align="left">
					<?php echo \Secretary\Utilities\Text::html($item->zip . ' ' . $item->location); ?>
				</td>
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
	<div>
		<input type="hidden" name="task" value="" />
		<input type="hidden" name="boxchecked" value="0" />
		<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" />
		<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>" />
		<?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
	</div>
</form>
</div>
