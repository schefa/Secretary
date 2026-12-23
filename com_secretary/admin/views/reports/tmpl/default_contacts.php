<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die; 
?>    
<div class="secretary-bar secretary-charts-toolbar">
    <div class="item-stats">
        <div class="subitem">
            <label class="secretary-field-label"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOTAL');?></label>
            <div class="secretary-field-control">
                <strong><?php echo $this->contacts['total']; ?></strong>
            </div>
        </div>
    </div>
    <div class="item-stats">
        <?php $keys = array_keys($this->contacts['genders']['labels']);
         
        foreach ($keys as $x)
        {
            ?>
            <div class="subitem">
                <label class="secretary-field-label"><?php echo $this->contacts['genders']['labels'][$x];?></label>
                <div class="secretary-field-control">
                    <strong><?php echo $this->contacts['genders']['series'][$x]; ?></strong>
                </div>
            </div>
        <?php } ?>
    </div>
    
    <div class="item-stats">
        <?php $keys = array_keys($this->contacts['categories']['labels']);
         
        foreach ($keys as $x)
        {
            ?>
            <div class="subitem">
                <label class="secretary-field-label"><?php echo $this->contacts['categories']['labels'][$x];?></label>
                <div class="secretary-field-control">
                    <strong><?php echo $this->contacts['categories']['series'][$x]; ?></strong>
                </div>
            </div>
        <?php } ?>
    </div>
    
    
    <div class="item-stats secretary-push-end">
        <div class="select-arrow select-arrow-white">
        <select class="secretary-input" name="filter_cont_state">
            <option value=""><?php echo \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_FILTER_SELECT_LABEL_ALL',  \Joomla\CMS\Language\Text::_('COM_SECRETARY_STATUS')); ?></option>
            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $this->contStates, 'value', 'text', $this->state->get('filter.contstate'), true);?>
        </select> 
        </div> 
    </div>

</div>

    
<?php if ($this->contacts['total'] > 0)
{
    ?>
<h3><?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_CHARTS_NEW_CONTACTS");?></h3>
<div id="secretary-chart-contacts-growth" class="secretary-charts" style="width:100%;"></div>
<hr>
<div class="secretary-columns">
    <div class="secretary-col-4">
	<h3><?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_ANREDE");?></h3>
    <div id="secretary-chart-contacts-genders" class="secretary-charts"></div>
    </div>
    <div class="secretary-col-4">
	<h3><?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_CATEGORIES_SUBJECTS");?></h3>
    <div id="secretary-chart-contacts-categories" class="secretary-charts"></div>
    </div>
    <div class="secretary-col-4">
	<h3><?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_LOCATION");?></h3>
    <div id="secretary-chart-contacts-locations" class="secretary-charts"></div>
    </div>
</div>
      
    <script>
        new Secretary.Charts( 'bars', {
             id : 'secretary-chart-contacts-growth',
             labels : <?php 
                $newContactsLabels = array_values($this->contacts['growth']['labels']); 
                echo json_encode($newContactsLabels); ?>,
             series : <?php
                $newContactsSeries = array_values($this->contacts['growth']['series']);
                echo json_encode($newContactsSeries); ?> ,
        });

        new Secretary.Charts( 'pie', {
            id : 'secretary-chart-contacts-genders',
            labels : <?php echo json_encode(array_values($this->contacts['genders']['labels'])); ?>,
            series : <?php echo json_encode(array_values($this->contacts['genders']["series"])); ?> ,
            classes : <?php echo json_encode(array_values($this->contacts['genders']["classes"])); ?> ,
			width : "200px",
		});
        new Secretary.Charts( 'pie', {
            id : 'secretary-chart-contacts-categories',
            labels : <?php echo json_encode(array_values($this->contacts['categories']['labels'])); ?>,
            series : <?php echo json_encode(array_values($this->contacts['categories']["series"])); ?> ,
            classes : <?php echo json_encode(array_values($this->contacts['categories']["classes"])); ?> ,
			width : "200px",
		});
        new Secretary.Charts( 'pie', {
            id : 'secretary-chart-contacts-locations',
            labels : <?php echo json_encode(array_values($this->contacts['location']['labels'])); ?>,
            series : <?php echo json_encode(array_values($this->contacts['location']["series"])); ?> ,
            classes : <?php echo json_encode(array_values($this->contacts['location']["classes"])); ?> ,
			width : "200px",
		});

    </script>
<?php } ?>
