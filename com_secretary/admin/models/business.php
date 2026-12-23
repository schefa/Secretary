<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryModelBusiness extends \Joomla\CMS\MVC\Model\AdminModel
{
	private static $_item;
	protected $app;

	/**
	 * Class constructor
	 * 
	 * @param array $config
	 */
	public function __construct($config = array())
	{
		$this->app = \Secretary\Joomla::getApplication();
		parent::__construct();
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::canDelete()
	 */
	protected function canDelete($record)
	{
		return \Secretary\Helpers\Access::canDelete($record, 'business');
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::populateState()
	 */
	protected function populateState()
	{
		$pk = $this->app->input->getInt('id');
		$this->setState($this->getName() . '.id', $pk);

		$params = Secretary\Application::parameters();
		$this->setState('params', $params);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\BaseDatabaseModel::getTable()
	 */
	public function getTable($type = 'Business', $prefix = 'SecretaryTable', $config = array())
	{
		return \Joomla\CMS\Table\Table::getInstance($type, $prefix, $config);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\FormModel::getForm()
	 */
	public function getForm($data = array(), $loadData = true)
	{
		$form = $this->loadForm('com_secretary.business', 'business', array('control' => 'jform', 'load_data' => $loadData));
		
        if (empty($form))
		{
            return false;
		}
		
        return $form;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\FormModel::loadFormData()
	 */
	protected function loadFormData()
	{
		$item = $this->app->getUserState('com_secretary.edit.business.data', array());
		
        if (empty($item))
		{
			$item = $this->getItem();
		}
		
        return $item;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::getItem()
	 */
	public function getItem($pk = null)
	{
		if (empty(self::$_item[$pk]) && ($item = parent::getItem($pk)))
		{
			$item->title         = Secretary\Utilities::cleaner($item->title, true);
			$item->slogan        = Secretary\Utilities::cleaner($item->slogan, true);
			$item->address       = Secretary\Utilities::cleaner($item->address, true);
			$item->vatid         = Secretary\Utilities::cleaner($item->vatid, true);
			$item->defaultNote   = Secretary\Utilities::cleaner($item->defaultNote, true);
			$item->createdEntry  = (empty($item->createdEntry)) ? time() : $item->createdEntry;

			$selectedCategories  = array('documents' => array(), 'subjects' => array(), 'products' => array());
			// These columns are empty on a business that has not been configured
			// yet; json_decode('') yields the same null it used to yield for null.
			$item->selectedFolders	= json_decode($item->selectedFolders ?? '');
			$item->selectedFolders = array_replace($selectedCategories, (array) $item->selectedFolders);

			$item->guv1				= json_decode($item->guv1 ?? '');
			$item->guv2				= json_decode($item->guv2 ?? '');

			$item->owner = (!empty($item->owner)) ? $item->owner : \Secretary\Joomla::getUser()->id;

			self::$_item[$pk] = $item;
		}

		return self::$_item[$pk] ?? false;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::save()
	 */
	public function save($data)
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		// Initialise variables; 
		$user	= \Secretary\Joomla::getUser();
		$table	= $this->getTable();
		$key	= $table->getKeyName();
		$pk		= (!empty($data[$key])) ? $data[$key] : (int)$this->getState($this->getName() . '.id');

		// Access
		if (!(\Secretary\Helpers\Access::checkAdmin()))
		{
			if (!$user->authorise('core.create', 'com_secretary.business') || ($pk > 0 && !$user->authorise('core.edit.own', 'com_secretary.business.' . $pk)))
			{
				throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), 403);
			}
		}

		// The first business becomes the active one, since nothing can be done
		// without one. Switching to another is setDefault(), for Super Users.
		$firstBusiness = empty(\Secretary\Application::company());

		// Allow an exception to be thrown.
		try
		{
			// Load existing record.
			if ($pk > 0)
			{
				$table->load($pk);
			}

			// Prepare data
			$table->prepareStore($data);

			// Bind
			if (!$table->bind($data))
			{
				$this->setError($table->getError());
				
                return false;
			}

			// Store
			if (!$table->store())
			{
				$this->setError($table->getError());
				
                return false;
			}
		}
        catch (Exception $e)
		{
			$this->setError($e->getMessage());
			
            return false;
		}

		$newID = (int) $table->id;

		if ($firstBusiness)
		{
			$this->makeHome($newID);
		}

		// Update Upload Document 
		if ($user->authorise('core.upload', 'com_secretary'))
		{
			$uploadTitle = (isset($data['upload_title'])) ? $data['upload_title'] : '';
			\Secretary\Helpers\Uploads::upload('logo', 'businesses', $uploadTitle, $newID);
		}

		// Activity
		$activityAction = ($pk > 0) ? 'edited' : 'created';
		\Secretary\Helpers\Activity::set('businesses', $activityAction, 0, $newID);

		if (isset($table->id))
		{
			$this->setState($this->getName() . '.id', $newID);
		}

		$this->cleanCache();
		
        return true;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\BaseDatabaseModel::cleanCache()
	 */
	protected function cleanCache($group = null, $client_id = 0)
	{
		parent::cleanCache('com_secretary');
	}

	/**
	 * Set standard company
	 * 
	 * @param number $id 
	 * @return boolean
	 */
	public function setHome($id = 0)
	{
		$user = \Secretary\Joomla::getUser();

		// Access check 
		if (!$user->authorise('core.edit', 'com_secretary.business'))
		{
			throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), 403);
		}

		$business = $this->getTable();
		
        if (!$business->load((int) $id))
		{
			throw new Exception(\Joomla\CMS\Language\Text::_('COM_SECRETARY_NOT_FOUND'), 404);
		}

		$this->makeHome((int) $id);

		return true;
	}

	/**
	 * Makes a business the active one, for everyone
	 *
	 * @param   integer  $id  The business
	 *
	 * @return  void
	 */
	private function makeHome($id)
	{
		$db = $this->getDbo();

		// Reset the home fields for all
		$db->setQuery('UPDATE #__secretary_businesses SET home = \'0\'');
		$db->execute();

		// Set the new home business.
		$db->setQuery('UPDATE #__secretary_businesses SET home = \'1\' WHERE id = ' . (int) $id);
		$db->execute();

		// Clean the cache.
		$this->cleanCache();
	}
}
