<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryViewProduct extends \Joomla\CMS\MVC\View\HtmlView
{
	protected $state;
	protected $item;
	protected $form;
	protected $canDo;
	
	/**
	 * Method to display the View
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\View\HtmlView::display()
	 */
	public function display($tpl = null)
	{
	    $jinput			= \Secretary\Joomla::getApplication()->input;
		$section		= $jinput->getCmd('view');
		$layout			= $jinput->getCmd('layout');
		
		$this->state	= $this->get('State');
		$this->item		= $this->get('Item');

		// A missing record (deleted, or a stale link): its form would be
		// built from nothing and end in a fatal error.
		if (empty($this->item))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
		}

		$this->form		= $this->get('Form');
		// Data fields for the fields tab (see tmpl/edit.php); without this
		// printFields() is handed an empty list and saved fields never show.
		$this->datafields = \Secretary\Helpers\Items::makeFieldsReadyForList($this->item->fields);
		
		$this->canDo	= \Secretary\Helpers\Access::getActions($section);

		// Permission
		$user = \Secretary\Joomla::getUser();
		$show = false;
		
        if ( $layout == 'edit' && true === \Secretary\Helpers\Access::edit($section, $this->item->id, $this->item->created_by ) )
		{
		    $show = true;
		}
        elseif ( $layout != 'edit' && true === \Secretary\Helpers\Access::show($section, $this->item->id, $this->item->created_by) )
		{
			$show = true;
		}
		
		if (!$show)
		{
		    echo '<div class="alert alert-danger">'. \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR').'</div>'; return false;
		}

		// Check for errors.
		if (count(($errors = $this->get('Errors')) ?? []))
		{
            throw new Exception(implode("\n", $errors));
		}

        if (isset($this->item->checked_out))
		{
		    $this->checkedOut	= !($this->item->checked_out == 0 || $this->item->checked_out == $user->get('id'));
        }
        else
		{
            $this->checkedOut = false;
        }

        \Joomla\CMS\Form\FormHelper::addFieldPath(SECRETARY_ADMIN_PATH . '/models/fields');
        $this->itemtemplates = \Joomla\CMS\Form\FormHelper::loadFieldType('templates',false)->getList($this->item->template,'jform[template]','', array('products'));
        
        if (isset($this->item->template) && $this->item->template > 0)
        {
            $this->defaultTemplate		= \Secretary\Helpers\Templates::getTemplate($this->item->template);
        }
        
            
		$this->getJS();
		\Joomla\CMS\HTML\HTMLHelper::_('bootstrap.tab');
		parent::display($tpl);
	}
	
	protected function addToolbar()
	{
		
		$isNew		= ($this->item->id == 0);

		// If not checked out, can save the item.
		if (!$this->checkedOut && ($this->canDo->get('core.edit')||($this->canDo->get('core.create'))))
		{
			echo Secretary\Navigation::ToolbarItem('product.apply', 'COM_SECRETARY_TOOLBAR_APPLY', false, 'saveentry');
			echo Secretary\Navigation::ToolbarItem('product.save', 'COM_SECRETARY_TOOLBAR_SAVE', false, 'saveentry');
		}
		
        if (!$this->checkedOut && ($this->canDo->get('core.create')))
		{
			echo Secretary\Navigation::ToolbarItem('product.save2new', 'COM_SECRETARY_TOOLBAR_SAVE_AND_NEW', false);
		}
		// If an existing item, can save to a copy.
		if (!$isNew && $this->canDo->get('core.create'))
		{
			echo Secretary\Navigation::ToolbarItem('product.save2copy', 'COM_SECRETARY_TOOLBAR_SAVE_AS_COPY', false);
		}
		
		echo Secretary\Navigation::ToolbarItem('product.cancel', 'COM_SECRETARY_TOOLBAR_CLOSE', false);
		
	}
	
	protected function getJS()
	{
		$document = \Joomla\CMS\Factory::getDocument();
		
		$contacts = array();
		
        if (!empty($this->item->contacts) && ($this->_layout == 'edit')) 
		{
			if ($c = json_decode($this->item->contacts))
			{
				foreach ($c AS $object)
				{
					if (!empty($object) && is_object($object))
					{
						$subject 	= Secretary\Database::getQuery('subjects',$object->id,'id',"firstname,lastname");
						
                        if (!empty($subject))
						{
							$object->firstname = $subject->firstname;
							$object->lastname = $subject->lastname;
							$contacts[$object->id] =   $object;
						}
					}
				}
            } 
		}
		$this->suppliers_ids = array_keys($contacts);
		$this->contactsCounts = count($contacts ?? []);
		$contacts = \Secretary\Helpers\Connections::forScript($contacts);

		$document->addScriptDeclaration(" var featuresList = ". $contacts .";");
		$document->addScriptDeclaration(\Secretary\HTML::_('javascript.submitformbutton','product'));
	}
}
