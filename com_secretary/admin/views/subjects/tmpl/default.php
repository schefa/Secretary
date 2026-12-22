<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$user	= Secretary\Joomla::getUser();

$listOrder	= $this->state->get('list.ordering');
$listDirn	= $this->state->get('list.direction');

$category	= (!empty($this->catid)) ? '&catid='.$this->catid : '';

// The group and the letter, which the postcode links keep
$listFilters = array_filter(array('catid' => (string) $this->catid, 'letter' => Secretary\Navigation::activeLetter()), 'strlen');

// Each column aligned by what it holds, not by the first contact's value:
// the id is a number, a postcode is text like the street
$alignColumn = function ($column) {
    return ($column === 'id') ? 'right' : 'left';
};

$foldersLink = $user->authorise('core.show','com_secretary.folder');

?>

<div class="secretary-main-container">
<form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=subjects'. $category); ?>" method="post" name="adminForm" id="adminForm">
    
<div class="fullwidth">

	<?php echo \Secretary\Helpers\Access::getAccessMissingMsg($this->view); ?>
    
    <div class="secretary-main-container-left">
        <div class="secretary-main-area">
    
        <div class="fullwidth">
            <div class="pull-left">
                <h2 class="documents-title">
                    <span class="documents-title-first">
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECTS'); ?></span>
                    <span class="documents-title-second">
                    <?php if ($foldersLink)
                    {
                        ?>
                    <a href="<?php echo Secretary\Route::create('folders', array('extension'=>'subjects')); ?>"><?php } ?>
                    <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_CATEGORIES'); ?>
                    <?php 
                    if ($foldersLink)
                    {
                        ?></a><?php } ?>
                    </span>
                </h2>
            </div>
            <div class="pull-right">
                <div class="secretary-search btn-group">
                    <input type="text" class="form-control filter_search_subject" name="filter_search" id="filter_search" placeholder="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER'); ?>" value="<?php echo $this->escape($this->state->get('filter.search')); ?>" title="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER'); ?>" />
                    <button class="btn btn-default hasTooltip" type="submit" title="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER_SUBMIT'); ?>"><i class="fa fa-search"></i></button>
                    <button class="btn btn-default hasTooltip" type="button" title="<?php echo \Joomla\CMS\Language\Text::_('JSEARCH_FILTER_CLEAR'); ?>" onclick="document.getElementById('filter_search').value='';this.form.submit();"><i class="fa fa-remove"></i></button>
                </div>
            </div>
        </div>
        
        <hr class="fullwidth" />
        
        <div class="fullwidth secretary-toolbar">
            <div class="select-arrow select-arrow-toolbar">
                <select id="subjects_category">
                    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $this->folders, 'id', 'title', $this->catid, true);?>
                </select>
            </div>
            <?php $this->addToolbar(); ?>
        </div>
        
        <?php
        $showMap = $this->state->params->get('gMapsContacts', 0);
        
        if (!empty($this->items[0]) && isset($showMap) && ($showMap == 1))
        {
            echo Secretary\HTML::_('maps.show', $this->items, 'contacts');
        }
        ?>
        
        <div class="fullwidth btn-toolbar">
        <?php echo Secretary\Navigation::displayAlphabeticalToolbar($this->view, array('catid' => $this->catid, 'zip' => $this->zip, 'nozip' => $this->withoutZip ? 1 : '')); ?>   
        </div>
          
        <?php if (empty($this->items))
        {
            ?>
            <div class="alert alert-no-items"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_NO_MATCHING_RESULTS'); ?></div>
        <?php }
        else
        {
            ?>

		<div class="chk_items_container" id="subjects-columns" style="display:none;">
            <div class="fullwidth">
            <?php 
            foreach ($this->selectedColumns as $key => $value)
            {
                $str = '<div class="chk_item"><input id="chk_'.ucfirst($key).'" type="checkbox" name="chk_group[]" value="'.$key .'" ';
                
                if ($value)
                {
                	$str .= " checked";
                }
                $str .= ' /><label for="chk_'. ucfirst($key) . '">'. \Joomla\CMS\Language\Text::_('COM_SECRETARY_'.ucfirst($key)).'</label></div>';
                echo $str;
            }
            ?></div>
            <button type="button" class="btn btn-primary" onclick="Joomla.submitbutton('subjects.applyColumns')"><?php echo \Joomla\CMS\Language\Text::_("COM_SECRETARY_SAVE")?></button>
        </div>
        
        <div class="secretary-responsive">
        <table class="table table-hover" id="documentsList">
            <thead>
                <tr>
                	<th colspan="<?php echo 4; ?>">
                	<button type="button" class="custom-columns-btn btn btn-link" aria-expanded="false" aria-controls="subjects-columns"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_COLUMNS_ADAPT')?></button>
                	</th>
                	<th colspan="<?php echo count($this->acceptedColumns ?? []); ?>"></th>
                </tr>
                <tr>
                    <th width="1%" class="hidden-phone">
                    <?php echo Secretary\HTML::_('status.checkall'); ?><span class="lbl"></span>
                    </th>
                    <th width="1%" class="nowrap center">
                        <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort','JSTATUS','a.state',$listDirn,$listOrder); ?>
                    </th>
                    <th></th>
                    <th class='left'>
                        <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort','COM_SECRETARY_SUBJECT_NAME','a.lastname',$listDirn,$listOrder); ?>
                    </th>
                    <?php 
                    foreach ($this->acceptedColumns as $key => $value)
                    {
                        $css = $alignColumn($key);
                        ?>
                    	<th class='nowrap <?php echo  $css ?>' >
                    		<?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.sort',  'COM_SECRETARY_'.$key, 'a.'.$key, $listDirn, $listOrder); ?>
                    	</th>
                        <?php   
                    }
                    ?>
                </tr>
            </thead> 
            <tbody>
                    <?php foreach ($this->items as $i => $item)
                    {
                        ?>
            
                <tr class="row<?php echo $i % 2; ?>">
                
                    <td class="center hidden-phone">
                        <?php echo \Joomla\CMS\HTML\HTMLHelper::_('grid.id', $i, $item->id); ?>
                        <span class="lbl"></span>
                    </td>
                    
                    <td class="center">
                        <?php $state = array('title' => $item->status_title,'class' => $item->class,'description' => $item->tooltip,'icon' => $item->icon ); ?>
                        <?php echo Secretary\HTML::_('status.state', $item, $i, 'subjects', $item->canChange, $state ); ?>
                    </td>
                    
                    <td>
                    <a class="hasTooltip" data-original-title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SHOW'); ?>" title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SHOW'); ?>"  href="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=subject&id='.(int) $item->id); ?>"><i class="fa fa-newspaper-o"></i></a>
            
                        <?php if (COM_SECRETARY_PDF && $item->template > 0)
                        {
                            ?>
                            <?php $href = Secretary\Route::create('subject', array('id' => $item->id, 'format' => 'pdf')); ?>
                        <a class="hasTooltip printpdf" data-joomla-dialog='{"popupType": "iframe", "src": "<?php echo $href; ?>"}' data-original-title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PDF_PREVIEW') ; ?>"><img src="<?php echo SECRETARY_MEDIA_PATH; ?>/images/pdf-20.png" /></a>
                    <?php } ?>
                    </td>
                    
                    <td>
                        <?php if ($item->checked_out)
                        {
                            ?>
                            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('jgrid.checkedout', $i, $item->editor, $item->checked_out_time, 'subjects.', $item->canCheckin); ?>
                    <?php } ?>
                    
                        <?php
                        $name = \Secretary\Utilities\Text::html($item->lastname);

                        if ($item->canEdit && !$item->checked_out)
                        {
                            $editTitle = \Joomla\CMS\Language\Text::_('COM_SECRETARY_CLICK_TO_EDIT');
                            $name = '<a class="hasTooltip" data-original-title="' . $editTitle . '" title="' . $editTitle . '" href="'
                                . \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&task=subject.edit&id=' . (int) $item->id) . '">' . $name . '</a>';
                        }

                        // The comma right after the last name, with no space before it
                        if (!empty($item->firstname))
                        {
                            $name .= ', ' . \Secretary\Utilities\Text::html($item->firstname);
                        }

                        echo $name;
                        ?>

                        <?php if (!empty($item->upload))
                        {
                            ?>
                        <a class="hasTooltip" data-joomla-dialog='{"popupType": "iframe", "src": "<?php echo "index.php?option=com_secretary&task=item.openFile&id=".$item->upload; ?>"}' data-original-title="<?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT_DESC'); ?>"><i class="fa fa-paperclip"></i></a>
                    <?php } ?>
					</td>

                        <?php foreach ($this->acceptedColumns as $key => $value)
                        {
                            ?>
                    	<td class="<?php echo $alignColumn($key); ?>">
                            <?php
                            if (isset($item->$key))
                            {
                                if (is_float($item->$key))
                                {
                                    echo Secretary\Utilities\Number::transformAmount($item->$key, 'get', $currency, '&mdash;');
                                }
                                else
                                {
                                    echo ($key === 'category') ? \Joomla\CMS\Language\Text::_($item->$key) : \Secretary\Utilities\Text::html($item->$key);
                                }
                            }
                            ?>
                    	</td>
                    <?php } ?>

                </tr>
                <?php } ?>
                
            </tbody>
            
        </table>
        </div>
        <div class="secretary-list-footer">
            <?php echo $this->pagination->getListFooter(); ?>
        </div>
        <?php }?>
        </div>
    </div>
    
    <div class="secretary-main-container-right">
    
        <div class="row-fluid">
        	<div class="select-arrow">
                <select id="filter_published" class="filter_category" onchange="this.form.submit()" name="filter_published">
                    <option value=""><?php echo \Joomla\CMS\Language\Text::_('JOPTION_SELECT_PUBLISHED'); ?></option>
                    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $this->states, 'value', 'text', $this->state->get('filter.state'), true);?>
                </select>
        	</div>
        	<div class="select-arrow">
                <select name="sortTable" id="sortTable" class="" onchange="Joomla.orderTable()">
                <option value=""><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SORT_BY');?></option>
                <?php echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $this->getSortFields(), 'value', 'text', $listOrder);?>
                </select>
        	</div>
        	<div class="select-arrow">
        	
        		<select name="filter_order_Dir" onchange="this.form.submit()" >
                <option <?php if ($listDirn === 'asc')
                {
                    echo 'selected="selected"'; } ?> value="asc"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_ASCENDING') ?></option>
                <option <?php 
                if ($listDirn === 'desc')
                {
                    echo 'selected="selected"'; } ?> value="desc"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DESCENDING') ?></option>
                </select>
                
        	</div>
        	<div class="select-arrow">
        	<?php echo $this->pagination->getLimitBox(); ?>
        	</div>
    	</div>
    
        <hr class="secretary-main-area-right-hr" />
        
        <?php
        $stats = $this->postcodeStats;

        // The chosen postcode is marked, and a click on it again shows every
        // contact; one the summary does not list (it lists the most frequent)
        // is shown on top of it.
        $zip        = (string) $this->zip;
        $listed     = in_array($zip, array_map('strval', array_column($stats['postcodes'], 'zip')), true);
        $filterLink = function ($chosen, array $filter, $text) use ($listFilters)
        {
            if ($chosen)
            {
                return '<a href="' . $this->escape(Secretary\Route::create('subjects', $listFilters)) . '" aria-current="true" title="'
                    . $this->escape(\Joomla\CMS\Language\Text::_('COM_SECRETARY_RESET_FILTER')) . '">' . $text . '</a>';
            }

            return '<a href="' . $this->escape(Secretary\Route::create('subjects', $listFilters + $filter)) . '">' . $text . '</a>';
        };

        if (!empty($stats['postcodes']) || $stats['other'] > 0 || $stats['without'] > 0 || $zip !== '')
        {
            ?>
        <ul class="secretary-list-group secretary-filter-list">
            <?php if ($zip !== '' && !$listed)
            {
                ?>
                <li class="fullwidth active">
                    <?php echo $filterLink(true, array(), \Secretary\Utilities\Text::html($zip)); ?>
                </li>
            <?php } ?>
            <?php
            foreach ($stats['postcodes'] as $postcode)
            {
                $chosen = ($zip !== '' && (string) $postcode->zip === $zip);
                ?>
                <li class="fullwidth<?php echo $chosen ? ' active' : ''; ?>">
                    <?php echo $filterLink($chosen, array('zip' => rawurlencode($postcode->zip)), \Secretary\Utilities\Text::html($postcode->zip)); ?>
                	<span class="text"><?php echo \Secretary\Utilities\Text::html($postcode->location); ?></span>
                    <span class="badge"><?php echo (int) $postcode->total ?></span>
                </li>
            <?php } ?>
            <?php 
            if ($stats['other'] > 0)
            {
                ?>
                <li class="fullwidth">
                    <span><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECTS_OTHER_ZIPS'); ?></span>
                    <span class="badge"><?php echo (int) $stats['other'] ?></span>
                </li>
                        <?php } ?>
            <?php 
            if ($stats['without'] > 0)
            {
                ?>
                <li class="fullwidth<?php echo $this->withoutZip ? ' active' : ''; ?>">
                    <?php echo $filterLink($this->withoutZip, array('nozip' => 1), \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECTS_WITHOUT_ZIP')); ?>
                    <span class="badge"><?php echo (int) $stats['without'] ?></span>
                </li>
                        <?php } ?>
            </ul>
        <?php } ?>
    </div>
    
    <?php echo $this->loadTemplate('batch'); ?>
    
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />
    <input type="hidden" name="catid" value="<?php echo $this->catid; ?>" id="subjects_catID" />
    <input type="hidden" name="zip" value="<?php echo $this->escape($this->zip); ?>" />
    <input type="hidden" name="nozip" value="<?php echo $this->withoutZip ? 1 : 0; ?>" />
    <input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" /> 
    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
    
    </div>
    
</form>

<script type="text/javascript">
jQuery( document ).ready(function( $ ) {
	// Autocomplete
	$( ".filter_search_subject" ).autocomplete({
			source: 'index.php?option=com_secretary&task=ajax.search&section=subjects', 
			minLength:2,
			open: function(event, ui) {
				$(".ui-autocomplete").css("z-index", 1000);
			},
			select: function( event, ui ) {
				$( this ).val( ui.item.value );
				$('#adminForm').submit();
			}
		}).autocomplete( "instance" )._renderItem = function( ul, item ) {
			return Secretary.Helpers.suggestion( ul, item.value, [ Secretary.Helpers.address( item ) ] );
		};
});
</script>

</div>