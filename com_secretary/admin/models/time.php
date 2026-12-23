<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryModelTime extends \Joomla\CMS\MVC\Model\AdminModel
{

	protected $app;
	protected $business;
	protected $catid;
	protected $locationid;
	protected $pid;
	protected $text_prefix = 'com_secretary';

	public $extension;
	public $tableName;
	public $type;
	private static $_item;

	/**
	 * Class constructor
	 * 
	 * @param array $config
	 */
	public function __construct($config = array())
	{

		$this->app         = \Secretary\Joomla::getApplication();
		$this->business    = \Secretary\Application::company();
		$this->catid       = $this->app->input->getInt('catid');
		$this->locationid  = $this->app->input->getInt('location_id');
		$this->pid		   = $this->app->input->getInt('pid');
		$this->extension   = $this->app->input->getCmd('extension');

		if ($this->extension == 'tasks')
		{
			$this->tableName = 'task';
		}
		else
		{
			$this->tableName = 'time';
		}

		parent::__construct();
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\BaseDatabaseModel::getTable()
	 */
	public function getTable($type = 'Time', $prefix = 'SecretaryTable', $config = array())
	{
		return \Joomla\CMS\Table\Table::getInstance($this->tableName, $prefix, $config);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::canDelete()
	 */
	protected function canDelete($record)
	{
		return \Secretary\Helpers\Access::canDelete($record, 'time');
	}

	/**
	 * For reordering (times.orderup, times.orderdown): Edit State on the
	 * record, of the active business. Joomla asks the component.
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::canEditState()
	 */
	protected function canEditState($record)
	{
		if ($this->tableName === 'task')
		{
			$asset = \Secretary\Helpers\Access::recordAsset('task', (int) ($record->id ?? 0), 'time');

			return \Secretary\Helpers\Access::inActiveBusiness('task', $record)
				&& \Secretary\Joomla::getUser()->authorise('core.edit.state', $asset);
		}

		return \Secretary\Helpers\Access::canEditState($record, 'time');
	}

	/**
	 * A time moves among the times of its business, a task among the tasks
	 * of its project: Table::move() swaps the ordering with the next row
	 * these conditions leave, which would otherwise be any row of the table.
	 *
	 * One string: Joomla 6's Table::move() refuses an array (its
	 * onTableBeforeMove event takes the condition as a string).
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::getReorderConditions()
	 */
	protected function getReorderConditions($table)
	{
		$db = \Secretary\Database::getDBO();
		$conditions = array($db->qn('business') . ' = ' . (int) $table->business);

		if ($this->tableName === 'task')
		{
			$conditions[] = $db->qn('projectID') . ' = ' . (int) $table->projectID;
		}

		return implode(' AND ', $conditions);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\FormModel::getForm()
	 */
	public function getForm($data = array(), $loadData = true)
	{
		$form = $this->loadForm('com_secretary.' . $this->tableName, $this->tableName, array('control' => 'jform', 'load_data' => $loadData));
		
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
		$item = $this->app->getUserState('com_secretary.edit.' . $this->tableName . '.data', array());
		
        if (empty($item))
		{
			$item = $this->getItem();

			$item->title		= Secretary\Utilities::cleaner($item->title, true);
			
            if (empty($item->catid) && ($this->catid > 0))
			{
				$item->catid = $this->catid;
            }

			if ($item->extension === 'tasks')
			{
				if (empty($item->projectID))
				{
					$item->projectID = $this->app->input->getInt('pid');
				}
            }

			if (isset($item->calctime))
			{
				$item->calctime = $item->calctime / 3600;
            }

			// A new record starts now, as the calendar field shows "NOW".
			// Not a default in the form: that would replace an emptied date.
			if (empty($item->id) && empty($item->startDate) && $item->extension !== 'tasks')
			{
				$item->startDate = \Joomla\CMS\Factory::getDate()->format('Y-m-d H:i:s');
			}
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
			$user				= \Secretary\Joomla::getUser();
			$item->extension	= (empty($item->extension)) ? $this->extension : $item->extension;
			$item->created_by	= (isset($item->created_by)) ? $item->created_by : $user->id;

			// Default Team Member is User that creates the Task
			if (($this->extension == 'tasks') && empty($item->id))
			{
				if (empty($item->projectID))
				{
					$item->projectID = $this->pid;
					$item->contacts = Secretary\Database::getQuery('times', (int) $this->pid, 'id', 'contacts', 'loadResult');
				}
			}

			if (empty($item->location_id) && !empty($this->locationid))
			{
				$item->location_id = $this->locationid;
			}

			if ($fields = json_decode($item->fields ?? ''))
			{
				if (isset($fields->repetition))
				{
					$item->repetition = \Secretary\Helpers\Times::repetitionSettings($fields->repetition);
				}
			}

			if (!isset($item->parentID))
			{
				$item->parentID = 0;
			}

			if ($item->id > 0 && $item->extension == 'projects')
			{
				$item->tasks = \Secretary\Helpers\Times::getProjectTasks($item->id);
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

		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		$db     = \Secretary\Database::getDBO();
		$user	= \Secretary\Joomla::getUser();
		$table	= $this->getTable();
		$key	= $table->getKeyName();
		$pk		= (!empty($data[$key])) ? $data[$key] : (int)$this->getState($this->getName() . '.id');

		// Access
		if (!(\Secretary\Helpers\Access::checkAdmin()))
		{
			if (!$user->authorise('core.create', 'com_secretary.time') || ($pk > 0 && !$user->authorise('core.edit.own', 'com_secretary.time')))
			{
				throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), 403);
			}
		}

		try
		{
			// Load the row if saving an existing record.
			if ($pk > 0)
			{
				$table->load($pk);
			}

			if (strlen($data['title']) < 1)
			{
				$errTitle = \Joomla\CMS\Language\Text::_('COM_SECRETARY_TITLE');
				$this->setError(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', $errTitle));
				
                return false;
			}

			// The document it names: the one it has, or one the user may see.
			// The number comes from the request.
			$documentId = (int) ($data['document_id'] ?? 0);

			if ($documentId > 0 && $documentId !== (int) ($table->document_id ?? 0))
			{
				$document = Secretary\Database::getQuery('documents', $documentId, 'id', 'id,business,created_by,subjectid');

				if (empty($document) || !\Secretary\Helpers\Access::canSee('document', $document))
				{
					$this->setError(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT')));

					return false;
				}
			}

			// Its team: the contacts it has, or ones the user may see. The
			// numbers come from the request.
			if (!\Secretary\Helpers\Connections::allowedFeatures($data['features'] ?? array(), \Secretary\Helpers\Connections::featureIds($table->contacts ?? '')))
			{
				$this->setError(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECT')));

				return false;
			}

			if ($data['extension'] === 'tasks')
			{
				// Get Level of parent
				$parent = Secretary\Database::getQuery('tasks', (int) $data['parentID'], 'id', $db->qn(array('level', 'parentID')));
				$data['level'] = (!empty($parent)) ? $parent->level + 1 : 1;
				
				// A task cannot move below itself or one of its subtasks: the
				// parent chain would loop, and rebuildLevel() with it.
				$ancestor = (int) $data['parentID'];
				$visited  = array();

				while ($pk > 0 && $ancestor > 0 && !isset($visited[$ancestor]))
				{
					if ($ancestor === (int) $pk)
					{
						$this->setError(\Joomla\CMS\Language\Text::_('COM_SECRETARY_PROJECT_TASK_PARENT_LOOP'));

						return false;
					}

					$visited[$ancestor] = true;
					$ancestor = (int) Secretary\Database::getQuery('tasks', $ancestor, 'id', $db->qn('parentID'), 'loadResult');
				}
			}
            else
			{
				// A new record (or a copy: save2copy posts no id) goes last.
				// The edit forms do not post the ordering, so a record being
				// edited keeps the one it has.
                if (empty($data[$key]) && (int) ($data['ordering'] ?? 0) <= 0)
				{
					// get last order
					$db->setQuery('SELECT ordering 
								FROM #__secretary_times 
								WHERE extension = ' . $db->quote($data['extension']) . ' 
								ORDER BY ordering DESC', 0, 1);
                        $lastOrder = $db->loadResult();
                        $data['ordering'] = ($lastOrder) ? $lastOrder + 1 : 1;
                }
			}

			if (isset($data['calctime']))
			{
				// Hours in the form, seconds in the table. Joomla does not filter an
				// empty field, and '' * 3600 is a TypeError.
				$data['calctime'] = (float) $data['calctime'] * 3600;
			}

			// Teilnehmer
			$features = array();
			
            if (isset($data['features']))
			{
				foreach ($data['features'] as $idx => $feature)
				{
					foreach ($feature as $key => $value)
					{
						$features[(int) $idx][$key] = Secretary\Utilities::cleaner($value);
					}
                }
			}
			$data['contacts']	= (!empty($features)) ? json_encode($features) : '';
			$data['business']	= (int) $this->business['id'];
			$data['created']	= (!empty($table->created)) ? $table->created : date("Y-m-d H:i:s");
			$data['created_by']	= (!empty($table->created_by)) ? $table->created_by : $user->id;

			// Repetition
			if (isset($data['repetition']))
			{
				$data['repetition'] = \Secretary\Helpers\Times::repetitionSettings($data['repetition']);
				$this->cleanRepetitions($data['id'], $data['startDate']);
				
                if (!empty($data['id']) && $data['repetition']['check'] == 1 && $data['repetition']['zyklus'] > 0)
				{
					\Secretary\Helpers\Times::saveRepetition("times", $data['id'], $data['startDate'], $data['repetition']);
					$data['fields']['repetition'] = $data['repetition'];
				}
			}
			$data['fields']		= (isset($data['fields'])) ? \Secretary\Helpers\Items::saveFields($data['fields']) : '';

			$table->prepareStore($data);

			// Bind the data.
			if (!$table->bind($data))
			{
				$this->setError($table->getError());
				
                return false;
			}

			// Check before storing, as AdminModel::save() does: the tables
			// fill in the NOT NULL columns that the form leaves empty.
			if (!$table->check())
			{
				$this->setError($table->getError());

				return false;
			}

			// Store the data.
			// With the NULLs: an emptied start or end date (see TableDates)
			// is NULL, and Joomla would leave the old date in place.
			if (!$table->store(true))
			{
				$this->setError($table->getError());
				
                return false;
			}

			if ($data['extension'] === 'tasks')
			{
				if (!$table->rebuildLevel($table->id, $data['parentID'], $data['level']))
				{
					$this->setError($table->getError());
					
                    return false;
				}

				if (!$table->reorder($table->business))
				{
					$this->setError($table->getError());
					
                    return false;
				}
			}

			// Update Upload Document 
			$newID = (int) $table->id;
			
            if ($user->authorise('core.upload', 'com_secretary'))
			{
				// A task's file is the task's: its number is no event's or project's
				if ($this->extension === 'tasks')
				{
					\Secretary\Helpers\Uploads::upload('task', 'tasks', $data['upload_title'] ?? '', $newID);
				}
				else
				{
					\Secretary\Helpers\Uploads::upload('time', 'times', $data['upload_title'] ?? '', $newID);
				}
			}

			// Aktivität
			$activityAction = ($pk > 0) ? 'edited' : 'created';
			// A task's activities record its project.
			$activityCatid = ($this->extension === 'tasks') ? ($data['projectID'] ?? 0) : ($data['catid'] ?? 0);
			\Secretary\Helpers\Activity::set($this->extension, $activityAction, $activityCatid, $newID, $user->id);

			// Update Connections so that subjects can access
			$connection = new \Secretary\Helpers\Connections($this->extension, $newID);
			$connection->deleteConnections(false);
			
            if (!empty($data['features']))
			{
				foreach ($data['features'] as $idx => $feature)
				{
					foreach ($feature as $key => $value)
					{
						if ($key == 'id')
						{
							$connection->addConnection($value, $data['features'][$idx]['note']);
						}
					}
                }
			}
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

	public function getProjects($id = NULL)
	{

		if (empty($this->pid))
		{
			$this->pid = (int) $id;
		}

		$user	= \Secretary\Joomla::getUser();
		$business = \Secretary\Application::company();
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);
		$query->select("id,title")
			->from($db->qn('#__secretary_times'))
			->where($db->qn('extension') . '=' . $db->quote("projects"))
			->where($db->qn('business') . ' = ' . (int) ($business['id'] ?? 0));

		$db->setQuery($query);
		$projects = $db->loadObjectList();

		$result = array('items' => array(), 'default' => $this->pid);
		
        foreach ($projects as $project)
		{
			if (
				$user->authorise('core.show', 'com_secretary.time.' . $project->id)
				|| $user->authorise('core.show.other', 'com_secretary.time.' . $project->id)
			)
			{
				$result['items'][]	= \Joomla\CMS\HTML\HTMLHelper::_('select.option',	$project->id, \Joomla\CMS\Language\Text::_($project->title));
            }
		}

		return $result;
	}

	public function cleanRepetitions($id = '', $created = NULL)
	{
		if (!empty($id) && !empty($created))
		{
			$db = \Secretary\Database::getDBO();
			$query = $db->getQuery(true);
			$query->delete($db->quoteName('#__secretary_repetition'));
			$query->where($db->quoteName('time_id') . ' = ' . (int) $id);
			$query->where($db->quoteName('extension') . ' = ' . $db->quote("times"));
			$query->where($db->quoteName('startTime') . ' = ' . (int) strtotime($created));
			$db->setQuery($query);
			$db->execute();
		}
		
        return;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::batch()
	 */
	public function batch($commands, $pks, $contexts)
	{
		$tks = array();
		
        if (isset($pks['task']))
		{
			$tks = $pks['task'];
		}

		$this->cleanCache();

		return empty($tks)
			? \Secretary\Helpers\Batch::batch($this, 'times', $commands, $pks)
			: \Secretary\Helpers\Batch::batch($this, 'tasks', $commands, $tks);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::delete()
	 */
	/**
	 * Deletes times (cid[]) and tasks (cid[task][]), as AdminModel::delete()
	 * does: false with the reason on the first one that fails.
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::delete()
	 */
	public function delete(&$pks)
	{
		$pks = (array) $pks;
		$tasks = (array) ($pks['task'] ?? array());
		unset($pks['task']);

		// getTable() reads the table from these, which the request set
		$extension = $this->extension;
		$tableName = $this->tableName;

		try
		{
			$this->extension = 'tasks';
			$this->tableName = 'task';
			$table = $this->getTable();
			$user = \Secretary\Joomla::getUser();

			foreach ($tasks as $pk)
			{
				$pk = (int) $pk;

				if (!$table->load($pk))
				{
					$this->setError($table->getError());

					return false;
				}

				// The task's own asset, else the times section's: never the
				// time record that happens to have the task's id. A task of
				// another business is out of reach, as in the list.
				if (
					!\Secretary\Helpers\Access::inActiveBusiness('task', $table)
					|| !$user->authorise('core.delete', \Secretary\Helpers\Access::recordAsset('task', $pk, 'time'))
				)
				{
					\Joomla\CMS\Log\Log::add(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_DELETE_NOT_PERMITTED'), \Joomla\CMS\Log\Log::WARNING, 'jerror');

					return false;
				}

				if (!$table->delete($pk))
				{
					$this->setError($table->getError());

					return false;
				}
			}

			$this->extension = 'times';
			$this->tableName = 'time';

			return empty($pks) || parent::delete($pks);
		}
		finally
		{
			$this->extension = $extension;
			$this->tableName = $tableName;
		}
	}
}
