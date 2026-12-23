<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$user = \Secretary\Joomla::getUser();

// Unset data fields in the selection
$fields = json_decode($this->datafields['fields'] ?? '');
$unsets = array();

if ($this->item->extension == 'documents')
{
    $unsets = array_merge($unsets, array('pUsage', 'template', 'emailtemplate', 'docsSoll', 'docsSollTax', 'docsHaben', 'docsHabenTax'));
}

?>

<div class="secretary-main-container">
    <?php echo Secretary\HTML::_('datafields.item'); ?>
    <form
        action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=folder&extension=' . $this->extension . '&layout=edit&id=' . (int) $this->item->id); ?>"
        method="post" name="adminForm" id="adminForm" class="form-validate">
        <div class="secretary-main-area">
            <div class="secretary-toolbar secretary-edit-header">
                <div class="secretary-title">
                    <span><?php echo \Joomla\CMS\Language\Text::_($this->title); ?></span>
                </div>
                <div class="secretary-edit-actions"><?php $this->addToolbar(); ?></div>
            </div>
            <ul class="secretary-tabs secretary-margin-bottom" role="tablist">
                <li><a href="#home" role="tab" class="secretary-tab active">
                        <?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?>
                    </a></li>
                <?php if ($user->authorise('core.admin', 'com_secretary'))
                {
                    ?>
                    <li><a href="#permission" role="tab" class="secretary-tab">
                            <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSIONS', true); ?>
                        </a></li>
                <?php } ?>
            </ul>
            <div class="secretary-tab-panels">
                <div class="secretary-tab-panel active" id="home">
                    <div class="secretary-columns">
                        <div class="secretary-col-9">
                            <div class="secretary-columns">
                                <div class="secretary-col-6">
                                    <?php echo $this->form->getLabel('title'); ?>
                                    <div class="secretary-field">
                                        <?php echo $this->form->getInput('title'); ?>
                                    </div>
                                </div>
                                <div class="secretary-col-6">
                                    <div class="secretary-field">
                                        <?php echo $this->form->getLabel('alias'); ?>
                                        <?php echo $this->form->getInput('alias'); ?>
                                    </div>
                                </div>
                            </div>
                            <div class="secretary-field">
                                <?php echo $this->form->getLabel('description'); ?>
                                <div class="secretary-field-control">
                                    <?php echo $this->form->getInput('description'); ?>
                                </div>
                            </div>
                            <?php
                            if ($this->item->extension == 'documents')
                            {
                                echo $this->loadTemplate('documents');
                            }
                            ?>
                            <?php if ($this->item->extension == 'subjects' || $this->item->extension == 'products')
                            {
                                ?>
                                <hr>
                                <div class="secretary-columns">
                                    <div class="secretary-col-4">
                                        <label>
                                            <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TEMPLATE'); ?>
                                        </label>
                                        <div class="secretary-field">
                                            <?php echo $this->itemtemplates; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                        <div class="secretary-col-3">
                            <div class="secretary-field">
                                <?php echo $this->form->getLabel('parent_id'); ?>
                                <div class="select-arrow select-arrow-white secretary-margin-bottom">
                                    <select class="jform_parent_id" name="jform[parent_id]">
                                        <?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $this->folders, 'id', 'title', $this->item->parent_id, true); ?>
                                    </select>
                                </div>
                            </div>
                            <div class="secretary-field">
                                <?php echo $this->form->getLabel('number'); ?>
                                <?php echo $this->form->getInput('number'); ?>
                                <div class="secretary-desc secretary-margin-bottom">
                                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FOLDER_NUMBER_DESC'); ?>
                                </div>
                            </div>
                            <div class="secretary-field">
                                <?php echo $this->form->getLabel('state'); ?>
                                <div class="secretary-field-control select-arrow select-arrow-white secretary-margin-bottom">
                                    <?php echo $this->form->getInput('state'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <hr />
                    <h3>
                        <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS'); ?>
                    </h3>
                    <div class="fields-items"></div>
                    <div class="field-add-container">
                        <?php echo Secretary\HTML::_('datafields.listOptions', $this->extension, $unsets); ?>
                        <div id="field-add" counter="<?php echo 0 + $this->datafields['count']; ?>"><span
                                class="fa fa-plus"></span>
                            <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NEW'); ?>
                        </div>
                    </div>
                </div>
                <?php if ($user->authorise('core.admin', 'com_secretary'))
                {
                    ?>
                    <div class="secretary-tab-panel" id="permission">
                        <?php echo $this->form->getInput('rules'); ?>
                    </div>
                <?php } ?>
            </div>
        </div>
        <?php echo $this->form->getInput('id'); ?>
        <?php echo $this->form->getInput('extension'); ?>
        <input type="hidden" name="task" value="" />
        <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
    </form>
</div>