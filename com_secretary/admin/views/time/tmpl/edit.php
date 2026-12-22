<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
 
$template = (strpos($this->extension,"locations") === true) ? 'locations' : $this->extension;
$this->datafields	= \Secretary\Helpers\Items::makeFieldsReadyForList($this->item->fields);
$fields				= ($this->datafields && array_key_exists('fields', $this->datafields)) ? $this->datafields['fields'] : [];
?>

<div class="secretary-main-container">

<?php echo Secretary\HTML::_('datafields.item'); ?>

<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=time&layout=edit&id=' . (int) $this->item->id .'&extension='.$this->item->extension); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="adminForm">

<div class="secretary-main-area">
    <div class="secretary-toolbar secretary-edit-header">
        <div class="secretary-title">
            <span><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TIMES'); ?></span>
            <i class="fa fa-angle-right"></i>
            <?php if ($this->item->extension === 'tasks')
            {
                ?>
            <span><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PROJECT'); ?></span>
            <i class="fa fa-angle-right"></i>
            <?php } ?>
            <span><?php echo $this->title; ?></span>
        </div>
        <div class="secretary-edit-actions"><?php $this->addToolbar(); ?></div>
    </div>
    
    <?php echo $this->loadTemplate($template); ?>
    
    <?php echo $this->form->getInput('id'); ?>
    <?php echo $this->form->getInput('business'); ?>
	<?php echo $this->form->getInput('extension'); ?>
    <input type="hidden" value="<?php echo (int) ($this->item->catid ?? 0); ?>" name="catid" id="catid" />
    <input type="hidden" name="task" value="" />
    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
</div>

</form>
</div>

        
<script type="text/javascript">
<?php if (isset($fields))
{
    ?>
	var secretary_fields = [<?php echo $fields;?>];
<?php }
else
{
    ?>
	var secretary_fields = [];
<?php }?>
Secretary.printFields( secretary_fields );
</script>