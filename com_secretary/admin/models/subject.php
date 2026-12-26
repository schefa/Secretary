<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryModelSubject extends \Joomla\CMS\MVC\Model\AdminModel
{
	private static $_item;

	protected $app;
	protected $text_prefix = 'com_secretary';
	protected $params;
	protected $business;
	protected $fileId;

	public $userprofile = 0;

	/**
	 * Class constructor
	 * 
	 * @param array $config
	 */
	public function __construct($config = array())
	{
		$this->app	= \Secretary\Joomla::getApplication();
		
        if ($this->app->isClient('site'))
		{
			// MenuItem::$params is protected since Joomla 4, and Joomla 6
			// refuses the access; there is no active item without a menu link.
			$menu = $this->app->getMenu()->getActive();
			$pk = $menu ? (int) $menu->getParams()->get('userprofile') : 0;
			
            if ($pk > 0)
			{
				$this->userprofile = Secretary\Database::getQuery('subjects', \Secretary\Joomla::getUser()->id, 'created_by', 'id', 'loadResult');
            }
		}

		$this->params	= Secretary\Application::parameters();
		$this->business	= Secretary\Application::company('id,fields');
		$this->catid    = $this->app->input->getInt('catid');
		$this->fileId	= $this->app->input->getInt('secf');
		parent::__construct();
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::canDelete()
	 */
	protected function canDelete($record)
	{
		return \Secretary\Helpers\Access::canDelete($record, 'subject');
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\BaseDatabaseModel::getTable()
	 */
	public function getTable($type = 'Subject', $prefix = 'SecretaryTable', $config = array())
	{
		return \Joomla\CMS\Table\Table::getInstance($type, $prefix, $config);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\FormModel::getForm()
	 */
	public function getForm($data = array(), $loadData = true)
	{
		$form = $this->loadForm('com_secretary.subject', 'subject', array('control' => 'jform', 'load_data' => $loadData));
		
        if (empty($form))
		{
			return false;
		}

		// The user of a contact, for those who may set it (see save())
		if (!\Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary'))
		{
			$form->setFieldAttribute('created_by', 'readonly', 'true');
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
		$data = $this->app->getUserState('com_secretary.edit.subject.data', array());

		if (empty($data))
		{
			$data = $this->getItem();

			// Create document from an existing upload
			if (empty($data->upload) && !empty($this->fileId))
			{
				$data->upload = \Secretary\Helpers\Uploads::checkEmptyFileId($this->fileId);
			}

			$catid =	$this->app->input->getInt('catid');
			
            if (empty($data->catid) && !empty($catid))
			{
				$data->catid = $catid;
				$data->category = Secretary\Database::getQuery('folders', $data->catid);
			}

			// Nr
			$data->number = Secretary\Utilities::cleaner($data->number, true);
			
            if (empty($data->number) && !empty($data->category->number))
			{
				$data->number = \Secretary\Helpers\Numbering::forCategory('subjects', $data->catid, $data->category->number);
			}
		}


		return $data;
	}

	/**
	 * Method to get the connection for the contact 
	 */
	public function getConnections($myId)
	{
		return \Secretary\Helpers\Connections::getConnections('subjects', $myId, false);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::getItem()
	 */
	public function getItem($pk = null)
	{
		if ($this->userprofile >= 1)
		{
			$pk = $this->userprofile;
		}

		if (empty(self::$_item[$pk]) && ($item = parent::getItem($pk)))
		{
			$item->firstname	= Secretary\Utilities::cleaner($item->firstname, true);
			$item->lastname		= Secretary\Utilities::cleaner($item->lastname, true);
			$item->street		= Secretary\Utilities::cleaner($item->street, true);
			$item->zip			= Secretary\Utilities::cleaner($item->zip, true);
			$item->location		= Secretary\Utilities::cleaner($item->location, true);
			$item->phone		= Secretary\Utilities::cleaner($item->phone, true);
			$item->email		= Secretary\Utilities::cleaner($item->email, true);
			$item->country		= !empty($item->country) ? Secretary\Utilities::cleaner($item->country, true) : '';
			$item->fullname     = trim($item->firstname . ' ' . $item->lastname);

			if ($item->id > 0)
			{
				$item->connections = $this->getConnections($item->id);
			}

			$item->projects = \Secretary\Helpers\Connections::getContactProjects($item->id);

			if (!isset($item->fields))
			{
				$catid = (!empty($item->catid)) ? $item->catid : $this->catid;

				if (!empty($catid))
				{
					$item->fields = Secretary\Database::getQuery('folders', $catid, 'id', 'fields', 'loadResult');
					
                    if (!empty($item->fields) && $catFields = json_decode($item->fields))
					{
						$newFields = array();
						
                        foreach ($catFields as $key => $value)
						{
							// The category's template, in the language of the user
							if ('template' === $value[3] && empty($item->template))
							{
								$item->template = \Secretary\Helpers\Templates::inLanguage($value[2]);
                            }
                            else
							{
								$newFields[$key] = $value;
                            }
                        }
						$item->fields = \Secretary\Helpers\Items::rebuildFieldsForDocument($newFields);
					}
				}
			}

			if ($item->created == '0000-00-00')
			{
				$item->created = NULL;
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
		// Check for request forgeries.
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		// Initialise variables; 
		$user	= \Secretary\Joomla::getUser();
		$table	= $this->getTable('Subject');
		$key	= $table->getKeyName();
		$pk		= (!empty($data[$key])) ? $data[$key] : (int)$this->getState($this->getName() . '.id');

		// Access
		$show = false;
		
        if (\Secretary\Helpers\Access::checkAdmin())
		{
			$show = true;
		}

		if (!$show && ($user->authorise('core.create', 'com_secretary.subject') || ($pk > 0 && $user->authorise('core.edit.own', 'com_secretary.subject.' . $pk)) || ($pk > 0 && $this->userprofile == $pk)))
		{
			$show = true;
		}

		if (!$show)
		{
			throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), 403);
		}

		// Allow an exception to be thrown.
		try
		{
			// Load existing record.
			if ($pk > 0)
			{
				$table->load($pk);
			}

			// The user of a contact sees the documents addressed to it
			// (Access::userContactId()): only those with Configure link a
			// contact with a user. Everyone else keeps the one it has.
			if (!$user->authorise('core.admin', 'com_secretary'))
			{
				unset($data['created_by']);
			}

			// The contacts it is connected with: those it has, or ones the
			// user may see. The numbers come from the request.
			$kept = array();

			foreach (($pk > 0) ? \Secretary\Helpers\Connections::getConnections('subjects', $pk, false) : array() as $connection)
			{
				$kept[] = (int) $connection->two;
			}

			if (!\Secretary\Helpers\Connections::allowedFeatures($data['features'] ?? array(), $kept))
			{
				$this->setError(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECT')));

				return false;
			}

			$table->prepareStore($data);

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

			// synchronization
			$sync = (int) $this->app->input->post->get('sync');
			
            if ((\Secretary\Helpers\Access::checkAdmin()) && $sync === 1 && $table->created_by > 0)
			{
				if (!$this->syncUserData($table->created_by, $data))
				{
					$this->setError('Synchronization failed');
					
                    return false;
                }
			}

			// Update Upload Document 
			$contactID = (int) $table->id;

			if (!empty($this->fileId))
			{
				// create document from file
				// ToDo : Unternehmensunabhängig
				$fileId = \Secretary\Helpers\Uploads::checkEmptyFileId($this->fileId);
				
                if ($fileId > 0)
				{
					\Secretary\Helpers\Uploads::connectFileWithSheet($contactID, $fileId, 'subjects');
				}
			}
            elseif (empty($this->fileId) && $user->authorise('core.upload', 'com_secretary'))
			{
				$uploadTitle = (isset($data['upload_title'])) ? $data['upload_title'] : '';
				\Secretary\Helpers\Uploads::upload('contact', 'subjects', $uploadTitle, $contactID);
			}

			// Activity
			$activityAction = ($pk > 0) ? 'edited' : 'created';
			\Secretary\Helpers\Activity::set('subjects', $activityAction, $data['catid'], $contactID, $user->id);

			$this->rebuildConnections((int) $pk, $data, (int) $contactID);
		}
        catch (Exception $e)
		{
			$this->setError($e->getMessage());
			
            return false;
		}

		$pkName = $table->getKeyName();

		if (isset($table->$pkName))
		{
			$this->setState($this->getName() . '.id', $table->$pkName);
		}

		$this->cleanCache();
		
        return true;
	}

	/**
	 * Synchronize Secretary contact with Joomla user
	 * 
	 * @param int $userId
	 * @param array $data
	 * @return boolean
	 */
	private function syncUserData($userId, array $data)
	{

		$fullname = $data['firstname'] . ' ' . $data['lastname'];

		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);
		$query->update("#__users");
		$query->set('name=' . $db->quote($fullname));
		$query->set('email=' . $db->quote($data['email']));
		$query->where('id=' . (int) $userId);

		try
		{
			$db->setQuery($query);
			$db->execute();
			
            return true;
		}
        catch (Exception $e)
		{
            return false;
		}
	}

	/**
	 * Method to rebuild the connections after storing data
	 * 
	 * @param int $pk
	 * @param array $data
	 * @param int $contactID
	 */
	private function rebuildConnections($pk, array $data, $contactID)
	{

		$oldConnections = ($pk > 0) ? \Secretary\Helpers\Connections::getConnections('subjects', $pk, false) : array();

		// Connections
		$connection = new \Secretary\Helpers\Connections('subjects', $contactID);

		// Prepare
		if (!empty($oldConnections))
		{
			foreach ($oldConnections as $connIdx => $conn)
			{
				if (!empty($data['features']))
				{
					foreach ($data['features'] as $idx => $feature)
					{
						foreach ($feature as $key => $value)
						{
							if ($key == 'id' && $value == $conn->two)
							{
								unset($oldConnections[$connIdx]);
							}
						}
					}
				}
			}
		}

		// Delete old
		$connection->deleteConnectionsSubjects($oldConnections);

		if (!empty($data['features']))
		{
			foreach ($data['features'] as $idx => $feature)
			{
				foreach ($feature as $key => $value)
				{
					if ($key == 'id')
					{
						$connection->addConnection($value, $data['features'][$idx]['note'], true);
					}
				}
			}
		}
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::batch()
	 */
	public function batch($commands, $pks, $contexts)
	{
		$done = \Secretary\Helpers\Batch::batch($this, 'subjects', $commands, $pks);
		$this->cleanCache();

		return $done;
	}
}
