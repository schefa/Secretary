<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$extension = 'times';

$user = \Secretary\Joomla::getUser();

$status = Secretary\Database::getQuery('status',$this->item->state,'id','title','loadResult');
$category = Secretary\Database::getQuery('folders',$this->item->catid,'id','title','loadResult');

// Document
if ($this->item->document_id > 0)
{
	$document = array();
	$object = Secretary\Database::getQuery('documents',$this->item->document_id);
	
    if (isset($object->catid) && $object->catid > 0)
    {
    	$object->category = Secretary\Database::getQuery('folders',$object->catid,'id','title','loadResult');
           \Secretary\Helpers\Documents::getDocumentsPrepareRow($document,$object);
    }
}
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
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('state'); ?></div>
                        <div class="secretary-field-control"><?php echo \Joomla\CMS\Language\Text::_($status); ?></div>
                    </div>
                    <div class="secretary-col-3">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('catid'); ?></div>
                        <div class="secretary-field-control"><?php echo \Joomla\CMS\Language\Text::_($category); ?></div>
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
                            <?php \Secretary\Helpers\Uploads::getUploadFile( $logoImage, NULL, 200); ?>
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
									<a href="index.php?option=com_secretary&view=subject&id=<?php echo $contact->id; ?>"><?php echo $subject->firstname.' '.$subject->lastname; ?></a>
                                </li>
							<?php } ?>
                            </ul>
						<?php } ?>
                        </div>
                    </div>
                    
                    <hr />
                    <h4><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_BUDGET'); ?></h4>
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('document_id'); ?></div>
                        <div class="secretary-field-control">
						<?php
                        if ($this->item->document_id > 0 && !empty($document))
                        {
                            echo '<a href="index.php?option=com_secretary&view=document&id='.$this->item->document_id .'">'
                                . $document['value'] .'</a>'
                                .  Secretary\Utilities\Number::getNumberFormat($document['total']) .' '.$document['currency'];
                        }
						?>
                        </div>
                    </div>
                    <div class="secretary-field">
                        <div class="secretary-field-label"><?php echo $this->form->getLabel('location_id'); ?></div>
                        <div class="secretary-field-control"><?php 
                        if ($this->item->location_id > 0)
                        {
                            echo '<a href="index.php?option=com_secretary&view=location&id='.$this->item->location_id .'">'
                                . Secretary\Database::getQuery('locations',$this->item->location_id,'id','title','loadResult') .'</a>';
                        }
                        ?>
						</div>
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
<input type="hidden" name="extension" value="time" />
