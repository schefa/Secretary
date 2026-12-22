<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryControllerSubjects extends Secretary\Controller\Admin
{

	protected $app;
	protected $catid;
	protected $view;
	protected $redirect_url;

	public function __construct()
	{
		$this->app		= \Secretary\Joomla::getApplication();
		$this->catid	= $this->app->input->getInt('catid');
		$this->view		= $this->app->input->getCmd('view');
		$this->redirect_url  = 'index.php?option=com_secretary&amp;view=' . $this->view . '&amp;catid=' . $this->catid;
		parent::__construct();
	}

	public function getModel($name = 'Subject', $prefix = 'SecretaryModel', $config = array('ignore_request' => true))
	{
		$model = parent::getModel($name, $prefix, $config);
		
        return $model;
	}

	public function importUsers()
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		// Turns every Joomla user into a contact: the rights the contacts list
		// asks before it shows the button.
		$user = \Secretary\Joomla::getUser();

		if (!$user->authorise('core.create', 'com_secretary.subject') || !$user->authorise('core.edit', 'com_secretary.subject'))
		{
			throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSION_FAILED'), 403);
		}

		$msg = \Secretary\Helpers\Subjects::importUsers();
		$this->setMessage($msg);
		$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false));
	}

	/**
	 * Looks up the positions of the selected contacts' addresses anew, with
	 * the map service of the settings: for contacts saved without one, or
	 * placed wrongly. Only contacts the user may edit; a position not found
	 * leaves the stored one.
	 */
	public function locate()
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false));

		// Without a map service no address is looked up
		if (\Secretary\Helpers\Locations::mapProvider() === \Secretary\Helpers\Locations::MAP_NONE)
		{
			$this->setMessage(\Joomla\CMS\Language\Text::_('COM_SECRETARY_SETTINGS_MAPS_NONE_CHOSEN'), 'warning');

			return;
		}

		$ids     = \Secretary\Database::ids($this->input->post->get('cid', array(), 'array'));
		$db      = \Secretary\Database::getDBO();
		$located = 0;
		$missed  = array();

		// OpenStreetMap answers one request a second, two for an address
		// whose street it does not know
		@set_time_limit(30 + 7 * count($ids));

		foreach ($ids as $id)
		{
			if (!\Secretary\Helpers\Access::allowEdit('subject', array('id' => $id)))
			{
				continue;
			}

			$contact = \Secretary\Database::getQuery('subjects', $id, 'id', 'firstname,lastname,street,zip,location,country', 'loadObject', true);
			$coords  = empty($contact->location) ? array() : \Secretary\Helpers\Locations::getCoords($contact->street, $contact->zip, $contact->location, $contact->country);

			if (empty($coords))
			{
				$missed[] = \Secretary\Utilities\Text::html(trim($contact->firstname . ' ' . $contact->lastname), false);
				continue;
			}

			$query = $db->getQuery(true)
				->update($db->qn('#__secretary_subjects'))
				->set($db->qn('lat') . ' = ' . (float) $coords['lat'])
				->set($db->qn('lng') . ' = ' . (float) $coords['lng'])
				->where($db->qn('id') . ' = ' . (int) $id);
			$db->setQuery($query)->execute();
			$located++;
		}

		$this->setMessage(\Joomla\CMS\Language\Text::plural('COM_SECRETARY_SUBJECTS_N_LOCATED', $located), empty($missed) ? 'message' : 'warning');

		if (!empty($missed))
		{
			$this->app->enqueueMessage(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_SUBJECTS_NOT_LOCATED', implode(', ', $missed)), 'warning');
		}

		$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false));
	}

	public function addDocuments()
	{
		$pks	= \Secretary\Database::ids(\Secretary\Joomla::getApplication()->input->get('cid', array(), 'array'));
		$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_secretary&amp;view=document&layout=edit&amp;catid=' . $this->catid . '&amp;subject=[' . implode(",", $pks) . ']', false));
	}

	public function postDeleteUrl()
	{
		$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false));
	}

	public function applyColumns()
	{
		$app = \Secretary\Joomla::getApplication();

		$stockcolumns	= $app->input->get('chk_group', array(), 'array');

		if (empty($stockcolumns))
		{
			$stockcolumns = array(0 => "lastname");
		}

		$app->setUserState('filter.contacts_columns', $stockcolumns);

		$this->setRedirect(\Joomla\CMS\Router\Route::_($this->redirect_url, false));
		
        return true;
	}
}
