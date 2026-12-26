<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
?>

<div class="secretary-main-area secretary-dashboard-panel secretary-dashboard-overdue">

    <div class="secretary-dashboard-head">
        <h2><?php echo Text::_('COM_SECRETARY_DASHBOARD_OVERDUE_INVOICES'); ?></h2>
        <a href="<?php echo Secretary\Route::create('documents', array('catid' => 0)); ?>"><?php echo Text::_('COM_SECRETARY_DASHBOARD_ALL_DOCUMENTS'); ?></a>
    </div>

    <?php if (empty($this->overdue))
    {
        ?>
    <p class="secretary-dashboard-none"><?php echo Text::_('COM_SECRETARY_DASHBOARD_NOTHING_OVERDUE'); ?></p>
    <?php }
    else
    {
        ?>
    <div class="secretary-responsive">
    <table class="secretary-table">
        <thead>
            <tr>
                <th><?php echo Text::_('COM_SECRETARY_DOCUMENT'); ?></th>
                <th class="secretary-hide-phone"><?php echo Text::_('COM_SECRETARY_SUBJECT'); ?></th>
                <th><?php echo Text::_('COM_SECRETARY_DEADLINE'); ?></th>
                <th class="secretary-text-end"><?php echo Text::_('COM_SECRETARY_DASHBOARD_OUTSTANDING'); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($this->overdue as $document)
        {
            ?>
            <tr>
                <td>
                    <a href="<?php echo Secretary\Route::create('document', array('id' => (int) $document->id)); ?>">
                        <?php echo $this->text(($document->nr !== '' && $document->nr !== null) ? $document->nr : $document->title); ?>
                    </a>
                </td>
                <td class="secretary-hide-phone"><?php echo $this->text(trim((string) $document->contact_name)); ?></td>
                <td class="secretary-nowrap"><?php echo HTMLHelper::_('date', $document->deadline, Text::_('DATE_FORMAT_LC4'), null); ?></td>
                <td class="secretary-text-end secretary-nowrap">
                    <?php echo Secretary\Utilities\Number::getNumberFormat($document->total - (float) $document->paid, $document->currency); ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
    <?php } ?>

</div>
