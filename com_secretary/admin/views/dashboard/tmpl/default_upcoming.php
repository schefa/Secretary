<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

// Stored as typed: shown as they are, in no other time zone
$format = 'D ' . Text::_('DATE_FORMAT_LC4') . ' H:i';
?>

<div class="secretary-main-area secretary-dashboard-panel secretary-dashboard-upcoming">

    <div class="secretary-dashboard-head">
        <h2><?php echo Text::_('COM_SECRETARY_DASHBOARD_NEXT_DAYS'); ?></h2>
        <a href="<?php echo Secretary\Route::create('times', array('layout' => 'list')); ?>"><?php echo Text::_('COM_SECRETARY_TIMES'); ?></a>
    </div>

    <?php if (empty($this->upcoming))
    {
        ?>
    <p class="secretary-dashboard-none"><?php echo Text::_('COM_SECRETARY_DASHBOARD_NOTHING_UPCOMING'); ?></p>
    <?php }
    else
    {
        ?>
    <div class="secretary-responsive">
    <table class="secretary-table">
        <thead>
            <tr>
                <th><?php echo Text::_('COM_SECRETARY_DATE'); ?></th>
                <th><?php echo Text::_('COM_SECRETARY_TITLE'); ?></th>
                <th><?php echo Text::_('COM_SECRETARY_SECTION'); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($this->upcoming as $item)
        {
            ?>
            <tr>
                <td class="secretary-nowrap"><?php echo HTMLHelper::_('date', $item->date, $format, null); ?></td>
                <td>
                    <a href="<?php echo Secretary\Route::create('time', array('id' => (int) $item->id, 'extension' => $item->type)); ?>">
                        <?php echo $this->text($item->title); ?>
                    </a>
                </td>
                <td><?php echo Text::_(($item->type === 'tasks') ? 'COM_SECRETARY_TASK' : 'COM_SECRETARY_EVENT'); ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
    <?php } ?>

</div>
