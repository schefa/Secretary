<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Secretary\Utilities\Number;

// This month's figures, this year's below them, one line per currency
$figures = $this->figures;
$year    = $figures['year']->format('Y');
$signed  = function ($value, $currency) {
    return (($value > 0) ? '+' : '') . Number::getNumberFormat($value, $currency);
};
$tiles   = array(
    'result'    => array('COM_SECRETARY_ERGEBNIS', function ($f) {
        return array($f['earnings'] - $f['spendings'], $f['yearEarnings'] - $f['yearSpendings'], true);
    }),
    'earnings'  => array('COM_SECRETARY_EINNAHMEN', function ($f) {
        return array($f['earnings'], $f['yearEarnings'], false);
    }),
    'spendings' => array('COM_SECRETARY_AUSGABEN', function ($f) {
        return array($f['spendings'], $f['yearSpendings'], false);
    }),
);
?>

<div class="secretary-main-area secretary-dashboard-figures">

    <div class="secretary-dashboard-head">
        <h2><?php echo HTMLHelper::_('date', $figures['month']->format('Y-m-d'), 'F Y', null); ?></h2>
        <a href="<?php echo Secretary\Route::create('reports'); ?>"><?php echo Text::_('COM_SECRETARY_REPORTS'); ?></a>
    </div>

    <?php if (!$figures['categories'])
    {
        ?>
    <div class="secretary-message secretary-message-info"><?php echo Text::_('COM_SECRETARY_DASHBOARD_NO_CATEGORIES'); ?></div>
    <?php } ?>

    <div class="secretary-dashboard-tiles">

        <?php foreach ($tiles as $name => list($label, $values))
        {
            ?>
        <div class="secretary-dashboard-tile" data-figure="<?php echo $name; ?>">
            <div class="secretary-dashboard-tile-label"><?php echo Text::_($label); ?></div>

            <?php foreach ($figures['currencies'] as $currency => $f)
            {
                list($month, $sum, $sign) = $values($f);
                ?>
            <div class="secretary-dashboard-tile-value<?php echo ($sign && $month < 0) ? ' secretary-dashboard-negative' : ''; ?>">
                <?php echo $sign ? $signed($month, $currency) : Number::getNumberFormat($month, $currency); ?>
            </div>
            <div class="secretary-dashboard-tile-note">
                <?php echo $year . ': ' . ($sign ? $signed($sum, $currency) : Number::getNumberFormat($sum, $currency)); ?>
            </div>
            <?php } ?>
        </div>
        <?php } ?>

        <div class="secretary-dashboard-tile" data-figure="outstanding">
            <div class="secretary-dashboard-tile-label"><?php echo Text::_('COM_SECRETARY_DASHBOARD_OUTSTANDING'); ?></div>

            <?php foreach ($figures['currencies'] as $currency => $f)
            {
                ?>
            <div class="secretary-dashboard-tile-value"><?php echo Number::getNumberFormat($f['outstanding'], $currency); ?></div>
            <div class="secretary-dashboard-tile-note">
                <?php
                echo Text::plural('COM_SECRETARY_DASHBOARD_N_INVOICES', $f['open']);

                if ($f['overdue'] > 0)
                {
                    echo ', <span class="secretary-dashboard-negative">' . Text::plural('COM_SECRETARY_DASHBOARD_N_OVERDUE', $f['overdue']) . '</span>';
                }
                ?>
            </div>
            <?php } ?>
        </div>

    </div>

</div>
