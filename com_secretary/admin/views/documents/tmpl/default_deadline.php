<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
?>

<div class="secretary-main-area deadline-module">

    <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DEADLINE_EXCEEDED'); ?></h3>

    <div class="secretary-responsive">
    <table class="secretary-table">
    	<thead>
            <tr>
                <th class='secretary-text-center'>
                <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NR'); ?>
                </th>
                <th>
                </th>
                <th>
                <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DEADLINE'); ?>
                </th>
                <th>
                <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DATE') ." / ". $this->report['alias'] ; ?>
                </th> 
                <th>
                <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECT'); ?>
                </th>
                <th class='secretary-text-end'>
                <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PAIDAMOUNT'); ?>
                </th>
                <th class='secretary-text-end'>
                <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOTAL'); ?>
                </th>
                <th width="1%" class="secretary-nowrap secretary-text-center">
                <?php echo \Joomla\CMS\Language\Text::_('JSTATUS'); ?>
                </th>
                <th class="secretary-deadline-td"></th>
            </tr>
        </thead>
        <tbody>
    	
    	<?php foreach ($this->itemsExpired as $i => $item)
        {
            ?>
    
            <?php $item->category_title = empty($item->category_title) ? \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT') : \Joomla\CMS\Language\Text::_($item->category_title); ?>
        <tr class="row<?php echo $i % 2 ; ?>">
            
            <td class="secretary-text-center">
                <?php if ( !empty($item->nr))
                {
                    ?>
                    <?php echo $item->nr; ?>
                <?php }
                elseif ( empty($item->nr))
                {
                    ?>
                    <?php echo " - "; ?>
                <?php } ?>
            </td>
            
            <td>
            
            <?php if (COM_SECRETARY_PDF && $item->template > 0)
            {
                ?>
                <?php $href = Secretary\Route::create('document', array('id' => $item->id, 'format' => 'pdf')); ?>
                <a class="printpdf" data-joomla-dialog='{"popupType": "iframe", "src": "<?php echo $href; ?>"}' title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PDF_PREVIEW') ; ?>"><img src="<?php echo SECRETARY_MEDIA_PATH; ?>/images/pdf-20.png" /></a>
            <?php } ?>

            <?php if ($item->template > 0)
            {
                ?>
                <?php $href = Secretary\Route::create('document', array('id' => $item->id, 'layout' => 'preview', 'tmpl' => 'component')); ?>
                <a title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PREVIEW'); ?>" class="printpdf" data-joomla-dialog='{"popupType": "iframe", "src": "<?php echo $href; ?>"}'><img src="<?php echo SECRETARY_MEDIA_PATH; ?>/images/document_print_preview-20.png" /></a>
            <?php } ?>

            </td>
            
            <td class="secretary-nowrap"><?php echo $item->deadline; ?>
            </td>
            
            <td>
            
            <?php $created = '<br/>'.  \Joomla\CMS\Language\Text::_('COM_SECRETARY_CREATED') .' '. date('H:i:s d.m.Y', $item->createdEntry); ?>
            
            <?php if ($item->canEdit)
            {
                ?>
                <a title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CLICK_TO_EDIT'). $created; ?>"  href="<?php echo Secretary\Route::create(false, array('task'=> 'document.edit', 'id' => (int) $item->id, 'catid' => (int) $item->catid)); ?>">
                <span class="secretary-nowrap"><?php echo $item->created; ?></span> / <?php echo $item->category_title; ?></a>
            <?php }
            else
            {
                ?>
                <span class="secretary-nowrap"><?php echo $item->created; ?></span> / <?php echo $item->category_title; ?>
            <?php } ?>
            
            </td>
            
            <td><?php echo $item->contact_name; ?></td>
            
            <td class="secretary-text-end secretary-nowrap">
                <span class="paid-amount"><?php echo Secretary\Utilities\Number::getNumberFormat($item->paid,$item->currencySymbol); ?></span>
            </td>
            <td class="secretary-text-end secretary-nowrap">
                <span class="total-amount"><?php echo Secretary\Utilities\Number::getNumberFormat($item->total,$item->currencySymbol); ?></span>
            </td>

            <td class="secretary-text-center">
                <?php $state = array('title' => $item->status_title,'class' => $item->class,'description' => $item->tooltip,'icon' => $item->icon ); ?>
                <?php echo Secretary\HTML::_('status.state', $item, $i, 'documents', $item->canChange, $state ); ?>
            </td>

            <td class="secretary-text-center secretary-deadline-td">
                <?php if ($item->canChange)
                {
                    echo '<a href="index.php?option=com_secretary&task=documents.acquit&cid='.$item->id.'&catid='.$item->catid.'&'.\Joomla\CMS\Session\Session::getFormToken().'=1" class="secretary-deadline-status" title="'.\Joomla\CMS\Language\Text::_('COM_SECRETARY_PAIDUP_DESC').'">'. \Joomla\CMS\Language\Text::_('COM_SECRETARY_PAIDUP') .'</a>';
                }
                ?>	
            </td>
            
        </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
    
</div>           