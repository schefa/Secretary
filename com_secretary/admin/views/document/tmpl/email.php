<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

\Joomla\CMS\HTML\HTMLHelper::_('behavior.formvalidator');
$app	= \Secretary\Joomla::getApplication();
$adminmail	= $app->getCfg('mailfrom');

$user = \Secretary\Joomla::getUser();

// As it is sent: plain text, its line breaks kept
$messageText = \Secretary\Helpers\Documents::emailText($this->item);

// The language files write umlauts as HTML entities
$noTemplate = html_entity_decode(\Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL_NOTEMPLATE'), ENT_QUOTES, 'UTF-8');

?>

<div class="secretary-modal-top">
    <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL'); ?></h3>
</div>
        
<?php
if (!empty($this->item->subject[6]))
{
	$emailed = (isset($this->item->message['emailed']) && $this->item->message['emailed'] > 0) ? (int) $this->item->message['emailed'] : '';
    ?>
<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=document&layout=edit&id=' . (int) $this->item->id); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="document-form" class="form-validate">

<div class="secretary-modal-content"> 
	
    <div class="secretary-columns">	
        
        <div class="secretary-col-9">
        <div class="secretary-field">	
            <div class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL_SUBJECT');?></div>
            <input id="jform_message_subject" class="secretary-input" type="text" name="jform[fields][message][subject]" value="<?php 
            if (isset($this->item->message['subject']))
            {
                echo htmlspecialchars($this->item->message['subject'], ENT_QUOTES, 'UTF-8');
            } ?>">
        </div>
        </div>
        
        <div class="secretary-col-3">
        <div class="secretary-field">
            <div class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL') .' '.\Joomla\CMS\Language\Text::_('COM_SECRETARY_TEMPLATE');?>&nbsp;<a href="index.php?option=com_secretary&view=templates&extension=documents" target="_blank"><i class="fa fa-external-link"></i></a></div>
            <div class="select-template select-arrow select-arrow-white select-large" data-document="<?php echo $this->item->id; ?>"><?php echo $this->emailtemplates;?></div>
        </div>
        </div>
        
    </div>
    
    <div class="secretary-field">	
        <div class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_MESSAGE');?></div>
        <textarea id="jform_message_text" class="secretary-input" rows="14" name="jform[fields][message][text]" placeholder="<?php echo htmlspecialchars($noTemplate, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($messageText, ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>
    
    <input type="hidden" name="jform[fields][message][id]" value="<?php if (isset($this->item->message['id']))
    {
        echo (int) $this->item->message['id'];
                                                                  } ?>" />
    
    <div class="secretary-field">	
        <div class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ATTACHMENT');?></div>
        <?php
        // Rendered when the e-mail is sent; the preview shows it as it is now.
        if (!empty(\Secretary\Helpers\Templates::getTemplate((int) $this->item->template)))
        {
            ?>
            <a class="secretary-btn" data-joomla-dialog='{"popupType": "iframe", "src": "<?php echo Secretary\Route::create('document', array('format' => 'pdf', 'id' => $this->item->id)); ?>"}'><img src="<?php echo SECRETARY_MEDIA_PATH; ?>/images/pdf-20.png" />&nbsp;<?php echo htmlspecialchars(\Secretary\Helpers\Documents::pdfFileName($this->item), ENT_QUOTES, 'UTF-8'); ?></a>
            <?php
        }
        else
        {
            echo '<div class="secretary-text-danger">' . \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL_NOTEMPLATE') . '</div>';
        }
		?>
    </div>
    
    <div class="secretary-message secretary-message-danger" style="display:none"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL_SAVE_CHANGES_FIRST');?></div>
    
    <div class="secretary-btn-submit">
    	<div data-table="documents" data-id="<?php echo $this->item->id; ?>" class="secretary-btn"><?php echo \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_SAVE_THIS', \Joomla\CMS\Language\Text::_('COM_SECRETARY_CHANGES'));?></div>
    </div>
      
</div>

<div class="secretary-modal-bottom">

    <div class="secretary-btn-group">
        
        <a class="secretary-btn secretary-btn-primary secretary-btn-email" onclick="Secretary.Ajax.call(this,'document.email',<?php echo $this->item->id; ?>);"><span class="fa fa-paper-plane"></span><?php echo \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_EMAIL_SEND_TO', \Secretary\Utilities\Text::html($this->item->subject[1] . ' (' . $this->item->subject[6] . ')')); ?></a>
        <?php 
        if (isset($this->item->message['emailed']) && $this->item->message['emailed'] > 0)
        {
            ?>
            <div class="secretary-btn">
                <?php
                $timeAgo = Secretary\Utilities\Time::elapse($this->item->message['emailed']);
                echo \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_EMAIL_SENT_ON',$timeAgo);
                ?>
            </div>
                <?php } ?>	
    </div>
    <input id="emailed" type="hidden" name="jform[fields][message][emailed]" value="<?php echo $emailed; ?>" />
    
    <div class="secretary-btn-group">
        <a class="secretary-btn secretary-btn-email" onclick="Secretary.Ajax.call(this,'document.testemail',<?php echo $this->item->id; ?>);"><?php echo \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_EMAIL_SEND_TO', $user->email); ?></a>
        
    </div>
    
</div>

	<input id="form-task" type="hidden" name="task" value="" />
	<?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
</form>

<script>
jQuery(document).ready(function($){
	
    $("form#document-form").on("keyup keydown keypress change blur", function() {
        if ($(this).val() != $.data(this, "lastvalue")) {
			$('.secretary-container .secretary-message').show();
			$('.secretary-btn-email').hide();
        }
        $.data(this, "lastvalue", $(this).val());
    });
	
	$('.secretary-btn-submit .secretary-btn').bind('click', function (event) {
		event.preventDefault();
		$(this).addClass('ui-autocomplete-loading');
		var form = $(this).parents('form:first');
		var formTask = form.children('#form-task');
		formTask.val('ajax.update');
		var container = $(this);
		var table	= $(this).data('table');
		var id		= $(this).data('id');
		$.ajax({
			type: 'POST',
			url:  "index.php?option=com_secretary&task=ajax.update&table=" + table + "&id=" + id,
			data: form.serialize(),
			success: function (response) {
				container.removeClass('ui-autocomplete-loading');
				container.append('<div class="input-range-save-message">'+ response + '</div>');
				formTask.val('');
            }
		});
		showEmailButtons();
	});
	
	showEmailButtons = function() {
		$('.secretary-container .secretary-message').hide();
		$('.secretary-btn-email').show();
	}

	// Loads the template
	$('.select-template select').change(function(){
		var id = $(this).val();
		var docid = $(this).parents('.select-template').data('document');
		$.getJSON(
			"index.php?option=com_secretary&task=ajax.load&table=templates&id="+ id +"&document_id="+ docid ,
			function(data){
				if( data != null ) {
					$('#jform_message_subject').val(data.title);
					$('#jform_message_text').val(data.text);
				} else {
					$('#jform_message_subject').val('');
					$('#jform_message_text').val('');
				}
			}
		);
	});
	
});
</script>


<?php }
else
{
    echo '<div class="secretary-modal-content">'. \Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE') . ' ' . \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL') .'</div>'; } ?>

    