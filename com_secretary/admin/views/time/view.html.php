<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryViewTime extends \Joomla\CMS\MVC\View\HtmlView
{
	protected $state;
	protected $item;
	protected $form;
	
	/**
	 * Method to display the View
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\View\HtmlView::display()
	 */
	public function display($tpl = null)
	{

	    $app	          = Secretary\Joomla::getApplication();
		$this->view		= 'time';
		
		$jinput			= $app->input;
		$this->layout	= $jinput->getCmd('layout');
		$this->extension= $jinput->getCmd('extension');
		
		$model			= $this->getModel('Time');
		$this->tableName= $model->tableName;
		
		$this->state	= $this->get('State');
		$this->item		= $this->get('Item');

		// A missing record (deleted, or a stale link): its form would be
		// built from nothing and end in a fatal error.
		if (empty($this->item))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
		}

		$this->form		= $this->get('Form');
		$this->canDo	= \Secretary\Helpers\Access::getActions($this->view);
 
		// Permission
		$user = \Secretary\Joomla::getUser();
		$show = false;

        if ($this->extension == 'tasks')
		{
		    // Tasks have no owner: see showTask().
		    $show = \Secretary\Helpers\Access::showTask($this->item, $this->layout == 'edit');
		}
        elseif ( $this->layout == 'edit' && true === \Secretary\Helpers\Access::edit($this->view, $this->item->id, $this->item->created_by ) )
		{
		    $show = true;
		}
        elseif ($this->layout != 'edit' && true === \Secretary\Helpers\Access::show($this->view, $this->item->id, (int) $this->item->created_by) )
		{
		    $show = true;
		}
		
		if ( !$show)
		{
		    echo '<div class="alert alert-danger">'. \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR').'</div>'; return false;
		}
        elseif (count(($errors = $this->get('Errors')) ?? []))
		{
			$app->enqueueMessage(implode("\n", $errors),'error'); return false;
		}
		
		switch ($this->extension)
		{
			case 'tasks':
				$this->title		= \Joomla\CMS\Language\Text::_('COM_SECRETARY_TASK');
				$this->projects		= $model->getProjects($this->item->projectID);
				$this->projectTimer	= \Secretary\Helpers\Times::getProjectStatus($this->item->id, $this->item->projectID);
				break;	
				 
			default :
				$this->title	= \Joomla\CMS\Language\Text::_('COM_SECRETARY_'.substr($this->extension,0,-1));
				break;
			
		}
	
        if (isset($this->item->checked_out))
		{
		    $this->checkedOut	= !($this->item->checked_out == 0 || $this->item->checked_out == $user->get('id'));
        }
        else
		{
            $this->checkedOut = false;
        }
		
		$this->extension	= $model->extension;
		
		$this->document->setTitle('Secretary - '.$this->title);
		$this->business	= Secretary\Application::company();
		$this->getJS();

		\Joomla\CMS\HTML\HTMLHelper::_('bootstrap.tab');

		parent::display($tpl);
	}
	
	/**
	 * Method to create the Toolbar
	 */
	protected function addToolbar()
	{ 
		$isNew		= ($this->item->id == 0);

		// If not checked out, can save the item.
		if (!$this->checkedOut && ($this->canDo->get('core.edit')||($this->canDo->get('core.create'))))
		{
			echo Secretary\Navigation::ToolbarItem('time.apply', 'COM_SECRETARY_TOOLBAR_APPLY', false, 'saveentry');
			echo Secretary\Navigation::ToolbarItem('time.save', 'COM_SECRETARY_TOOLBAR_SAVE', false, 'saveentry');
		}
		
        if (!$this->checkedOut && ($this->canDo->get('core.create')))
		{
			echo Secretary\Navigation::ToolbarItem('time.save2new', 'COM_SECRETARY_TOOLBAR_SAVE_AND_NEW', false);
		}
		
		// If an existing item, can save to a copy.
		if (!$isNew && $this->canDo->get('core.create'))
		{
			echo Secretary\Navigation::ToolbarItem('time.save2copy', 'COM_SECRETARY_TOOLBAR_SAVE_AS_COPY', false);
		}
		
		if (empty($this->item->id))
		{
			echo Secretary\Navigation::ToolbarItem('time.cancel', 'COM_SECRETARY_TOOLBAR_CANCEL', false);
		}
        else
		{
			echo Secretary\Navigation::ToolbarItem('time.cancel', 'COM_SECRETARY_TOOLBAR_CLOSE', false);
		}

	}
	
	protected function getJS()
	{
		
		$contacts = array();
		
		$app 	= \Secretary\Joomla::getApplication();
		$layout	= $app->input->getCmd('layout');
		
		if (!empty($this->item->contacts)) 
		{
			if ($c = json_decode($this->item->contacts))
			{
				foreach ($c AS $object)
				{
					if (!empty($object) && is_object($object))
					{
						if ($this->extension == 'task')
						{
							$subject 	= Secretary\Database::getQuery('subjects', $key,'id',"firstname,lastname");
							
                            if (!empty($subject))
							{
								$contacts[$key] = $subject->firstname . " " . $subject->lastname ." : " . $value;
							}
						}
                        else
						{
							$subject 	= Secretary\Database::getQuery('subjects',$object->id,'id',"firstname,lastname");
							
                            if (!empty($subject))
							{
								$object->firstname = $subject->firstname;
								$object->lastname = $subject->lastname;
								$contacts[] =   $object;
                            }
						}
					}
					unset($subject);
				}
			} 
		}
		
		$this->contactsCounts = count($contacts ?? []);
		$this->contacts =  $contacts ;

		$document = \Joomla\CMS\Factory::getDocument();
		$document->addScriptDeclaration("var featuresList = ". \Secretary\Helpers\Connections::forScript($contacts) .";");
		$document->addScriptDeclaration(\Secretary\HTML::_('javascript.submitformbutton','time'));
	}
}
