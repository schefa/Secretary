<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$extension = 'times';

$user = \Secretary\Joomla::getUser();

// Project
$projects = array();
$standardProject = Secretary\Database::getQuery('times',$this->item->projectID,'id','title','loadResult');

$status = Secretary\Database::getQuery('status',$this->item->state,'id','title','loadResult');
?>
<ul class="secretary-tabs" role="tablist">
    <li><a href="#home" role="tab" class="secretary-tab active"><?php echo \Joomla\CMS\Language\Text::_('JDETAILS', true); ?></a></li>
    <li><a href="#fields" role="tab" class="secretary-tab"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELDS', true); ?></a></li>
</ul>

<div class="secretary-tab-panels">

    <div class="secretary-tab-panel active" id="home">
    
        <div class="secretary-columns">
            <div class="secretary-col-9">
            
                <div class="secretary-columns">
                
                    <div class="secretary-col-6">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('title'); ?></div>
                        <div class="secretary-field-control"><?php echo \Secretary\Utilities\Text::html($this->item->title); ?></div>
                    </div>
                    <div class="secretary-col-3">
                        <div class="secretary-field-label"><label><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PROJECT'); ?></label></div>
                        <div class="secretary-field-control"><?php echo $standardProject; ?></div>
                    </div>
                    <div class="secretary-col-3">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('state'); ?></div>
                        <div class="secretary-field-control"><?php echo \Joomla\CMS\Language\Text::_($status); ?></div>
                    </div>
                    
                    <div class="secretary-col-12"><hr /></div>
                    
                    <div class="secretary-col-6">
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('startDate'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->item->startDate; ?></div>
                        </div>
                    </div>
                    <div class="secretary-col-6">
                        <div class="secretary-field">
                            <div class="secretary-field-label"><?php echo $this->form->getLabel('endDate'); ?></div>
                            <div class="secretary-field-control"><?php echo $this->item->endDate; ?></div>
                        </div>
                    </div>
                    
                    <div class="secretary-col-12">
                    <hr />
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('text'); ?></div>
                        <div class="secretary-field-control"><?php echo $this->item->text; ?></div>
                    </div>
                    
                </div>
                
            </div>
            <div class="secretary-col-3">
                <div>
                
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('upload'); ?></div>
                        <div class="secretary-field-control">
                        <?php if (!empty($this->item->upload))
                        {
                            $logoImage = Secretary\Database::getQuery('uploads', $this->item->upload, 'id', 'id,extension,itemID,business,title,folder');?>
                            <div class="upload-file">
                            <?php \Secretary\Helpers\Uploads::getUploadFile($logoImage, NULL, 200); ?>
                            </div>
                        <?php } ?>
						</div>
                    </div>
                    
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('contacts'); ?></div>
                        <div class="secretary-field-control">
						<?php if (!empty( $this->contacts))
						{
                            ?>
                        	<ul>
                            <?php foreach ( $this->contacts AS $idx => $contact)
                            {
								$subject = Secretary\Database::getQuery('subjects',$contact->id,'id','firstname,lastname'); ?>
								<li>
									<?php echo $subject->firstname.' '.$subject->lastname; ?>
                                </li>
							<?php } ?>
                            </ul>
						<?php } ?>
                        </div>
                    </div>
                    
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('calctime'); ?></div>
                        <div class="secretary-field-control">
						<?php echo \Secretary\Helpers\Times::secondsToWorktime($this->item->calctime); ?>
                        </div>
                    </div>
                    
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('totaltime'); ?></div>
                        <div class="secretary-field-control secretary-total-hours">
						<?php echo \Secretary\Helpers\Times::secondsToWorktime($this->item->totaltime); ?>
                        </div>
                    </div>
                    
                    <?php 
                    $userContact = Secretary\Database::getQuery('subjects',$user->id,'created_by','id');
					$teamMember = 0;
					
                    if ($contacts = json_decode($this->item->contacts))
                    {
						foreach ($contacts as $contact)
						{
							if (is_object($contact) && !empty($userContact) && $contact->id == $userContact->id)
							{
									$teamMember = $userContact->id;
							}
                        }
                    }
					
                    if ($teamMember > 0)
                    {
                        ?>
                                   
                    <div class="secretary-field"> 
                        <div class="secretary-margin-bottom projectTimer" data-item="<?php echo $this->item->id; ?>" data-project="<?php echo $this->item->projectID; ?>">
                            <a class="secretary-btn" <?php 
                            if ($this->projectTimer->action == "start")
                            {
                                echo 'style="display:none;"';
                            } ?>  data-task="start"><i class="fa fa-play"></i></a>
                            <a class="secretary-btn" <?php 
                            if ($this->projectTimer->action != 'start')
                            {
                                                    echo 'style="display:none;"';
                            } ?> data-task="stop"><i class="fa fa-pause"></i></a>
                        </div>
                    </div>
                                        <?php } ?>
                           
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('progress'); ?></div>
                                        
                        <?php if ($this->canDo->get('core.edit'))
                        {
                            ?>
                            <div class="secretary-control-group input-range">
                                <input type="range" min="0" max="100" value="<?php echo $this->item->progress; ?>" step="0.1" name="power" list="powers"> 
                                <div class="secretary-input-prepend">
                                    <input type="number" min="0" step="0.1" max="100" value="<?php echo $this->item->progress; ?>" class="input-range-value" />
                                    <div class="secretary-add-on">%</div>
                                </div>
                                <div class="input-range-save secretary-btn secretary-btn-small" data-id="<?php echo $this->item->id; ?>" data-extension="tasks" style="display:none;"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SAVE');?></div>
                            </div>
                        <?php }
                        else
                        {
                            ?>
                        <div class="secretary-field-control"><?php echo $this->item->progress; ?> %</div>
                        <?php }  ?>
                    </div>
                    
                </div>
            </div>
        </div>
    
    </div>
    
    <div class="secretary-tab-panel" id="fields">
    
        <div class="fields-items">
            <?php if (!empty($this->item->fields) && ($fields = json_decode($this->item->fields, true)))
            {
                ?>
                <?php foreach ($fields as $field)
                {
                    ?>
                    
                <div class="secretary-field">
                    <div class="secretary-field-label"><label><?php echo $field[1]; ?></label></div>
                    <div class="secretary-field-control"><?php echo $field[2]; ?></div>
                </div>
    
                <?php } ?>
            <?php } ?>
        </div>
        
    </div>
    
</div>
<input type="hidden" name="extension" value="task" />

<script>
(function($){
	$('.input-range input[type=range]').on('input', function () {
		$(this).trigger('change');
		$(this).change(function() {
			var value = $(this).val();
			$('.secretary-input-prepend input[type=number].input-range-value').val(value);
			$('.input-range-save').fadeIn().show();
		});
	});
	
	$('.input-range-save').click(function(){
		if($(this).is(':visible')) {
			$(this).addClass('ui-autocomplete-loading');
			var id = $(this).data('id');
			var extension = $(this).data('extension');
			var value = $('.input-range input[type=range]').val();
			$.ajax({
				url: "index.php?option=com_secretary&task=ajax.saveProgress&value=" + value + "&id=" + id + "&extension=" + extension + "&" + Joomla.getOptions('csrf.token') + "=1",
				type: 'get',
				success: function(response){
					$(this).removeClass('ui-autocomplete-loading');
					$('.input-range').append('<div class="input-range-save-message">'+response+'</div>').fadeIn();
				}
			});
			$(this).hide();
		}
	});
	
	$('.projectTimer a.secretary-btn').click(function() {
		$(this).parent().children().toggle();
		var itemID = $(this).parent().data("item");
		var projectID = $(this).parent().data("project");
		var task = $(this).data("task");
		$.ajax({
			url: "index.php?option=com_secretary&task=ajax.projectTimer&action=" + task + "&itemID=" + itemID + "&pid=" + projectID + "&" + Joomla.getOptions('csrf.token') + "=1",
			type: 'get',
			success: function(response){
				$('.secretary-total-hours').html(response).fadeIn();
			}
		});
	});
})(jQuery);
</script>