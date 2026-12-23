<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$action = \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=database');

$ids = array();

foreach ($this->assetsErrors['no_parent'] as $child)
{
    $ids[] = $child->id . ' - ' . $child->name . '<br>';
}

// "All" ticks or clears every table, and shows whether all, some or none are
$this->getDocument()->getWebAssetManager()->addInlineScript(<<<'JS'
const all = document.getElementById('database_export_all');
const tables = [...document.querySelectorAll('input[name="jform[exportTables][]"]')];
const mark = () => {
    const ticked = tables.filter((box) => box.checked).length;
    all.checked = ticked === tables.length;
    all.indeterminate = ticked > 0 && ticked < tables.length;
};
all.addEventListener('change', () => tables.forEach((box) => { box.checked = all.checked; }));
tables.forEach((box) => box.addEventListener('change', mark));
mark();
JS, array(), array('type' => 'module'));
?>

<div class="secretary-main-container database">
<div class="secretary-main-area">

    <h2 class="documents-title"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DATABASE');?></h2>
    <hr />

    <form action="<?php echo $action; ?>" method="post">

        <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ASSETS_ERRORS');?></h3>
        <?php
        if ($this->assetsErrors['status'] > 0)
        {
            ?>
            <p><?php echo \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ASSETS_ERRORS_DESC', $this->assetsErrors['status'], implode('', $ids)); ?></p>
            <div class="database-buttons">
                <button type="submit" name="assets_fix" class="secretary-btn secretary-btn-primary"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ASSETS_ERRORS_FIX');?></button>
                <button type="submit" name="assets_clear" title="Remove all Secretary entries" class="secretary-btn secretary-btn-primary"><?php echo \Joomla\CMS\Language\Text::_('Clear assets table');?></button>
            </div>
        <?php }
        else
        {
            ?>
            <p><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE');?></p>
        <?php } ?>

        <input type="hidden" name="task" value="database.fixassets" />
        <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
    </form>

    <hr />

    <form action="<?php echo $action; ?>" method="post">

        <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EXPORT');?></h3>

        <div class="chk_items_container">
            <div class="chk_item database-all">
                <input id="database_export_all" type="checkbox" />
                <label for="database_export_all"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ALL'); ?></label>
            </div>
            <div class="chk_items">
                <?php foreach ($this->tables as $table)
                {
                    ?>
                <div class="chk_item">
                    <input id="database_export_<?php echo $this->escape($table); ?>" type="checkbox" name="jform[exportTables][]" value="<?php echo $this->escape($table); ?>" />
                    <label for="database_export_<?php echo $this->escape($table); ?>"><span class="database-prefix"><?php echo $this->escape($this->tablePrefix); ?></span><?php echo $this->escape($table); ?></label>
                </div>
                <?php } ?>
            </div>
        </div>

        <div class="database-buttons">
            <button type="submit" name="export_sql" class="secretary-btn secretary-btn-primary"><span class="fa fa-download"></span> SQL</button>
            <button type="submit" name="export_csv" class="secretary-btn secretary-btn-primary"><span class="fa fa-download"></span> CSV</button>
            <button type="submit" name="export_xlm" class="secretary-btn secretary-btn-primary"><span class="fa fa-download"></span> XML</button>
            <button type="submit" name="export_excel" class="secretary-btn secretary-btn-primary"><span class="fa fa-download"></span> Excel</button>
            <button type="submit" name="export_json" class="secretary-btn secretary-btn-primary"><span class="fa fa-download"></span> JSON</button>
        </div>

        <input type="hidden" name="task" value="database.submit" />
        <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
    </form>

    <hr />

    <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_IMPORT');?></h3>

    <div class="secretary-columns">
        <div class="secretary-col-6">
            <form action="<?php echo $action; ?>" method="post" enctype="multipart/form-data">
                <h4><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_UPLOAD');?></h4>
                <p>
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SETTINGS_DOCUMENT_ENDUNG'); ?>: <strong>.sql</strong><br>
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT_SIZE_ALLOWED'); ?>: <strong><?php echo $this->escape($this->uploadSize); ?>B</strong>
                </p>
                <input type="file" name="jform[import]" accept=".sql" required />
                <div class="database-buttons">
                    <button type="submit" name="import" class="secretary-btn secretary-btn-primary"><span class="fa fa-upload"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SEND');?></button>
                </div>
                <input type="hidden" name="task" value="database.submit" />
                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
            </form>
        </div>

        <?php if (!empty($this->samples))
        {
            ?>
        <div class="secretary-col-6">
            <form action="<?php echo $action; ?>" method="post">
                <h4><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SAMPLE_DATA'); ?></h4>
                <div class="chk_items_container">
                    <div class="chk_items">
                        <?php foreach ($this->samples as $i => $sample)
                        {
                            ?>
                        <div class="chk_item">
                            <input id="database_sample_<?php echo $i; ?>" type="radio" name="jform[import][]" value="<?php echo $this->escape($sample); ?>" required />
                            <label for="database_sample_<?php echo $i; ?>"><?php echo $this->escape($sample); ?></label>
                        </div>
                        <?php } ?>
                    </div>
                </div>
                <div class="database-buttons">
                    <button type="submit" name="import" class="secretary-btn secretary-btn-primary"><span class="fa fa-upload"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SEND');?></button>
                </div>
                <input type="hidden" name="task" value="database.submit" />
                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
            </form>
        </div>
        <?php } ?>
    </div>

</div>
</div>
