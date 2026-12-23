<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Secretary\Utilities\Text as Html;

$until = \Secretary\Helpers\Times::dueUntil();
?>
<div class="secretary-modal-top">
    <h3><?php echo Text::_('COM_SECRETARY_REPETITIONS'); ?></h3>
</div>

<?php if (empty($this->checkRep))
{
    ?>
<div class="secretary-modal-content">
    <p class="secretary-repetitions-none"><?php echo Text::_('COM_SECRETARY_REPETITION_NONE_DUE'); ?></p>
</div>
<div class="secretary-modal-bottom">
    <button type="button" class="secretary-btn" onclick="this.closest('joomla-dialog').close();">
        <?php echo Text::_('JCLOSE'); ?>
    </button>
</div>
    <?php
}
else
{
    ?>
<div class="secretary-modal-content">
<table class="secretary-table secretary-repetitions">
    <thead>
        <tr>
            <th><?php echo Text::_('COM_SECRETARY_TITLE'); ?></th>
            <th><?php echo Text::_('COM_SECRETARY_TIMES_STARTDATE'); ?></th>
            <th><?php echo Text::_('COM_SECRETARY_TIMES_ENDDATE'); ?></th>
            <th><?php echo Text::_('COM_SECRETARY_CATEGORY'); ?></th>
            <th><?php echo Text::_('COM_SECRETARY_LOCATION'); ?></th>
            <th><?php echo Text::_('COM_SECRETARY_REPETITION_DUE'); ?></th>
        </tr>
    </thead>
    <tbody>
    <?php
    foreach ($this->checkRep as $result)
    {
        $due     = count(\Secretary\Helpers\Times::repetitionDates($result, $until));
        $planned = count(\Secretary\Helpers\Times::repetitionDates($result));
        ?>
        <tr>
            <td><?php echo Html::html($result->title, false); ?></td>
            <td><?php echo Html::html($result->startDate, false); ?></td>
            <td><?php echo Html::html($result->endDate, false); ?></td>
            <td><?php echo Html::html($result->category_title, false); ?></td>
            <td><?php echo Html::html($result->location_id, false); ?></td>
            <td><?php echo Text::sprintf('COM_SECRETARY_REPETITION_WILL_BE_CREATED', $due, $planned); ?></td>
        </tr>
        <?php
    }
    ?>
    </tbody>
</table>
</div>

<div class="secretary-modal-bottom">
    <form action="<?php echo Secretary\Route::create(false, array('task' => 'times.updateRepetitions', 'catid' => $this->categoryId)); ?>" method="post">
        <button type="submit" class="secretary-btn secretary-btn-primary">
            <span class="fa fa-refresh" aria-hidden="true"></span>
            <?php echo Text::_('COM_SECRETARY_REPETITION_CREATE'); ?>
        </button>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>
    <?php
}
