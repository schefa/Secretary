<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


\Joomla\CMS\Form\FormHelper::addFieldPath(SECRETARY_ADMIN_PATH . '/models/fields');

class SecretaryViewDocuments extends \Joomla\CMS\MVC\View\HtmlView
{
	protected $items;
	protected $pagination;
	protected $state;
	protected $view;
	protected $task;
	protected $categoryId;
	protected $itemsFilter = 0;
	protected $summaryUrl;

	/**
	 * Method to display the View
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\View\HtmlView::display()
	 */
	public function display($tpl = null)
	{

		$app	= Secretary\Joomla::getApplication();

		$this->view			= $app->input->getCmd('view');
		$this->task			= $app->input->getVar('task');
		$this->categoryId	= $app->input->getInt('catid', 0);
		$this->locationId	= $app->input->getInt('location', 0);
		$this->currencyId	= $app->input->getString('currency');

		$model = $this->getModel();

		$this->state		= $this->get('State');
		$this->items		= $this->get('Items');
		$this->itemsExpired	= $this->get('ItemsExpired');
		$this->report		= $this->get('Summary');
		$this->pagination	= $this->get('Pagination');
		$this->canDo		= \Secretary\Helpers\Access::getActions($this->view);
		$this->itemsRepeat  = \Secretary\Helpers\Times::getLookAfterRepetitions();

		$this->itemsFilter  = $model->itemsFilter;
		$this->maxValue     = $model->maxValue;

		// Permission
		if (!$this->canDo->get('core.show') && $this->itemsFilter == 0)
		{
			echo '<div class="secretary-message secretary-message-danger">' . \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR') . '</div>';
			
            return false;
		}
        elseif (count(($errors = $this->get('Errors')) ?? []))
		{
			$app->enqueueMessage(implode("\n", $errors), 'error');
			
            return false;
		}

		$this->locations	= \Joomla\CMS\Form\FormHelper::loadFieldType('Locations', false)->getLocations($this->view);
		$this->categories	= \Joomla\CMS\Form\FormHelper::loadFieldType('Categories', false)->getCategories($this->view);
		$this->states		= \Joomla\CMS\Form\FormHelper::loadFieldType('SecretaryStatus', false)->getOptions($this->view);
		$this->templates	= \Joomla\CMS\Form\FormHelper::loadFieldType('Templates', false)->getOptions(array($this->view));

		if (!empty($this->task) && $this->task == 'showRepetitions')
		{
			$this->setLayout('default_repetition');
		}

		// The status buttons ask for the sums beside the list again, for the
		// filters of this page (see secretary.js)
		$summaryQuery = array(
			'task'     => 'ajax.documentsSummary',
			'catid'    => (int) $this->categoryId,
			'location' => (int) $this->locationId,
			'currency' => rawurlencode((string) $this->currencyId),
		);

		if ($app->input->getInt('Itemid') > 0)
		{
			$summaryQuery['Itemid'] = $app->input->getInt('Itemid');
		}

		$this->summaryUrl = Secretary\Route::create(false, $summaryQuery);

		$this->getJS();

		parent::display($tpl);
	}

	/**
	 * Method to create the Toolbar
	 */
	protected function addToolbar()
	{
		$html	= array();

		$this->document->setTitle('Secretary - ' . $this->report['title']);

		$addEntryText = \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT');
		
        if (!empty($this->report['alias']))
		{
			$addEntryText = \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_NEW_ENTRY_TOOLBAR', $this->report['alias']);
		}
        else
		{
			$addEntryText = \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_NEW_ENTRY_TOOLBAR', $addEntryText);
		}

		if ($this->canDo->get('core.create'))
		{
			$html[] = Secretary\Navigation::ToolbarItem('document.add', $addEntryText, false, 'secretary-btn-primary');
		}

		// Stapel
		if (isset($this->items[0]) && $this->canDo->get('core.edit') && $this->canDo->get('core.edit.state'))
		{
			$title = \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOOLBAR_BATCH');
			$html[] = "<button data-joomla-dialog='{\"popupType\": \"inline\", \"src\": \"#secretary-batch-dialog\"}' type=\"button\" class=\"secretary-btn secretary-btn-small hidden-toolbar-btn\">
						<span class=\"fa fa-database\" title=\"" . $title . "\"></span>" . $title . "</button>";
			$html[] = Secretary\Navigation::ToolbarItem('documents.updateProducts', 'COM_SECRETARY_PRODUCT_INFORMATION_UPDATE', true, 'hidden-toolbar-btn', 'fa-refresh');
		}

		if ($this->canDo->get('core.edit.state'))
		{
			if ($this->canDo->get('core.delete'))
			{
				$html[] = Secretary\Navigation::ToolbarItem('documents.delete', 'COM_SECRETARY_TOOLBAR_DELETE', true, 'hidden-toolbar-btn', 'fa-trash');
			}

			if (isset($this->items[0]->checked_out))
			{
				$html[] = Secretary\Navigation::ToolbarItem('documents.checkin', 'COM_SECRETARY_TOOLBAR_CHECKIN', true, 'hidden-toolbar-btn', 'fa-refresh');
			}
		}

		if (!empty($html))
		{
			array_unshift($html, '<div class="select-arrow-toolbar-next">&#10095;</div>');
		}

		echo implode("\n", $html);
	}

	protected function getSortFields()
	{
		return array(
			'a.nr' => \Joomla\CMS\Language\Text::_('COM_SECRETARY_NR'),
			'a.created' => \Joomla\CMS\Language\Text::_('COM_SECRETARY_DATE'),
			'contact_name' => \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECT'),
			'a.catid' => \Joomla\CMS\Language\Text::_('COM_SECRETARY_FOLDER'),
			'a.state' => \Joomla\CMS\Language\Text::_('JSTATUS'),
			'a.total' => \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOTAL')
		);
	}

	protected function getJS()
	{
		$document = \Joomla\CMS\Factory::getDocument();
		$document->addScriptDeclaration("
		jQuery(document).ready(function($){
		    
			$('.reloadSite').on('change',function(){
		     
    		    var catid         = $('#documents_category').val();
    		    var locationID    = $('#documents_office').val();
    		    var currencyID    = $('#documents_currency').val();
    		    
				$('#documents_catID').val(catid);
				$('#documents_locationID').val(locationID);
				$('#documents_currencyID').val(currencyID);
		    
				$('form').get(0).setAttribute('action', 'index.php?option=com_secretary&view=documents&location='+locationID+'&catid='+catid+'&currency='+currencyID); 
				this.form.submit();
			});
		    
		});
		");
	}
}
