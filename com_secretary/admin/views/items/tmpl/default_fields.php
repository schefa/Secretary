<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

\Joomla\CMS\Form\FormHelper::addFieldPath(SECRETARY_ADMIN_PATH.'/models/fields');
$sections = \Joomla\CMS\Form\FormHelper::loadFieldType('SecretarySections', false);

$user		= Secretary\Joomla::getUser();
$canCheckin	= $user->authorise('core.manage',		'com_secretary');

?>

<div class="secretary-responsive">
<table class="secretary-table secretary-table-hover" id="entriesList">
    <thead>
        <tr>
        
            <th width="1%" class="secretary-hide-phone">
            <?php echo Secretary\HTML::_('status.checkall'); ?><span class="lbl"></span>
            </th>
            
            <th>
            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_TITLE', 'a.title', $this->state->get('list.direction'), $this->state->get('list.ordering')); ?>
            </th>
            <th>
            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_FIELD_TYPE', 'a.type', $this->state->get('list.direction'), $this->state->get('list.ordering')); ?>
            </th>
            <th>
            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_SECTION', 'a.extension', $this->state->get('list.direction'), $this->state->get('list.ordering')); ?>
            </th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($this->items as $i => $item)
    {
        ?>
        <tr class="row<?php echo $i % 2; ?>">
            
            <td class="secretary-text-center secretary-hide-phone">
                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.id', $i, $item->id); ?>
                <span class="lbl"></span>
            </td>
            
            <td>
                <?php if ($canCheckin)
                {
                    ?>
                    <a title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CLICK_TO_EDIT'); ?>"  href="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&task=item.edit&id='.(int) $item->id .'&extension='.$this->extension ); ?>">
                    <?php echo \Joomla\CMS\Language\Text::_($item->title); ?></a>
                <?php }
                else
                {
                    ?>
                    <?php echo \Joomla\CMS\Language\Text::_($item->title); ?>
                <?php } ?>
            </td>
            
            <td><?php echo $item->type; ?></td>
            <td><?php echo $this->escape($sections->getModuleName($item->extension)); ?></td>
            
        </tr>
        <?php } ?>
    </tbody>
</table>
</div>
<div class="secretary-list-footer">
    <?php echo Secretary\HTML::_('pagination.footer', $this->pagination); ?>
    <div class="secretary-list-footer-controls">
        <label for="limit"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_LIMIT'); ?></label>
        <?php echo $this->pagination->getLimitBox(); ?>
        <select name="sortTable" id="sortTable" class="" onchange="Joomla.orderTable()"><option value=""><?php echo \Joomla\CMS\Language\Text::_('JGLOBAL_SORT_BY');?></option><?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $this->getSortFieldsUploads(), 'value', 'text', $this->state->get('list.ordering'));?></select>
    </div>
</div>
