<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$user = \Secretary\Joomla::getUser();

$taxSelection = $this->taxRateColumn ? ' taxSelection' : '';
$hasSubject = (!empty($this->item->subject)) ? true : false;
?>

<div class="secretary-main-container">
    <?php echo Secretary\HTML::_('datafields.item'); ?>
    <?php echo $this->loadTemplate('item'); ?>
    <form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=document&layout=edit&id=' . (int) $this->item->id); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="adminForm" class="form-validate">
        <div class="secretary-main-area secretary-document">
            <div class="secretary-document-padding">
                <div class="secretary-toolbar secretary-edit-header">
                    <div class="secretary-title">
                        <div class="select-arrow"><?php echo $this->form->getInput('catid'); ?></div>
                        <i class="fa fa-angle-right"></i>
                        <?php echo Secretary\HTML::_('layout.categoryTitle', 'documents', $this->form->getValue('catid'), 'COM_SECRETARY_DOCUMENT'); ?>
                    </div>
                    <div class="secretary-edit-actions"><?php $this->addToolbar(); ?></div>
                </div>
                <ul class="secretary-tabs secretary-margin-bottom" role="tablist">
                    <li>
                        <a class="secretary-tab active" href="#home" role="tab"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a>
                    </li>
                    <li>
                        <a class="secretary-tab" href="#more" role="tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TAB_ERWEITERT', true); ?></a>
                    </li>
                    <?php if ($user->authorise('core.admin', 'com_secretary'))
                    {
                        ?>
                        <li><a class="secretary-tab" href="#permission" role="tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSIONS', true); ?></a></li>
                    <?php } ?>
                    <?php 
                    if ($this->item->id > 0)
                    {
                        ?>
                        <li class="secretary-push-end">
                            <a class="secretary-tab" data-joomla-dialog='{"popupType": "iframe", "src": "<?php echo Secretary\Route::create('document', array('layout' => 'preview', 'tmpl' => 'component', 'id' => $this->item->id)); ?>"}'><i class="fa fa-print"></i>&nbsp;<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PREVIEW'); ?></a>
                        </li>
                        <?php 
                        if (\Secretary\Helpers\Access::checkAdmin() && !empty($this->item->subject[6]))
                        {
                            ?>
                            <li>
                                <a class="secretary-tab" data-joomla-dialog='{"popupType": "iframe", "src": "<?php echo Secretary\Route::create('document', array('layout' => 'email', 'tmpl' => 'component', 'id' => $this->item->id)); ?>"}'><i class="fa fa-envelope-o"></i>&nbsp;<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL'); ?></a>
                            </li>
                        <?php } ?>
                        <?php 
                        if (\Secretary\Helpers\ERechnung::isAvailable($this->item))
                        {
                            ?>
                            <li>
                                <a class="secretary-tab secretary-btn-erechnung" href="<?php echo Secretary\Route::create('document', array('format' => 'xrechnung', 'id' => $this->item->id)); ?>" target="_blank"><i class="fa fa-file-code-o"></i>&nbsp;<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ERECHNUNG'); ?></a>
                            </li>
                        <?php } ?>
                        <?php 
                        if (COM_SECRETARY_PDF && !empty($this->defaultTemplate))
                        {
                            ?>
                            <li>
                                <a class="secretary-tab secretary-btn-pdf" data-joomla-dialog='{"popupType": "iframe", "src": "<?php echo Secretary\Route::create('document', array('format' => 'pdf', 'id' => $this->item->id)); ?>"}'><i class="fa fa-file-pdf-o"></i>&nbsp;<?php echo \Joomla\CMS\Language\Text::_('PDF'); ?></a>
                            </li>
                                                <?php }  ?>
                    <?php } ?>
                </ul>
            </div>
            <div class="secretary-tab-panels">
                <div class="secretary-tab-panel active" id="home">
                    <div class="secretary-document-main">
                        <div class="secretary-columns secretary-documents-head">
                            <div class="secretary-col-7">
                                <?php if (empty($this->contactIds))
                                {
                                    ?>
                                    <h4 class="title secretary-split"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECT') . Secretary\HTML::_('search.contacts'); ?></h4>
                                    <div class="secretary-control-group secretary-documents-name">
                                        <div class="secretary-control-group-gender">
                                            <?php echo $this->genderoptions; ?>
                                        </div>
                                        <div class="secretary-control-group-name">
                                            <div id="display_contact_name" <?php 
                                            if (!$hasSubject && empty($this->item->subject[1]))
                                            {
                                                                                echo 'style="display:none"';
                                            } ?>><span id="contact_name"><?php echo $hasSubject ? \Secretary\Utilities\Text::html($this->item->subject[1], false) : ""; ?></span><button type="button" class="secretary-btn clean-contact"><span class="fa fa-remove" aria-hidden="true"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_REMOVE'); ?></button></div>
                                            <input id="jform_subject_name" <?php 
                                            if ($hasSubject && !empty($this->item->subject[1]))
                                            {
                                                                                echo 'style="display:none"';
                                            } ?> type="text" name="jform[subject][1]" value="<?php echo $hasSubject ? \Secretary\Utilities\Text::html($this->item->subject[1], false) : ""; ?>" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NAME'); ?>" title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NAME'); ?>" />
                                        </div>
                                    </div>
                                    <?php echo $this->relatedContacts; ?>
                                    <div class="secretary-control-group">
                                        <input id="jform_subject_street" type="text" name="jform[subject][2]" value="<?php echo $hasSubject ? \Secretary\Utilities\Text::html($this->item->subject[2], false) : ""; ?>" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_STREET'); ?>" title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_STREET'); ?>" />
                                        <div class="secretary-documents-place">
                                            <input id="jform_subject_zip" type="text" name="jform[subject][3]" value="<?php echo $hasSubject ? \Secretary\Utilities\Text::html($this->item->subject[3], false) : ""; ?>" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_POSTCODE'); ?>" class="search-subject-zip" title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_POSTCODE'); ?>" />
                                            <input id="jform_subject_location" type="text" name="jform[subject][4]" value="<?php echo $hasSubject ? \Secretary\Utilities\Text::html($this->item->subject[4], false) : ""; ?>" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_LOCATION'); ?>" class="search-subject-location" title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_LOCATION'); ?>" />
                                        </div>
                                        <div class="secretary-documents-reach">
                                            <div class="secretary-input-prepend">
                                                <div class="secretary-add-on"><span class="fa fa-phone"></span></div>
                                                <input id="jform_subject_phone" type="text" name="jform[subject][5]" value="<?php echo $hasSubject ? \Secretary\Utilities\Text::html($this->item->subject[5], false) : ""; ?>" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PHONE'); ?>" title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PHONE'); ?>">
                                            </div>
                                            <div class="secretary-input-prepend">
                                                <div class="secretary-add-on"><span class="fa fa-envelope-o"></span></div>
                                                <input id="jform_subject_email" type="text" name="jform[subject][6]" value="<?php if (isset($this->item->subject[6]))
                                                {
                                                    echo \Secretary\Utilities\Text::html($this->item->subject[6], false);
                                                                                                                            } ?>" placeholder="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL'); ?>" title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL'); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <?php echo $this->form->getInput('subjectid'); ?>
                                <?php }
                                else
                                {
                                    ?>
                                    <h4 class="title"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECTS'); ?></h4>
                                    <?php
                                    foreach ($this->contactIds as $x => $id)
                                    {
                                        $contact = Secretary\Database::getQuery('subjects', $id, 'id', 'firstname,lastname', 'loadAssoc');
                                        
                                        if ($x > 0)
                                        {
                                            echo ', ';
                                        }
                                        echo \Secretary\Utilities\Text::html($contact['firstname'] . ' ' . $contact['lastname']);
                                    }
                                    ?>
                                    <input name="subject" type="hidden" value="[<?php echo implode(',', $this->contactIds); ?>]" />
                                <?php } ?>
                            </div>
                            <div class="secretary-col-5">
                                <div class="secretary-columns secretary-control-group">
                                    <div class="secretary-col-6">
                                        <?php echo $this->form->getLabel('created'); ?>
                                        <div class="secretary-field-control"><?php echo $this->form->getInput('created'); ?></div>
                                    </div>
                                    <div id="ajaxNumber" class="secretary-col-6" <?php if ($this->item->id)
                                    {
                                                                                echo 'data-id="' . $this->item->id . '"';
                                                                                 } ?> <?php if ($this->item->catid)
                                    {
                                                                                        echo 'data-catid="' . $this->item->catid . '"';
                                                                                 } ?>>
                                        <?php echo $this->form->getLabel('nr'); ?>
                                        <div class="secretary-field-control">
                                            <?php echo $this->form->getInput('nr'); ?>
                                            <div id="ajaxNumberResult"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="secretary-control-group">
                                    <div class="secretary-field-label"><?php echo $this->form->getLabel('title'); ?></div>
                                    <div class="secretary-field-control"><?php echo $this->form->getInput('title'); ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="secretary-documents-table-items <?php echo $taxSelection ?>">
                            <h4 class="title"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCTS'); ?></h4>
                            <div class="table-item-th">
                                <div class="table-item-th-handle"></div>
                                <div class="table-item-col-1">
                                    <div><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_QUANTITY'); ?></div>
                                    <div><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ENTITY'); ?></div>
                                </div>
                                <div class="table-item-col-pno"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_NO'); ?></div>
                                <div class="table-item-col-2"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT'); ?></div>
                                <div class="table-item-col-3"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EINZELPREIS'); ?></div>
                                <div class="table-item-col-4"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_STEUERSATZ'); ?></div>
                                <div class="table-item-col-5"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_GESAMTPREIS'); ?></div>
                                <div class="table-item-col-6"></div>
                            </div>
                            <div class="table-items-list dd">
                                <div class="dd-list"></div>
                            </div>
                            <div class="secretary-documents-table-bottom">
                                <span class="secretary-btn item-counter" id="item-add" counter="<?php echo $this->countParameters; ?>">
                                    <i class="fa fa-plus"></i>&nbsp;<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ENTRY_ADD_NEW_ROW'); ?>
                                </span>
                                <span class="secretary-btn item-counter" id="item-add-document" counter="<?php echo $this->countParameters; ?>"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ENTRY_ADD_NEW_ROW_DOCUMENT'); ?></span>
                            </div>
                        </div>
                        <?php echo $this->loadTemplate('details_footer'); ?>
                    </div>
                </div>
                <div class="secretary-tab-panel secretary-document-main" id="more">
                    <?php echo $this->loadTemplate('extended'); ?>
                </div>
                <?php if ($user->authorise('core.admin', 'com_secretary'))
                {
                    ?>
                    <div class="secretary-tab-panel secretary-document-main" id="permission">
                        <?php echo $this->form->getInput('rules'); ?>
                    </div>
                <?php } ?>
            </div>
            <?php echo $this->form->getInput('id'); ?>
            <input type="hidden" name="jform[createdEntry]" value="<?php echo $this->item->createdEntry; ?>" />
            <input type="hidden" name="catid" value="<?php echo $this->item->catid; ?>" id="catid" />
            <input type="hidden" name="task" value="" id="formtask" />
            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
        </div>
    </form>
</div>
