<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

// The links of the site's overview: the site has no sidebar
$user = Secretary\Joomla::getUser();
?>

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
            
            <?php if (\Secretary\Helpers\Access::canSeeReports())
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
