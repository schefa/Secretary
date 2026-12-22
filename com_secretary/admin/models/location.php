<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryModelLocation extends \Joomla\CMS\MVC\Model\AdminModel
{

	protected $app;
	protected $business;
	protected $catid;
	protected $extension;
	protected $text_prefix = 'com_secretary';

	private static $_item;

	/**
	 * Class constructor
	 * 
	 * @param array $config
	 */
	public function __construct($config = array())
	{
		$this->app          = \Secretary\Joomla::getApplication();
		$this->business     = \Secretary\Application::company();
		$this->extension    = $this->app->input->getCmd('extension');
		$this->catid        = $this->app->input->getInt('catid');
		parent::__construct($config);
	}

	/**
	 * Method to check if user can delete
	 * 
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::canDelete()
	 */
	protected function canDelete($record)
	{
		return \Secretary\Helpers\Access::canDelete($record, 'location');
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\BaseDatabaseModel::getTable()
	 */
	public function getTable($type = 'Location', $prefix = 'SecretaryTable', $config = array())
	{
		return \Joomla\CMS\Table\Table::getInstance($type, $prefix, $config);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\FormModel::getForm()
	 */
	public function getForm($data = array(), $loadData = true)
	{
		$form = $this->loadForm('com_secretary.location', 'location', array('control' => 'jform', 'load_data' => $loadData));
		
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
		// Check the session for previously entered form data.
		$data = \Secretary\Joomla::getApplication()->getUserState('com_secretary.edit.location.data', array());

		if (empty($data))
		{
			$data = $this->getItem();
			$data->title		= Secretary\Utilities::cleaner($data->title, true);
			$data->street		= Secretary\Utilities::cleaner($data->street, true);
			$data->zip			= Secretary\Utilities::cleaner($data->zip, true);
			$data->location		= Secretary\Utilities::cleaner($data->location, true);
			$data->country		= Secretary\Utilities::cleaner($data->country, true);
		}

		if (empty($data->catid) && !empty($this->catid))
		{
			$data->catid = $this->catid;
			$data->category = Secretary\Database::getQuery('folders', $data->catid);
		}

		return $data;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::getItem()
	 */
	public function getItem($pk = null)
	{
		if (empty(self::$_item[$pk]) && ($item = parent::getItem($pk)))
		{
			if (!empty($item->title))
			{
				$item->title = \Joomla\CMS\Language\Text::_($item->title);
			}

			if (empty($item->extension))
			{
				$item->extension = $this->extension;
			}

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
		// Initialise variables;
		$user	= \Secretary\Joomla::getUser();
		$table	= $this->getTable();
		$pk		= (!empty($data['id'])) ? $data['id'] : (int)$this->getState($this->getName() . '.id');

		// Access
		if (!(\Secretary\Helpers\Access::checkAdmin()))
		{
			if (!$user->authorise('core.create', 'com_secretary.location') || ($pk > 0 && !$user->authorise('core.edit.own', 'com_secretary.location.' . $pk)))
			{
				throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), 403);
			}
		}

		// Allow an exception to be thrown.
		try
		{
			$this->prepareData($data);

			// Load the row if saving an existing record.
			if ($pk > 0)
			{
				$table->load($pk);
			}

			$data['created_by'] = (!empty($table->created_by)) ? $table->created_by : $user->id;

			// Bind
			if (!$table->bind($data))
			{
				$this->setError($table->getError());
				
                return false;
			}

			// Check
			if (!$table->check())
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

			// Activity
			$newID = (int) $table->id;
			$activityAction = ($pk > 0) ? 'edited' : 'created';
			\Secretary\Helpers\Activity::set('locations', $activityAction, $data['catid'], $newID);
		}
        catch (Exception $e)
		{
			$this->setError($e->getMessage());
			
            return false;
		}

		if (isset($table->id))
		{
			$this->setState($this->getName() . '.id', $table->id);
		}

		$this->cleanCache();
		
        return true;
	}

	/**
	 * Prepares the data input
	 * 
	 * @param array $data
	 */
	protected function prepareData(&$data)
	{
		if (empty($data['extension']))
		{
			$data['extension'] = $this->extension;
		}

		// Geolocation
		$stored = (!empty($data['id'])) ? Secretary\Database::getQuery('locations', (int) $data['id'], 'id', 'street,zip,location,country,lat,lng', 'loadObject', true) : null;
		$position = \Secretary\Helpers\Locations::positionOnSave($data, $stored);
		$data['lat'] = $position['lat'];
		$data['lng'] = $position['lng'];

		// Locations are shared by all businesses: the column only records
		// where one was created, and an edit no longer moves it.
		if (empty($data['id']))
		{
			$data['business'] = (int) $this->business['id'];
		}
		$data['fields']     = (isset($data['fields'])) ? \Secretary\Helpers\Items::saveFields($data['fields']) : FALSE;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::batch()
	 */
	public function batch($commands, $pks, $contexts)
	{
		$done = \Secretary\Helpers\Batch::batch($this, 'locations', $commands, $pks);
		$this->cleanCache();

		return $done;
	}
}
