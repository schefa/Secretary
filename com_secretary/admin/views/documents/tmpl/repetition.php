<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Secretary\Utilities\Text as Html;

$user      = \Secretary\Joomla::getUser();
$until     = \Secretary\Helpers\Times::dueUntil();
$category  = (!empty($this->categoryId)) ? '&catid=' . $this->categoryId : '';
$canCreate = $user->authorise('core.create', 'com_secretary.document') && $user->authorise('core.create', 'com_secretary.time');
$canDelete = $user->authorise('core.delete', 'com_secretary.time');

?>
<div class="secretary-modal-top">
    <h3><?php echo Text::_('COM_SECRETARY_REPETITIONS'); ?></h3>
</div>

<?php if (empty($this->itemsRepeat))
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
<form action="<?php echo Route::_('index.php?option=com_secretary&layout=repetition&view=documents&tmpl=component' . $category); ?>" method="post" name="adminForm" id="adminForm">

    <div class="secretary-modal-content">
    <table class="secretary-table secretary-table-hover secretary-repetitions">
        <thead>
            <tr>
                <th class="secretary-repetitions-check"><?php echo Secretary\HTML::_('status.checkall'); ?><span class="lbl"></span></th>
                <th><?php echo Text::_('COM_SECRETARY_NR'); ?></th>
                <th><?php echo Text::_('COM_SECRETARY_DATE'); ?></th>
                <th><?php echo Text::_('COM_SECRETARY_FOLDER'); ?></th>
                <th><?php echo Text::_('COM_SECRETARY_TITLE'); ?></th>
                <th><?php echo Text::_('COM_SECRETARY_SUBJECT'); ?></th>
                <th class="secretary-text-end"><?php echo Text::_('COM_SECRETARY_TOTAL'); ?></th>
                <th><?php echo Text::_('COM_SECRETARY_REPETITION_DUE'); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php
        foreach ($this->itemsRepeat as $i => $item)
        {
            $due     = \Secretary\Helpers\Times::repetitionDates($item, $until);
            $planned = count(\Secretary\Helpers\Times::repetitionDates($item));
            $folder  = (empty($item->category_title)) ? Text::_('COM_SECRETARY_DOCUMENTS') : Text::_($item->category_title);

            // The dates of the copies to be made
            $dates = empty($due) ? '' : date('Y-m-d', reset($due));

            if (count($due) > 1)
            {
                $dates .= ' &ndash; ' . date('Y-m-d', end($due));
            }
            ?>
            <tr>
                <td class="secretary-repetitions-check">
                    <?php echo HTMLHelper::_('grid.id', $i, $item->repetition_id, false, 'cid', 'cb', $item->title); ?><span class="lbl"></span>
                </td>
                <td><?php echo Html::html($item->nr, false); ?></td>
                <td><?php echo Html::html($item->created, false); ?></td>
                <td><?php echo Html::html($folder, false); ?></td>
                <td><?php echo Html::html($item->title, false); ?></td>
                <td><?php echo Html::html($item->contact, false); ?></td>
                <td class="secretary-text-end"><?php echo Secretary\Utilities\Number::getNumberFormat($item->total, $item->currencySymbol); ?></td>
                <td>
                    <?php echo Text::sprintf('COM_SECRETARY_REPETITION_WILL_BE_CREATED', count($due), $planned); ?>
                    <div class="secretary-text-small secretary-text-muted"><?php echo $dates; ?></div>
                </td>
            </tr>
            <?php
        }
        ?>
        </tbody>
    </table>
    </div>

    <div class="secretary-modal-bottom">
        <?php if ($canCreate)
        {
            ?>
        <button type="button" class="secretary-btn secretary-btn-primary secretary-btn-submittask" data-value="documents.updateRepetitions" data-needs-selection>
            <span class="fa fa-copy" aria-hidden="true"></span>
            <?php echo Text::_('COM_SECRETARY_REPETITION_CREATE'); ?>
        </button>
            <?php
        }

        if ($canDelete)
        {
            ?>
        <button type="button" class="secretary-btn secretary-btn-danger secretary-btn-submittask" data-value="documents.deleteRepetitions" data-needs-selection
            data-confirm="<?php echo $this->escape(Text::_('COM_SECRETARY_REPETITION_STOP_CONFIRM')); ?>">
            <span class="fa fa-stop-circle-o" aria-hidden="true"></span>
            <?php echo Text::_('COM_SECRETARY_REPETITION_STOP'); ?>
        </button>
            <?php
        }

        if ($canCreate || $canDelete)
        {
            ?>
        <span class="secretary-selection-hint" data-selection-hint hidden><?php echo Text::_('COM_SECRETARY_NO_ITEM_SELECTED'); ?></span>
            <?php
        }
        else
        {
            ?>
        <button type="button" class="secretary-btn" onclick="this.closest('joomla-dialog').close();">
            <?php echo Text::_('JCLOSE'); ?>
        </button>
            <?php
        }
        ?>
    </div>

    <input type="hidden" id="form-task" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />
    <input type="hidden" name="catid" value="<?php echo (int) $this->categoryId; ?>" />
    <?php echo HTMLHelper::_('form.token'); ?>

</form>
    <?php
}
