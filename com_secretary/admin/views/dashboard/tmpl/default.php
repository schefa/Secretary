<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

// Get Business Data
$business	= Secretary\Application::company();
$currency	= $business['currency'];

$user		= Secretary\Joomla::getUser();
$canOrder	= $user->authorise('core.edit.state', 'com_secretary');

$listOrder	= $this->state->get('list.ordering');
$listDirn	= $this->state->get('list.direction');
?>

<div class="secretary-main-container dashboard">
<div class="secretary-main-area">
    
    <div class="dashboard-icons">
    
        <div class="secretary-columns">
            <?php if ($user->authorise('core.show', 'com_secretary.folder'))
            {
                ?>
            <div class="secretary-col-3">
                <a class="icon" href="index.php?option=com_secretary&view=folders&extension=documents">
                    <span class="fa fa-columns"></span>
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CATEGORIES'); ?>
                </a>
            </div>
            <?php } ?>
            
            <?php if ($user->authorise('core.show', 'com_secretary.document'))
            {
                ?>
            <div class="secretary-col-3">
                <a class="icon" href="index.php?option=com_secretary&view=documents&catid=0">
                    <span class="fa fa-file"></span>
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENTS'); ?>
                </a>
            </div>
            <?php } ?>
            
            <?php if ($user->authorise('core.show', 'com_secretary.subject'))
            {
                ?>
            <div class="secretary-col-3">
                <a class="icon" href="index.php?option=com_secretary&view=subjects">
                    <span class="fa fa-users"></span>
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECTS'); ?>
                </a>
            </div>
            <?php } ?>
            
            <?php if ($user->authorise('core.show', 'com_secretary.product'))
            {
                ?>
            <div class="secretary-col-3">
                <a class="icon" href="index.php?option=com_secretary&view=products">
                    <span class="fa fa-shopping-cart"></span>
                <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCTS'); ?>
                </a>
            </div>
            <?php } ?>
            
            <?php if ($user->authorise('core.show', 'com_secretary.time'))
            {
                ?>
            <div class="secretary-col-3">
                <a class="icon" href="index.php?option=com_secretary&view=times&layout=list">
                    <span class="fa fa-calendar"></span>
                	<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TIMES'); ?>
                </a>
            </div>
            <?php } ?>

        </div>
        
        <hr>
            
        <div class="secretary-columns">
            
            <?php if ($user->authorise('core.show', 'com_secretary.business'))
            {
                ?>
            <div class="secretary-col-3">
            	<a class="icon" href="index.php?option=com_secretary&view=businesses">
                <span class="fa fa-home"></span><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS'); ?>
                </a>
            </div>
            <?php } ?>
            
            <?php if ($user->authorise('core.show', 'com_secretary.location'))
            {
                ?>
            <div class="secretary-col-3">
                    <a class="icon" href="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=locations'); ?>">
                        <span class="fa fa-cube"></span>
                        <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_LOCATIONS'); ?>
                    </a>
            </div>
            <?php } ?>
            
            <?php if ($user->authorise('core.show', 'com_secretary.reports'))
            {
                ?>
            <div class="secretary-col-3">
                    <a class="icon" href="index.php?option=com_secretary&view=reports">
                        <span class="fa fa-bar-chart"></span>
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPORTS'); ?>
                    </a>
            </div>
            <?php } ?>
            
            <?php if ($user->authorise('core.show', 'com_secretary.template'))
            {
                ?>
            <div class="secretary-col-3">
                    <a class="icon" href="index.php?option=com_secretary&view=templates">
                        <span class="fa fa-print"></span>
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TEMPLATES'); ?>
                    </a>
            </div>
            <?php } ?>
            
            <?php if ($user->authorise('core.admin', 'com_secretary'))
            {
                ?>
            <div class="secretary-col-3">
                    <a class="icon" href="index.php?option=com_secretary&view=items&extension=status">
                        <span class="fa fa-paperclip"></span>
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_STATUS'); ?>
                    </a>
            </div>
            <?php } ?>
            
            <?php if ($user->authorise('core.admin', 'com_secretary'))
            {
                ?>
            <div class="secretary-col-3">
                    <a class="icon" href="index.php?option=com_secretary&view=items&extension=entities">
                        <span class="fa fa-text-height"></span>
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ENTITIES'); ?>
                    </a>
            </div>
            <?php } ?>
            
            
            <?php if ($user->authorise('core.admin', 'com_secretary'))
            {
                ?>
            <div class="secretary-col-3">
            	<a class="icon" href="index.php?option=com_secretary&view=items&extension=uploads">
                <span class="fa fa-upload"></span><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FILES'); ?>
                </a>
            </div>
            
            <div class="secretary-col-3">
                    <a class="icon" href="index.php?option=com_secretary&view=item&id=1&layout=edit&extension=settings">
                        <span class="fa fa-cog"></span>
                        <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SETTINGS'); ?>
                    </a>
            </div>
            <?php } ?>
        </div>
        
    </div>
    
</div>

<?php if (!$user->guest)
{
    ?>
<div class="secretary-main-area"> 
    <div class="secretary-activities">
        
        <form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=dashboard'); ?>" method="post" name="adminForm" id="adminForm">
    
            <h2 class="documents-title">
			<?php
			echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ACTIVITY'); 
            
            if ($this->canDo->get('core.delete'))
            {
                echo Secretary\Navigation::ToolbarItem('dashboard.delete', 'COM_SECRETARY_TOOLBAR_DELETE', true, 'hidden-toolbar-btn', 'fa-trash');
            }
            ?>
            </h2>
            <hr />
            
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
