<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryControllerTimes extends Secretary\Controller\Admin
{

	protected $app;
	protected $catid;
	protected $view;
	protected $redirect_url;

	public function __construct()
	{
		$this->app = \Secretary\Joomla::getApplication();
		$this->catid = $this->app->input->getInt('catid');
		$this->view = $this->app->input->getCmd('view', 'times');
		$this->redirect_url = 'index.php?option=com_secretary&amp;view=' . $this->view . '&amp;catid=' . $this->catid;
		parent::__construct();
	}

	public function getModel($name = 'Time', $prefix = 'SecretaryModel', $config = array('ignore_request' => true))
	{
		$model = parent::getModel($name, $prefix, $config);
		
        return $model;
	}

	public function saveOrder()
	{
		\Joomla\CMS\Session\Session::checkToken() or die(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		// Times, whatever list the request names.
		$canDo = \Secretary\Helpers\Access::getActions('time');
		$order = $this->app->input->get('order', array(), 'array');
		$msg = \Joomla\CMS\Language\Text::_('COM_SECRETARY_ORDERING_SAVED_FAILED');

		// Times and tasks of the active business only, as in the list they
		// were sorted in. The posted order is kept.
		$times = \Secretary\Helpers\Access::idsInActiveBusiness('time', array_keys($order));
		$tasks = array();

		foreach ($order as $value)
		{
			if (is_array($value))
			{
				$tasks = array_merge($tasks, $value);
			}
		}

		$tasks = \Secretary\Helpers\Access::idsInActiveBusiness('task', $tasks);
		$order = array_filter($order, function ($id) use ($times) {
			return is_numeric($id) && in_array((int) $id, $times, true);
		}, ARRAY_FILTER_USE_KEY);

		foreach ($order as $id => $value)
		{
			if (is_array($value))
			{
				$order[$id] = array_values(array_filter($value, function ($taskID) use ($tasks) {
					return is_scalar($taskID) && in_array((int) $taskID, $tasks, true);
				}));
			}
		}

		if ($canDo->get('core.edit') && !empty($order))
		{
			$db = \Secretary\Database::getDBO();

			$oldOrders = array();
			$oldOrdersTasks = array();

			foreach ($order as $id => $value)
			{
				if (is_numeric($id))
				{
					$oldOrders[] = Secretary\Database::getQuery('times', (int) $id, 'id', 'ordering', 'loadResult');
				}

                if (is_array($value) && !empty($value))
				{
					foreach ($value as $taskID)
					{
						$oldOrdersTasks[] = Secretary\Database::getQuery('tasks', (int) $taskID, 'id', 'ordering', 'loadResult');
                    }

					$start = min($oldOrdersTasks);
					$start = ($start <= 0) ? 1 : $start;

					foreach ($value as $taskID)
					{
						$query = $db->getQuery(true);
						$query->update($db->qn('#__secretary_tasks'))
							->set($db->qn('ordering') . '=' . $start)
							->where($db->qn('id') . '=' . (int) $taskID);
						$db->setQuery($query);
						$db->execute();
						$start++;
                    }
				}
			}

			$startOrder = min($oldOrders);
			$startOrder = ($startOrder <= 0) ? 1 : $startOrder;

			foreach ($order as $id => $value)
			{
				if (is_numeric($id))
				{
					$query = $db->getQuery(true);
					$query->update($db->qn('#__secretary_times'))
						->set($db->qn('ordering') . '=' . $startOrder)
						->where($db->qn('id') . '=' . (int) $id);
					$db->setQuery($query);
					$db->execute();
					$startOrder++;
				}
			}
			$msg = \Joomla\CMS\Language\Text::_('COM_SECRETARY_ORDERING_SAVED');
		}

		$this->setMessage($msg);
		$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false));
	}

	public function updateRepetitions()
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		if (!\Secretary\Joomla::getUser()->authorise('core.create', 'com_secretary.time'))
		{
			throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSION_FAILED'), 403);
			
            return false;
		}

		[$msg, $type] = \Secretary\Helpers\Times::updateRepetitions("times");
		$this->setMessage($msg, $type);

		$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false));
	}


	public function postDeleteUrl()
	{
		$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false));
	}
}