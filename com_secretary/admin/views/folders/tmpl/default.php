<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$listOrder	= $this->state->get('list.ordering');
$listDirn	= $this->state->get('list.direction');

$title = (isset($this->extension)) ? \Joomla\CMS\Language\Text::_('COM_SECRETARY_CATEGORIES_'.strtoupper($this->extension)) : \Joomla\CMS\Language\Text::_('COM_SECRETARY_CATEGORIES');
$title_items = (isset($this->extension)) ? \Joomla\CMS\Language\Text::_('COM_SECRETARY_'.strtoupper($this->extension)) : \Joomla\CMS\Language\Text::_('COM_SECRETARY_ITEMS');

$sections = array('documents','subjects','products','times','templates');
?>

<div class="secretary-main-container">
    
    <div class="secretary-main-area">
    <ul class="categories-tabs">
    <?php 
    foreach ($sections as $section)
    {
        $active = ($section == $this->extension) ? 'active' : '';
        echo '<li class="'.$active.'"><a href="'.\Secretary\Route::create('folders',array('extension'=>$section)).'">'. \Joomla\CMS\Language\Text::_('COM_SECRETARY_'.$section ) .'</a></li>';
    } 
    ?>
    </ul>
    </div>

    <form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=folders');?>" method="post" name="adminForm" id="adminForm">
    
		<?php echo \Secretary\Helpers\Access::getAccessMissingMsg($this->view); ?>
        
        <div class="secretary-main-area">
            
        <div class="secretary-bar">
            <h2 class="documents-title">
                <span class="documents-title-first">
                    <?php echo $title; ?>
                </span>
                <span class="documents-title-second">
                    <?php if (isset($this->extension))
                    {
                        ?>
                    <a title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CATEGORIES_ELEMENTS_DESC'); ?>"
                        href="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view='.$this->extension.'&catid=0'); ?>">
                        <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ALL') .'&nbsp;'. $title_items;?></a>
                    <?php } ?>
                </span>
            </h2>
            <div class="secretary-search secretary-btn-group secretary-push-end">
                <input type="text" name="filter_search" id="filter_search" class="secretary-input" placeholder="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER'); ?>" value="<?php echo $this->escape($this->state->get('filter.search')); ?>" title="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER'); ?>" />
                <button class="secretary-btn" type="submit" title="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER_SUBMIT'); ?>"><i class="fa fa-search"></i></button>
                <button class="secretary-btn" type="button" title="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER_CLEAR'); ?>" onclick="document.getElementById('filter_search').value='';this.form.submit();"><i class="fa fa-remove"></i></button>
            </div>
        </div>
        
        <hr />
        
        <div class="secretary-toolbar">
            <?php $this->addToolbar(); ?>
            
            <div class="secretary-bar secretary-push-end">
                <div class="secretary-btn-group">
                	<div class="select-small select-arrow select-arrow-white">
                    <?php echo $this->pagination->getLimitBox(); ?>
                    </div>
                </div>
                <div class="secretary-btn-group">
                    <div class="select-arrow select-arrow-white">
                        <select id="filter_published" onchange="this.form.submit()" name="filter_published">
                            <option value=""><?php echo \Joomla\CMS\Language\Text::_('JOPTION_SELECT_PUBLISHED'); ?></option>
                            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $this->states, 'value', 'text', $this->state->get('filter.published'), true);?>
                        </select>
                    </div>
                </div>
                <div class="secretary-btn-group">
                    <div class="select-arrow select-arrow-white">
                        <select name="sortTable" id="sortTable" class="" onchange="Joomla.orderTable()">
                            <option value=""><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SORT_BY');?></option>
                            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $this->getSortFields(), 'value', 'text', $listOrder);?>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if (empty($this->items))
        {
            ?>
            <div class="secretary-message secretary-message-empty"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NO_MATCHING_RESULTS'); ?></div>
        <?php }
        else
        {
            ?>
                    
            <div class="secretary-responsive">
            <table class="secretary-table secretary-table-hover" id="documentsList">
                <thead>
                    <tr>
                        <th width="1%" class="secretary-hide-phone">
                            <?php echo Secretary\HTML::_('status.checkall'); ?><span class="lbl"></span>
                        </th>
                        <th width="1%" class="secretary-nowrap secretary-text-center">
                            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort', 'JSTATUS', 'a.state', $listDirn, $listOrder); ?>
                        </th>
                        <th>
                            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?>
                        </th>
                        <th><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_'.$this->extension); ?>
                        </th>
                        <th width="1%">
                            <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ORDERING'); ?>
                        </th>
                        <th width="1%" class="secretary-nowrap secretary-hide-phone">
                            <?php echo \Joomla\CMS\Language\Text::_('JGRID_HEADING_ID'); ?>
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
                        <td class="secretary-text-center">
                            <?php echo Secretary\HTML::_('status.state', $item, $i, 'folders', $item->canChange ); ?>
                        </td>
                        <td>
                            <?php echo str_repeat('<span>&mdash;</span>', $item->level - 1) ?>
                            <?php if ($item->checked_out)
                            {
                                ?>
                                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('jgrid.checkedout', $i, $item->editor, $item->checked_out_time, 'folders.', $item->canCheckin); ?>
                            <?php } ?>
                            <?php 
                            if ($item->canEdit)
                            {
                                ?>
                                <a href="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&task=folder.edit&id='.$item->id.'&extension='.$item->extension);?>">
                                    <?php echo $this->escape($item->title); ?></a>
                            <?php }
                            else
                            {
                                ?>
                                <?php echo $this->escape($item->title); ?>
                            <?php } ?>
                        </td>
                        
                        <td>
                            <a class="secretary-btn secretary-btn-small" href="<?php echo Secretary\Route::create($item->extension, array('catid'=>$item->id));?>">
                                <?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_ALL") ." ". $item->title;?>&nbsp;<span class="fa fa-angle-double-right"></span>
                            </a>
                        </td>
                        
                        <td><?php echo ($item->ordering); ?></td>
                        
                        <td class="secretary-text-center secretary-hide-phone"><?php echo (int) $item->id; ?></td>
                    </tr>
                    <?php } ?>

                </tbody>
            </table>
            </div>
            <div class="secretary-list-footer">
                <?php echo Secretary\HTML::_('pagination.footer', $this->pagination); ?>
            </div>

            <input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" />
            <input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>" />

        <?php }?>
        </div>
        
        <?php echo $this->loadTemplate('batch'); ?>
        <input type="hidden" name="extension" value="<?php echo $this->extension; ?>" />
        <input type="hidden" name="task" value="" />
        <input type="hidden" name="boxchecked" value="0" />
        <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
    </form>
    
</div>
