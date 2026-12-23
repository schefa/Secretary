<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

\Joomla\CMS\Form\FormHelper::addFieldPath(SECRETARY_ADMIN_PATH.'/models/fields');

class SecretaryViewSubjects extends \Joomla\CMS\MVC\View\HtmlView
{
	protected $items;
	protected $pagination;
	protected $state;
	protected $postcodeStats = array('postcodes' => array(), 'other' => 0, 'without' => 0);
	
	/**
	 * Method to display the View
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\View\HtmlView::display()
	 */
	public function display($tpl = null)
	{
	    $app			= Secretary\Joomla::getApplication();
		$this->view		= $app->input->getCmd('view');
		$this->zip		= $app->input->getVar('zip');
		$this->withoutZip	= $app->input->getBool('nozip');
		$this->catid	= $app->input->getInt('catid');
		
		$this->canDo	= \Secretary\Helpers\Access::getActions($this->view);

		$this->selectedColumns = Secretary\Session::getColumns('contacts_columns',\Secretary\Helpers\Subjects::$selectedColumns);
        $this->acceptedColumns = array_filter($this->selectedColumns, function($val){ 
            return ($val === true); });
		
		$this->state		= $this->get('State');
		$this->items		= $this->get('Items');
		$this->pagination	= $this->get('Pagination');

		// The postcode summary beside the list (no layout asked for, see
		// controller.php); the dialogs have none
		if (in_array($this->getLayout(), array('', 'default'), true))
		{
			$this->postcodeStats = $this->get('StatsLocation');
		}

		if ( !$this->canDo->get('core.show'))
		{
		    echo '<div class="secretary-message secretary-message-danger">'. \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR').'</div>'; return false;
		}
		
		// Check for errors.
		if (count(($errors = $this->get('Errors')) ?? []))
		{
			$app->enqueueMessage( implode("\n", $errors) , 'error');
			
            return false;
		}
		
		$this->states		= \Joomla\CMS\Form\FormHelper::loadFieldType('Secretarystatus', false)->getOptions( $this->view );
		$this->folders		= \Joomla\CMS\Form\FormHelper::loadFieldType('Categories', false)->getCategories( $this->view );
		$this->templates	= \Joomla\CMS\Form\FormHelper::loadFieldType('Templates', false)->getOptions(array( $this->view ));
		$this->getJS();
		
		parent::display($tpl);
	} 
	
	/**
	 * Method to create the Toolbar
	 */
	protected function addToolbar()
	{
		$html	= array();

		if ($this->canDo->get('core.create'))
		{
			$addEventText = \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECT');
			$html[] = Secretary\Navigation::ToolbarItem('subject.add', \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_NEW_ENTRY_TOOLBAR',$addEventText), false, 'secretary-btn-primary');
		
			if ($this->canDo->get('core.edit'))
			{
				$html[] = '<button type="button" class="secretary-btn" onclick="Joomla.submitbutton(\'subjects.importUsers\')" title="'.\Joomla\CMS\Language\Text::_("COM_SECRETARY_SUBJECTS_IMPORT_DESC").'">
		<span class="fa fa-arrow-circle-o-down"></span>'. \Joomla\CMS\Language\Text::_("COM_SECRETARY_SUBJECTS_IMPORT") . '</button>';
			}
			 
			if ($this->canDo->get('core.edit'))
			{
			    $title = \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_CREATE_THIS', \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT'));
			    $html[] = Secretary\Navigation::ToolbarItem('subjects.addDocuments',  $title, true, 'hidden-toolbar-btn', 'fa-file');
			}
		}

		// The positions of the selected contacts on the map, looked up anew
		// with the map service of the settings; the controller asks for the
		// right to edit each of them
		if ($this->state->params->get('gMapsContacts', 0) == 1
			&& \Secretary\Helpers\Locations::mapProvider() !== \Secretary\Helpers\Locations::MAP_NONE
			&& ($this->canDo->get('core.edit') || $this->canDo->get('core.edit.own')))
		{
			$html[] = Secretary\Navigation::ToolbarItem('subjects.locate', 'COM_SECRETARY_SUBJECTS_LOCATE', true, 'hidden-toolbar-btn', 'fa-map-marker');
		}

		// Batch button
		if (isset($this->items[0]) && $this->canDo->get('core.edit') && $this->canDo->get('core.edit.state'))
		{
			$title = \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOOLBAR_BATCH');
			$html[] = "<button data-joomla-dialog='{\"popupType\": \"inline\", \"src\": \"#secretary-batch-dialog\"}' type=\"button\" class=\"secretary-btn secretary-btn-small hidden-toolbar-btn\"><span class=\"fa fa-database\" title=\"". $title ."\"></span>". $title ."</button>";
		}
		
		if ($this->canDo->get('core.edit.state'))
		{
            if ($this->canDo->get('core.delete'))
			{
				$html[] = Secretary\Navigation::ToolbarItem('subjects.delete', 'COM_SECRETARY_TOOLBAR_DELETE', true, 'hidden-toolbar-btn', 'fa-trash');
			}
            
            if (isset($this->items[0]->checked_out))
			{
				$html[] = Secretary\Navigation::ToolbarItem('subjects.checkin', 'COM_SECRETARY_TOOLBAR_CHECKIN', true, 'hidden-toolbar-btn', 'fa-refresh');
            }
		}
		
        if (!empty($html))
		{
			array_unshift($html, '<div class="select-arrow-toolbar-next">&#10095;</div>');
		}
		
		echo implode("\n", $html);
	}
     
	protected function getJS()
	{
		$document = \Joomla\CMS\Factory::getDocument();
		
		$document->addScriptDeclaration('
		
			jQuery(document).ready(function($){
				$("#subjects_category").change(function(){
					var value = $(this).val();
					$("#subjects_catID").val(value);
					$("form").get(0).setAttribute("action", "index.php?option=com_secretary&view=subjects&catid="+value); 
					document.adminForm.submit();
				});
			});
		
			Joomla.orderTable = function() {
				table = document.getElementById("sortTable");
				direction = document.getElementById("directionTable");
				order = table.options[table.selectedIndex].value;
				if (order != "'. $this->state->get('list.ordering') .'") {
					dirn = "asc";
				} else {
					dirn = direction.options[direction.selectedIndex].value;
				}
				Joomla.tableOrdering(order, dirn, "");
			}
		');
	}

	protected function getSortFields()
	{
	    $fields = array(
	        'a.firstname' => \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIRSTNAME'),
	        'a.lastname' => \Joomla\CMS\Language\Text::_('COM_SECRETARY_NACHNAME'),
	    );
	    
        foreach ($this->acceptedColumns as $key => $t)
		{
	        $fields['a.'.$key] = \Joomla\CMS\Language\Text::_('COM_SECRETARY_'.$key);
	    } 
	    
        return $fields;
	}
	
}
