<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

\Joomla\CMS\Form\FormHelper::addFieldPath(SECRETARY_ADMIN_PATH.'/models/fields');
$sections = \Joomla\CMS\Form\FormHelper::loadFieldType('SecretarySections', false);

// Not a choice: a new file belongs to the active business, a stored one keeps its own
$business = \Secretary\Utilities::cleaner((string) \Secretary\Database::getQuery('businesses', (int) $this->item->business, 'id', 'title', 'loadResult'), true);

?>

<?php if (!empty($this->item->id))
{
    ?>
	<div class="upload-file">
		<?php \Secretary\Helpers\Uploads::getUploadFile($this->item,'',480); ?>
        <input type="hidden" value="<?php echo $this->title; ?>" name="jform[upload_title]" id="jform_upload_title" />
	</div>
<?php }
else
{
    ?>
    <div class="upload-fileupload"><input type="file" name="jform[upload]" id="jform_upload" /></div>	
    <div class="upload-allowedsize"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT_SIZE_ALLOWED') .' '. \Secretary\Utilities\Number::human_filesize($this->state->params->get('documentSize')) . 'B'; ?></div>
<?php } ?>

<hr />

<div class="secretary-field">
    <div class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUSINESS'); ?></div>
    <div class="secretary-field-control"><?php echo $this->escape($business); ?></div>
</div>
<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('extension'); ?></div>
    <div class="secretary-field-control">
	<?php
	if (isset($this->item->extension))
	{
		echo $this->escape($sections->getModuleName($this->item->extension));
	}
    else
    {
		echo $this->form->getInput('extension');
    }
	?>
    </div>
</div>
<?php if (!empty($this->item->id))
{
    // A new file here belongs to no record: a record's own form attaches one
    ?>
<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('itemID'); ?></div>
    <div class="secretary-field-control"><?php echo (int) $this->item->itemID; ?></div>
</div>
<?php } ?>
<div class="secretary-field">
    <div class="secretary-field-label"><?php echo $this->form->getLabel('description'); ?></div>
    <div class="secretary-field-control"><?php echo $this->form->getInput('description'); ?></div>
</div>
