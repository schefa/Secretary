<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;
use Secretary;


class Admin extends AdminController
{
	/**
	 * Where the list's actions return to. A list controller may set its own
	 * before calling this constructor; the default is its list.
	 *
	 * @var  string
	 */
	protected $redirect_url;

	public function __construct()
	{
		parent::__construct();

		// Only now: the parent constructor names the list (view_list).
		if (empty($this->redirect_url))
		{
			$this->redirect_url = 'index.php?option=com_secretary&view=' . $this->view_list;
		}
	}

	protected function postDeleteUrl()
	{
		$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false));
	}

	public function delete()
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));
		$section = Secretary\Application::getSingularSection($this->view_list);

		if (\Secretary\Joomla::getUser()->authorise('core.delete', 'com_secretary.' . $section))
		{
			$cid = $this->input->post->get('cid', array(), 'array');

			require_once SECRETARY_ADMIN_PATH . '/models/' . $section . '.php';
			$classname = 'SecretaryModel' . ucfirst($section);
			
            if (class_exists($classname))
			{
				$model = new $classname;
				// Remove the items.
				// The ids, also those of a group (the times list posts tasks as cid[task][])
				$count = count($cid, COUNT_RECURSIVE) - count(array_filter($cid, 'is_array'));

				if ($model->delete($cid))
				{
					$this->setMessage(\Joomla\CMS\Language\Text::plural($this->text_prefix . '_N_ITEMS_DELETED', $count));
                }
                else
				{
					$this->setMessage($model->getError(), 'error');
                }
			}
			$this->postDeleteUrl();
		}
	}

	/**
	 * Checkin action
	 * 
	 * @return boolean
	 */
	public function checkin()
	{
		// Check for request forgeries.
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));
		// Lists of records only: the dashboard and the reports have none.
		if (!in_array($this->view_list, Secretary\Database::$secretary_tables, true))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::sprintf('JLIB_APPLICATION_ERROR_TASK_NOT_FOUND', 'checkin'), 404);
		}

		$ids = $this->input->post->get('cid', array(), 'int');

		$return = Secretary\Controller::checkin($this->view_list, $ids);

        if ($return === false)
		{
			// Checkin failed.
			$message = \Joomla\CMS\Language\Text::sprintf('JLIB_APPLICATION_ERROR_CHECKIN_FAILED', '');
			$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false), $message, 'error');
		}
        else
		{
			// Counts the rows released, not the ids posted: locks the user may
			// not release are left alone. None released is no success.
			$message = \Joomla\CMS\Language\Text::plural($this->text_prefix . '_N_ITEMS_CHECKED_IN', $return);
			$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false), $message, ($return > 0) ? 'message' : 'warning');
		}

        return $return !== false;
	}
}