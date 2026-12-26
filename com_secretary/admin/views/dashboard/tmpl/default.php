<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$user		= Secretary\Joomla::getUser();

$listOrder	= $this->state->get('list.ordering');
$listDirn	= $this->state->get('list.direction');
?>

<div class="secretary-main-container dashboard">

<?php
if (Secretary\Joomla::getApplication()->isClient('site'))
{
    echo $this->loadTemplate('links');
}

if ($this->figures !== null)
{
    echo $this->loadTemplate('figures');
}

if ($this->overdue !== null || $this->upcoming !== null)
{
    ?>
<div class="secretary-columns secretary-dashboard-panels">
    <?php if ($this->overdue !== null)
    {
        ?>
    <div class="secretary-col-6"><?php echo $this->loadTemplate('overdue'); ?></div>
    <?php } ?>

    <?php if ($this->upcoming !== null)
    {
        ?>
    <div class="secretary-col-6"><?php echo $this->loadTemplate('upcoming'); ?></div>
    <?php } ?>
</div>
<?php } ?>

<?php if (!$user->guest)
{
    ?>
<div class="secretary-main-area"> 
    <div class="secretary-activities">
        
        <form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=dashboard'); ?>" method="post" name="adminForm" id="adminForm">
    
            <div class="secretary-dashboard-head">
                <h2><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ACTIVITY'); ?></h2>
                <?php
                if ($this->canDo->get('core.delete'))
                {
                    echo Secretary\Navigation::ToolbarItem('dashboard.delete', 'COM_SECRETARY_TOOLBAR_DELETE', true, 'hidden-toolbar-btn', 'fa-trash');
                }
                ?>
            </div>
            
            <?php if (!empty($this->activities))
            {
                ?>
            
                <div class="secretary-responsive">
                <table class="secretary-table secretary-table-hover" id="documentsList">
                    <thead>
                        <tr>
                        	<?php if ($this->canDo->get('core.delete'))
                        	{
                                ?>
                            <th width="1%" class="secretary-hide-phone"><?php echo Secretary\HTML::_('status.checkall'); ?><span class="lbl"></span></th>
                            <?php } ?>
                            <th><?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_DATE', 'a.created', $listDirn, $listOrder); ?></th> 
                            <th><?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_ACTIVITY', 'a.id', $listDirn, $listOrder); ?></th>
                            <th><?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_SECTION', 'a.extension', $listDirn, $listOrder); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    	<?php foreach ($this->activities as $i => $activity)
                        {
                            ?>
                        <tr class="row<?php echo $i % 2 ; ?>">
                            
                        	<?php if ($this->canDo->get('core.delete'))
                        	{
                                ?>
                            <td class="secretary-text-center secretary-hide-phone">
                                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.id', $i, $activity->id); ?>
                                <span class="lbl"></span>
                            </td>
                            <?php } ?>
                            
                            <td> <?php echo \Joomla\CMS\HTML\HTMLHelper::_('date', $activity->created, \Joomla\CMS\Language\Text::_('DATE_FORMAT_LC2'));?> </td>
                            
                            <td> <?php echo \Secretary\Helpers\Activity::get($activity->id); ?> </td>
                            
                            <td><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_'.strtoupper($activity->extension)); ?></td>
                            
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
                </div>
                <?php if (count($this->activities ?? []) > $this->state->get('list.limit'))
                {
                    ?>
                <div class="secretary-list-footer">
                    <?php echo Secretary\HTML::_('pagination.footer', $this->pagination); ?>
                </div>
                <?php } ?>
        
                
            <?php }
            else
            {
                echo '<div class="">'.\Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE').'</div>'; } ?>
                
            <input type="hidden" name="task" value="" />
            <input type="hidden" name="boxchecked" value="0" />
            <input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" />
            <input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>" />
            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
        </form>
            
    </div>
    
</div>
<?php } ?>

</div>
