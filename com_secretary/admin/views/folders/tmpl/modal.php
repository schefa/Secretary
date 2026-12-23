<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$app = Secretary\Joomla::getApplication();

if ($app->isClient('site'))
{
	\Joomla\CMS\Session\Session::checkToken('get') or die(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));
}

$extension	= $this->escape($this->state->get('filter.extension'));
$function  	= $app->input->getCmd('function', 'jSelectCategory');
$listOrder	= $this->escape($this->state->get('list.ordering'));
$listDirn	= $this->escape($this->state->get('list.direction'));
?>

<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=folders&layout=modal&tmpl=component&function='.$function.'&'.\Joomla\CMS\Session\Session::getFormToken().'=1');?>" method="post" name="adminForm" id="adminForm">
	<fieldset>
		<div class="secretary-bar secretary-filters">
			<div class="secretary-btn-group">
				<label for="filter_search">
					<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER_LABEL'); ?>
				</label>
			</div>
			<div class="secretary-btn-group">
				<input type="text" name="filter_search" id="filter_search" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SEARCH'); ?>" value="<?php echo $this->escape($this->state->get('filter.search')); ?>" size="30" title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SEARCH'); ?>" />
			</div>
			<div class="secretary-btn-group">
				<button type="submit" class="secretary-btn" title="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER_SUBMIT'); ?>">
					<span class="fa fa-search"></span><?php echo '&#160;' . \Joomla\CMS\Language\Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
				<button type="button" class="secretary-btn" title="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER_CLEAR'); ?>" onclick="document.getElementById('filter_search').value='';this.form.submit();">
					<span class="fa fa-remove"></span><?php echo '&#160;' . \Joomla\CMS\Language\Text::_('JSEARCH_FILTER_CLEAR'); ?></button>
			</div>
		</div>
		<hr />
		<div class="secretary-bar">
			<select name="filter_access" onchange="this.form.submit()">
				<option value=""><?php echo \Joomla\CMS\Language\Text::_('JOPTION_SELECT_ACCESS');?></option>
				<?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', \Joomla\CMS\HTML\HTMLHelper::_('access.assetgroups'), 'value', 'text', $this->state->get('filter.access'));?>
			</select>

			<select name="filter_published" onchange="this.form.submit()">
				<option value=""><?php echo \Joomla\CMS\Language\Text::_('JOPTION_SELECT_PUBLISHED');?></option>
				<?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', \Joomla\CMS\HTML\HTMLHelper::_('jgrid.publishedOptions'), 'value', 'text', $this->state->get('filter.published'), true);?>
			</select>

			<?php if ($this->state->get('filter.forcedLanguage'))
            {
                ?>
			<input type="hidden" name="forcedLanguage" value="<?php echo $this->escape($this->state->get('filter.forcedLanguage')); ?>" />
			<input type="hidden" name="filter_language" value="<?php echo $this->escape($this->state->get('filter.language')); ?>" />
			<?php }
            else
            {
                ?>
			<select name="filter_language" onchange="this.form.submit()">
				<option value=""><?php echo \Joomla\CMS\Language\Text::_('JOPTION_SELECT_LANGUAGE');?></option>
				<?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', \Joomla\CMS\HTML\HTMLHelper::_('contentlanguage.existing', true, true), 'value', 'text', $this->state->get('filter.language'));?>
			</select>
            <?php } ?>
		</div>
	</fieldset>

	<table class="secretary-table secretary-table-striped" id="categoryList">
		<thead>
			<tr>
			<th>
				<?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?>
			</th>
			<th width="10%" class="secretary-nowrap secretary-hide-phone">
				<?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'JGRID_HEADING_ACCESS', 'a.access', $listDirn, $listOrder); ?>
			</th>
			<th width="5%" class="secretary-nowrap secretary-hide-phone">
				<?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort', 'JGRID_HEADING_LANGUAGE', 'language', $this->state->get('list.direction'), $this->state->get('list.ordering')); ?>
			</th>
				<th width="1%" class="secretary-nowrap secretary-hide-phone">
					<?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?>
				</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($this->items as $i => $item)
            {
                ?>
				<?php if ($item->language && \Joomla\CMS\Language\Multilanguage::isEnabled())
				{
					$tag = strlen($item->language);
					
                    if ($tag == 5)
                    {
						$lang = substr($item->language, 0, 2);
                    }
					elseif ($tag == 6)
					{
						$lang = substr($item->language, 0, 3);
					}
					else
					{
						$lang = "";
					}
				}
				elseif (!\Joomla\CMS\Language\Multilanguage::isEnabled())
				{
					$lang = "";
				}
				?>
				<tr class="row<?php echo $i % 2; ?>">
					<td>
						<?php echo str_repeat('<span>&mdash;</span>', $item->level - 1) ?>
						<a href="javascript:void()" onclick="if (window.parent) window.parent.<?php echo $this->escape($function);?>('<?php echo $item->id; ?>', '<?php echo $this->escape(addslashes($item->title)); ?>', null, '<?php echo $this->escape(\Joomla\Component\Content\Site\Helper\RouteHelper::getCategoryRoute($item->id, $item->language)); ?>', '<?php echo $this->escape($lang); ?>', null);">
							<?php echo $this->escape($item->title); ?>
						</a>
					</td>
					<td class="secretary-text-small secretary-hide-phone">
						<?php echo $this->escape($item->access_level); ?>
					</td>
					<td class="secretary-text-center secretary-nowrap">
						<?php if ($item->language == '*')
                        {
                            ?>
							<?php echo \Joomla\CMS\Language\Text::alt('JALL', 'language'); ?>
						<?php }
                        else
                        {
                            ?>
							<?php echo $item->language_title ? $this->escape($item->language_title) : \Joomla\CMS\Language\Text::_('JUNDEFINED'); ?>
                        <?php }?>
					</td>
					<td class="secretary-text-center secretary-hide-phone">
						<?php echo (int) $item->id; ?></span>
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

	<input type="hidden" name="extension" value="<?php echo $extension; ?>" />
	<input type="hidden" name="task" value="" />
	<input type="hidden" name="boxchecked" value="0" />
	<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" />
	<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>" />
	<?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>

</form>
