<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

\Joomla\CMS\Form\FormHelper::addFieldPath(SECRETARY_ADMIN_PATH . '/models/fields');

class SecretaryViewFolder extends \Joomla\CMS\MVC\View\HtmlView
{
	protected $form;
	protected $item;
	protected $state;
	protected $title;

	/**
	 * Method to display the View
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\View\HtmlView::display()
	 */
	public function display($tpl = null)
	{

		$app				= Secretary\Joomla::getApplication();
		$this->view			= $app->input->getCmd('view');
		$this->extension	= $app->input->getCmd('extension');
		$this->layout		= $app->input->getCmd('layout');

		$this->item  		= $this->get('Item');

		// A missing record (deleted, or a stale link): its form would be
		// built from nothing and end in a fatal error.
		if (empty($this->item))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
		}

		$this->form  		= $this->get('Form');
		$this->state		= $this->get('State');
		$this->canDo		= \Secretary\Helpers\Access::getActions($this->view);

		if (count(($errors = $this->get('Errors')) ?? []))
		{
			$app->enqueueMessage(implode("\n", $errors), 'error');
			
            return false;
		}

		// Permission
		$user = \Secretary\Joomla::getUser();
		$show = false;
		
        if ($this->layout == 'edit' && true === \Secretary\Helpers\Access::edit($this->view, $this->item->id, $this->item->created_by))
		{
			$show = true;
		}
        elseif ($this->layout != 'edit' && true === \Secretary\Helpers\Access::show($this->view, $this->item->id, $this->item->created_by))
		{
			$show = true;
		}

		if (!$show)
		{
			$app->enqueueMessage(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 'error');
			
            return false;
		}

		$this->folders		= $this->getCategories();
		$this->datafields	= $this->getDataFields();
		$this->getJS();
		$this->title = \Joomla\CMS\Language\Text::_('COM_SECRETARY_CATEGORY') . ': ' . \Joomla\CMS\Language\Text::_('COM_SECRETARY_' . strtoupper($this->extension ?? ''));

		if (isset($this->item->checked_out))
		{
			$this->checkedOut	= !($this->item->checked_out == 0 || $this->item->checked_out == $user->id);
		}
        else
		{
			$this->checkedOut = false;
		}
		//Get Field options
		if ($this->item->extension == 'documents')
		{
			$this->productUsageOption	=	\Joomla\CMS\Form\FormHelper::loadFieldType('productUsage', false)->getList($this->item->productUsage);
			$this->emailtemplates	   =	\Joomla\CMS\Form\FormHelper::loadFieldType('templates', false)->getList($this->item->emailtemplate, 'jform[fields][emailtemplate]', 'secretary-input');
		}

		if (in_array($this->item->extension, array('documents', 'subjects', 'products')))
		{
			$this->itemtemplates		=	\Joomla\CMS\Form\FormHelper::loadFieldType('templates', false)->getList($this->item->template, 'jform[fields][template]', 'secretary-input', array($this->item->extension));
		}

		parent::display($tpl);
	}

	/**
	 * Method to create the Toolbar
	 */
	protected function addToolbar()
	{

		$user		= \Secretary\Joomla::getUser();
		$isNew		= ($this->item->id == 0);

		// Prepare the toolbar.
		$this->document->setTitle($this->title);

		// For new records, check the create permission.
		if (!$this->checkedOut && ($this->canDo->get('core.edit') || ($this->canDo->get('core.create'))))
		{
			echo Secretary\Navigation::ToolbarItem('folder.apply', 'COM_SECRETARY_TOOLBAR_APPLY', false, 'secretary-btn-primary');
			echo Secretary\Navigation::ToolbarItem('folder.save', 'COM_SECRETARY_TOOLBAR_SAVE', false, 'secretary-btn-primary');
			echo Secretary\Navigation::ToolbarItem('folder.save2new', 'COM_SECRETARY_TOOLBAR_SAVE_AND_NEW', false);
		}

		// If not checked out, can save the item.
		elseif (!$this->checkedOut && ($this->canDo->get('core.edit') || ($this->canDo->get('core.edit.own') && $this->item->created_by == $user->id)))
		{
			echo Secretary\Navigation::ToolbarItem('folder.apply', 'COM_SECRETARY_TOOLBAR_APPLY', false, 'secretary-btn-primary');
			echo Secretary\Navigation::ToolbarItem('folder.save', 'COM_SECRETARY_TOOLBAR_SAVE', false, 'secretary-btn-primary');
			
            if ($this->canDo->get('core.create'))
			{
				echo Secretary\Navigation::ToolbarItem('folder.save2new', 'COM_SECRETARY_TOOLBAR_SAVE_AND_NEW', false);
			}
		}

		// If an existing item, can save to a copy.
		if (!$isNew && $this->canDo->get('core.create'))
		{
			echo Secretary\Navigation::ToolbarItem('folder.save2copy', 'COM_SECRETARY_TOOLBAR_SAVE_AS_COPY', false);
		}

		echo Secretary\Navigation::ToolbarItem('folder.cancel', 'COM_SECRETARY_TOOLBAR_CLOSE', false);
	}

	private function getDataFields()
	{
		$datafields	= \Secretary\Helpers\Items::makeFieldsReadyForList($this->item->fields);
		
        return $datafields;
	}

	private function getJS()
	{
		$document = \Joomla\CMS\Factory::getDocument();

		if ($this->layout == 'edit')
		{
			$fields	= (isset($this->datafields['fields'])) ? $this->datafields['fields'] : '';
			$document->addScriptDeclaration('Secretary.printFields( [' . $fields . '] );');
			$document->addScriptDeclaration(\Secretary\HTML::_('javascript.submitformbutton', 'folder'));
		}
	}

	private function getCategories()
	{
		$id = (!empty($this->item->id)) ? $this->item->id : '';
		$categories = \Joomla\CMS\Form\FormHelper::loadFieldType('Categories', false)->getCategories($this->extension, $this->item->id);
		
        return $categories;
	}
}
