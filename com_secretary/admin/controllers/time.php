<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryControllerTime extends Secretary\Controller\Form
{

	protected $app;
	protected $catid;
	protected $extension;
	protected $locationid;
	protected $pid;
	protected $section;

	public function __construct()
	{
		$this->app = \Secretary\Joomla::getApplication();
		$this->section = $this->app->input->getCmd('section', 'list');
		$this->pid = $this->app->input->getInt('pid');
		$this->locationid = $this->app->input->getInt('location_id');
		$this->catid = $this->app->input->getInt('catid', 0);
		$this->extension = $this->app->input->getCmd('extension');
		$this->view_list = 'times';
		parent::__construct();
	}

	public function getModel($name = 'Time', $prefix = 'SecretaryModel', $config = array('ignore_request' => true))
	{
		return Secretary\Model::create($name, $prefix, $config);
	}

	/**
	 * A task goes into a project the user may edit: Create on times alone
	 * would add tasks to anyone's project. The project is the posted one on
	 * save (and save2copy), the one in the URL on add.
	 *
	 * {@inheritDoc}
	 * @see \Secretary\Controller\Form::allowAdd()
	 */
	protected function allowAdd($data = array())
	{
		if (!parent::allowAdd($data))
		{
			return false;
		}

		if ($this->extension == 'tasks')
		{
			return \Secretary\Helpers\Access::allowEditProject((int) ($data['projectID'] ?? $this->pid));
		}

		return true;
	}

	/**
	 * {@inheritDoc}
	 * @see \Secretary\Controller\Form::allowEdit()
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		if ($this->extension == 'tasks')
		{
			$recordId = (int) ($data[$key] ?? 0);

			if ($recordId < 1)
			{
				return \Secretary\Joomla::getUser()->authorise('core.edit', 'com_secretary.time');
			}

			if (!\Secretary\Helpers\Access::allowEditTask($recordId))
			{
				return false;
			}

			// Saving can move the task to another project, which then has to
			// be one the user may edit as well.
			$projectID = (int) \Secretary\Database::getQuery('tasks', $recordId, 'id', 'projectID', 'loadResult', true);

			if (isset($data['projectID']) && (int) $data['projectID'] !== $projectID)
			{
				return \Secretary\Helpers\Access::allowEditProject((int) $data['projectID']);
			}

			return true;
		}

		return parent::allowEdit($data, $key);
	}

	protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
	{
		$append = parent::getRedirectToItemAppend($recordId);
		$append .= '&extension=' . $this->extension;
		
        if ($this->extension == 'tasks' && !empty($this->pid))
		{
			$append .= '&pid=' . $this->pid;
		}
		
        if (!empty($this->catid))
		{
			$append .= '&catid=' . $this->catid;
		}
		
        if (!empty($this->locationid))
		{
			$append .= '&location_id=' . $this->locationid;
		}
		
        return $append;
	}

	protected function getRedirectToListAppend()
	{
		if ($this->extension == 'tasks')
		{
			$this->extension = 'projects';
		}

		$append = parent::getRedirectToListAppend();
		$append .= '&section=' . $this->section;
		
        if (!empty($this->catid))
		{
			$append .= '&catid=' . $this->catid;
		}
		
        if ($this->extension == 'task')
		{
			$this->extension = 'projects';
		}
		$append .= '&extension=' . $this->extension;
		
        return $append;
	}

	public function save($key = null, $urlVar = null)
	{
		$saved = parent::save($key, $urlVar);

		// A copy of a project gets the project's tasks. Not after a failed
		// save, when there is no copy to put them in.
		if ($saved && $this->getTask() == 'save2copy' && $this->extension == 'projects')
		{
			$this->copyTasks($this->input->getInt('id'));
		}

		return $saved;
	}

	/**
	 * Copies the tasks of a project into the copy just saved, if the user may
	 * edit that project: the id comes from the request.
	 *
	 * @param   integer  $projectID  Project the form was a copy of
	 */
	private function copyTasks($projectID)
	{
		$ids   = (array) $this->app->getUserState($this->option . '.edit.' . $this->context . '.id');
		$newId = (int) end($ids);

		if ($projectID < 1 || $newId < 1 || $newId === (int) $projectID || !$this->allowEdit(array('id' => $projectID)))
		{
			return;
		}

		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true)
			->select('*')
			->from($db->quoteName('#__secretary_tasks'))
			->where($db->quoteName('projectID') . ' = ' . (int) $projectID);

		foreach (\Secretary\Helpers\Times::copyTasks($db->setQuery($query)->loadObjectList(), $newId) as $error)
		{
			$this->app->enqueueMessage($error, 'warning');
		}
	}

	public function batch($model = null)
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));
		$this->input->set('extension', 'times');

		$model = $this->getModel('Time');

		$vars = $this->input->post->get('batch', array(), 'array');
		$cid = $this->input->post->get('cid', array(), 'array');

		// Attempt to run the batch operation.
		if ($model->batch($vars, $cid, null))
		{
			$this->setMessage(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_SUCCESS_BATCH'));
		}
        else
		{
			$this->setMessage(\Joomla\CMS\Language\Text::sprintf('JLIB_APPLICATION_ERROR_BATCH_FAILED', $model->getError()), 'warning');
		}
		$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=times' . $this->getRedirectToListAppend(), false));
	}

	public function subscription()
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		[$message, $type, $event] = \Secretary\Helpers\Times::subscription();
		$this->setMessage($message, $type);

		// Back to the event, or to the events if it cannot be shown: the
		// single view of a missing or hidden event is an error page.
		$url = empty($event)
			? 'index.php?option=com_secretary&view=times&extension=events'
			: 'index.php?option=com_secretary&view=time&id=' . (int) $event->id . '&extension=' . $event->extension;
		$this->setRedirect(\Joomla\CMS\Router\Route::_($url, false));

        return true;
	}
}
