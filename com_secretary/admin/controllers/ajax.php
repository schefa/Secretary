<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryControllerAjax extends \Joomla\CMS\MVC\Controller\FormController
{

	protected $app;
	protected $input;
	protected static $_secretaryTables = array('documents', 'templates');

	/**
	 * List of tasks 
	 */
	protected static $allowedTasks = array(
		'checkDocumentNumber',
		'documentsSummary',
		'getCurrencySymbol',
		'getField',
		'load',
		'projectTimer',
		'saveProgress',
		'search',
		'searchSubjectLocation',
		'setStates',
		'toggleSidebar',
		'toggleTaxRateColumn',
		'update',
		'updatePermission'
	);

	/**
	 * Constructor
	 */
	public function __construct($config = array())
	{

		$this->app = \Secretary\Joomla::getApplication();
		$this->input = $this->app->input;
		$task = $this->input->getVar('task');

		if (!in_array($task, self::$allowedTasks))
		{
			echo 'Error task - ' . $task;
			die;
		}
		parent::__construct($config);
	}

	/**
	 * Performs an database query
	 * 
	 * @throws Exception
	 * @return boolean
	 */
	public function load()
	{
		$table = $this->input->getVar('table');
		$id = $this->input->getInt('id');
		$document_id = $this->input->getInt('document_id');

		if (!in_array($table, self::$_secretaryTables))
		{
			throw new Exception('Query failure: ' . $table);
			
            return false;
		}

		$canDo = \Secretary\Helpers\Access::getActions($table);
		
        if ($id > 0 && $canDo->get('core.show'))
		{
			$data = Secretary\Database::getQuery($table, $id);

			// Show on the section is inherited by every document, so a
			// customer meant to see their own documents needs the item rule
			// of the list view, or this hands out anyone's document by id.
			if ($table === 'documents' && !(!empty($data) && \Secretary\Helpers\Access::canSee('document', $data)))
			{
				$data = null;
			}

			if ($table === 'templates' && !empty($data) && $document_id > 0)
			{
				// The placeholders are filled from the document and its
				// contact, so the same rule applies to that document.
				$documentRow = Secretary\Database::getQuery('documents', $document_id);

				if (empty($documentRow) || !\Secretary\Helpers\Access::canSee('document', $documentRow))
				{
					$data = null;
				}
				else
				{
					$document = $this->getModel('Document')->getItem($document_id);
					$data->title = \Secretary\Helpers\Templates::transformTitle($data->title, array('subject' => $document->subjectid), $document->templateInfoFields);
					// For the e-mail dialog's textarea, as Documents::emailText() gives it
					$data->text = \Secretary\Utilities\Text::plain(\Secretary\Helpers\Templates::transformText($data->text, array('subject' => $document->subjectid), $document->templateInfoFields));
				}
            }

			if (!empty($data))
			{
				echo json_encode($data);
            }
            else
			{
				echo '';
            }
		}
		$this->app->close();
	}

	public function update()
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		$table = $this->input->getVar('table');
		$itemID = $this->input->getInt('id');
		$data = $this->input->post->get('jform', '', 'RAW');
		$values = $data['fields'];

		if (!isset($table) || !isset($itemID) || !isset($values))
		{
			echo 'Error: No data';
			$this->app->close();
		}

		$section = Secretary\Application::getSingularSection($table);

		if (!in_array($table, self::$_secretaryTables))
		{
			echo ('Query failure: ' . $table);
			$this->app->close();
		}

		// The rule of the edit form for this record, not Edit on the section:
		// that ignores a deny on the record and refuses Edit Own on the
		// user's own records.
		if (!empty($data) && $itemID > 0 && \Secretary\Helpers\Access::allowEdit($section, array('id' => $itemID)))
		{
			$oldFields = Secretary\Database::getQuery($table, $itemID, 'id', 'fields', 'loadResult');

			if ($oldFields = json_decode($oldFields, true))
			{
				$values = array_merge($oldFields, $values);
			}

			$values = \Secretary\Helpers\Items::rebuildFieldsForDocument($values);

			// Update Progress
			$db = \Secretary\Database::getDBO();
			$fields = array($db->qn('fields') . '=' . $db->quote($values));
			$conditions = array($db->qn('id') . '=' . ((int) $itemID));
			$result = $this->_update($table, $fields, $conditions);


			if ($result)
			{
				echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SAVE_SUCCESS');
			}
            else
			{
				echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SAVE_FAILED');
			}
		}
		$this->app->close();
	}

	/**
	 * Save project progress
	 */
	public function saveProgress()
	{
		\Joomla\CMS\Session\Session::checkToken('get') or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		$itemID = $this->app->input->getInt('id');
		$value = $this->app->input->get('value', '', 'float');
		$extension = $this->app->input->getCmd('extension');

		// The progress bar only exists on tasks; without this check a user with
		// core.edit on 'time' could redirect the UPDATE at any #__secretary_<extension> table.
		if ($extension !== 'tasks')
		{
			$this->app->close();
			
            return;
		}

		// The rule of the task form for this task, not Edit on the section.
		if ($itemID > 0 && \Secretary\Helpers\Access::allowEditTask($itemID))
		{
			// Update Progress
			$db = \Secretary\Database::getDBO();
			$fields = array($db->qn('progress') . '=' . ((float) $value));
			$conditions = array($db->qn('id') . '=' . ((int) $itemID));
			$result = $this->_update($extension, $fields, $conditions);
			
            if ($result)
			{
				echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SAVE_SUCCESS');
			}
            else
			{
				echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_SAVE_FAILED');
			}
		}
		$this->app->close();
	}

	public function projectTimer()
	{
		\Joomla\CMS\Session\Session::checkToken('get') or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		$extension = 'tasks';
		$user = \Secretary\Joomla::getUser();
		$action = $this->app->input->getCmd('action');
		$itemID = $this->app->input->getInt('itemID');
		$projectID = $this->app->input->getInt('pid');
		$business = \Secretary\Application::company();

		if ($user->guest || !in_array($action, array('start', 'stop'), true))
		{
			$this->app->close();
		}

		// The timer is for the task's team: the user's contact must be one of
		// its members, and the task one of this project's that the user may see.
		$db = \Secretary\Database::getDBO();
		$task = $db->setQuery(
			$db->getQuery(true)
				->select($db->qn(array('id', 'contacts', 'totaltime')))
				->from($db->qn('#__secretary_tasks'))
				->where($db->qn('id') . ' = ' . (int) $itemID)
				->where($db->qn('projectID') . ' = ' . (int) $projectID)
				->where($db->qn('business') . ' = ' . (int) $business['id'])
		)->loadObject();

		$userContactId = (int) \Secretary\Database::getQuery('subjects', $user->id, 'created_by', 'id', 'loadResult');
		$teamMembers = (!empty($task)) ? (array) json_decode((string) $task->contacts, true) : array();
		$isMember = false;

		foreach ($teamMembers as $member)
		{
			if (is_array($member) && $userContactId > 0 && (int) ($member['id'] ?? 0) === $userContactId)
			{
				$isMember = true;
			}
		}

		if (!$isMember || !$user->authorise('core.show', 'com_secretary.time'))
		{
			$this->app->close();
		}

		if ($action == 'stop')
		{
			// Only a running timer stops: without a start, the time since 1970
			// would be booked.
			$projectTimer = \Secretary\Helpers\Times::getProjectStatus($itemID, $projectID);

			if ($projectTimer->action !== 'start' || empty($projectTimer->created))
			{
				$this->app->close();
			}

			$worktime = max(0, time() - strtotime($projectTimer->created));

			// Update Team Members Worktime
			$new = array();

			foreach ($teamMembers as $idx => $member)
			{
				foreach ($member as $key => $val)
				{
					$new[$idx][$key] = $val;

					if ($new[$idx]['id'] == $userContactId)
					{
						if ($key == 'time')
						{
							$new[$idx][$key] = $val + $worktime;
						}
						else
						{
							$new[$idx]['time'] = $worktime;
						}
					}
				}
			}

			$teamMembers = json_encode($new, JSON_NUMERIC_CHECK);
			$totaltime = $worktime + $task->totaltime;

			// Update Total Time
			$fields = array($db->qn('totaltime') . '=' . intval($totaltime), $db->qn('contacts') . '=' . $db->quote($teamMembers));
			$conditions = array($db->qn('id') . '=' . intval($itemID), $db->qn('projectID') . '=' . intval($projectID));
			$result = $this->_update($extension, $fields, $conditions);

			if ($result)
			{
				echo \Secretary\Helpers\Times::secondsToWorktime($totaltime);
			}
			else
			{
				echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_FAILURE');
			}
		}

		\Secretary\Helpers\Activity::set($extension, $action, $projectID, $itemID, $user->id);
		$this->app->close();
	}

	/**
	 * Get currency symbol for a name
	 */
	public function getCurrencySymbol()
	{
		$term = $this->app->input->getVar('term');
		$symbol = Secretary\Database::getQuery('currencies', Secretary\Utilities::cleaner($term), 'currency', 'symbol', 'loadResult');
		echo $symbol;
		$this->app->close();
	}

	/**
	 * Load data field
	 * Prints result as JSON
	 */
	public function getField()
	{
		$extension = $this->app->input->post->getVar('extension');
		$standard = $this->app->input->post->getString('standard');
		
        if (isset($standard))
		{
			$default = urldecode($standard);
			$default = Secretary\Utilities::cleaner($default, true);
		}
        else
		{
			$default = '';
		}
		$id = $this->app->input->post->getInt('id');
		
        if (!empty($id) && !empty($extension))
		{
			$ret = \Secretary\Helpers\Items::getField($id, $extension, $default);
			
            if (!empty($ret))
			{
				echo json_encode($ret);
            }
		}
		$this->app->close();
	}

	/**
	 * Universal search method
	 * prints JSON result
	 */
	public function search()
	{
		$section = $this->input->getCmd('section');
		$term = $this->input->getString('term');
		$return = '';

		if (in_array($section, ['document_title', 'documents', 'locations', 'products', 'subjects']))
		{
			switch ($section)
			{
				case 'document_title':
					$return = \Secretary\Helpers\Documents::searchTitle($term);
					break;
				case 'documents':
					$return = \Secretary\Helpers\Documents::search($term);
					break;
				case 'locations':
					$extension = $this->input->getCmd('extension');
					
                    if (!empty($term) && !empty($extension))
					{
						$return = \Secretary\Helpers\Locations::search($term, $extension);
					}
					break;
				case 'products':
					$pUsage = $this->input->getInt('u');
					$return = \Secretary\Helpers\Products::search($term, $pUsage);
					break;
				case 'subjects':
					$id = $this->input->getInt('id');
					
                    if (!empty($term))
					{
						$return = \Secretary\Helpers\Subjects::getSubjects($term);
					}
                    elseif ($id > 0)
					{
						$model = $this->getModel('Subject');
						$subject = $model->getItem($id);

						// Same rule as the contacts list: Show alone would hand
						// out any contact's address by id.
						if (!empty($subject->id) && \Secretary\Helpers\Access::canSee('subject', $subject))
						{
							$return = json_encode($subject);
						}
					}
					break;
			}
			echo $return;
		}
		$this->app->close();
	}

	/**
	 * AJAX search for ZIP/location in the contacts table
	 */
	public function searchSubjectLocation()
	{
		$term = $this->input->getString('term');
		$type = $this->input->getCmd('type');
		
        if (!empty($term) && in_array($type, array('zip', 'location')))
		{
			$ret = \Secretary\Helpers\Subjects::searchLocations($term, $type);
			
            if (!empty($ret))
			{
				echo $ret;
            }
		}
		$this->app->close();
	}

	/**
	 * Sets status on runtime
	 */
	public function setStates()
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		$id = $this->input->post->getInt('id');
		$view = $this->input->post->getCmd('section');
		$user = \Secretary\Joomla::getUser();

		// The lists with a status button. The section names the table, so any
		// other value would change the state of any Secretary table.
		if (!in_array($view, array('documents', 'folders', 'locations', 'subjects', 'templates'), true))
		{
			$this->app->close();
		}

		$singleView = \Secretary\Application::getSingularSection($view);
		$new = \Secretary\Database::getQuery($view, $id);

		if (empty($new) || !\Secretary\Helpers\Access::inActiveBusiness($singleView, $new))
		{
			$this->app->close();
		}

		// The rule of the list buttons: Edit, Edit State, or Edit Own on an
		// item of the user's, on the item's asset or else its section's.
		$asset = \Secretary\Helpers\Access::recordAsset($singleView, $id);
		$canChange = $user->authorise('core.edit', $asset)
			|| $user->authorise('core.edit.state', $asset)
			|| (isset($new->created_by) && $user->id > 0 && (int) $user->id === (int) $new->created_by && $user->authorise('core.edit.own', $asset));

		if ($canChange)
		{
			$db = Secretary\Database::getDBO();
			$db->setQuery("SELECT " . $db->qn("closeTask") . " FROM " . $db->qn("#__secretary_status") . "
                    WHERE id = (SELECT state FROM " . $db->qn("#__secretary_" . $db->escape($view)) . " WHERE id = " . (int) $id . ") ");
			$closeTask = $db->loadResult();

			// No status row for the current state: leave the item as it is.
			if ($closeTask !== null)
			{
				$query = $db->getQuery(true);
				$query->update($db->quoteName('#__secretary_' . $db->escape($view)))
					->set($db->quoteName('state') . ' = ' . (int) $closeTask)
					->where($db->quoteName('id') . ' = ' . (int) $id);

				$db->setQuery($query);
				$db->execute();
			}

			// Item
			$new = \Secretary\Database::getQuery($view, $id, 'id', '*', 'loadObject', true);
		}

		// Print Button
		$stateItem = \Secretary\Database::getQuery('status', $new->state, 'id', 'title AS status_title,icon,description AS tooltip,class');
		$state = ['title' => $stateItem->status_title, 'class' => $stateItem->class, 'description' => $stateItem->tooltip, 'icon' => $stateItem->icon];

		echo Secretary\HTML::_('status.state', $new, 0, $view, $canChange, $state);

		$this->app->close();
	}

	/**
	 * The sums by status beside the documents list, for the list's filters:
	 * the list asks for them again after a status button changed a document.
	 * The category, location and currency come with the request, as they do
	 * for the list; the others are kept in the session.
	 */
	public function documentsSummary()
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		// With the request, or the model would not read its filters
		$model = $this->getModel('Documents', '', array('ignore_request' => false));

		// The rule of the list view
		if (\Secretary\Helpers\Access::getActions('documents')->get('core.show') || $model->itemsFilter > 0)
		{
			$report = $model->getSummary();
			echo Secretary\HTML::_('documents.summary', $report['data'], $report['totat_amount'], (string) $model->getState('filter.state'));
		}

		$this->app->close();
	}

	/**
	 * Test on runtime if document number is available.
	 *
	 * For the document form only: the answer names numbers of documents the
	 * user may not see, so it goes to users who may create documents (or edit
	 * the given one), and only for a document category of the active business.
	 */
	public function checkDocumentNumber()
	{
		// Encoded as the form's filter stores it (see document.xml), so that
		// "RE-12" or "R&D-1" are compared with what was saved.
		$nr = \Secretary\Utilities::cleaner((string) $this->input->getRaw('nr'));
		$catid = $this->input->getInt('catid');
		$id = $this->input->getInt('id');

		$folder = (!empty($catid)) ? \Secretary\Database::getQuery('folders', $catid, 'id', 'id,business,extension') : null;
		$allowed = !empty($folder) && $folder->extension === 'documents'
			&& \Secretary\Helpers\Access::inActiveBusiness('folder', $folder)
			&& ($id > 0
				? \Secretary\Helpers\Access::allowEdit('document', array('id' => $id))
				: \Secretary\Joomla::getUser()->authorise('core.create', 'com_secretary.document'));

		if ($allowed && !empty($nr))
		{
			$usedNr = \Secretary\Helpers\Documents::getDoubleCategoryNumber($nr, (int) $catid, $id);
			
            if (!empty($usedNr))
			{
				echo '<div class="secretary-message secretary-message-warning number-in-use"><span class="tiny-text">' . \Joomla\CMS\Language\Text::_('COM_SECRETARY_ERROR_DOUBLE_NO') . '</span><ul>';

				// The numbers around a plain number, taken or free. The values
				// are HTML-encoded already (see cleaner()).
				if (ctype_digit($nr))
				{
					$used = array_map('intval', $usedNr);

					for ($i = max(1, (int) $nr - 5); $i <= (int) $nr + 5; $i++)
					{
						echo '<li>' . (in_array($i, $used, true)
							? '<span class="no-is-used">' . $i . '</span>'
							: '<span class="no-is-free">' . \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_THIS_IS_FREE', $i) . '</span>') . '</li>';
					}
				}
				else
				{
					echo '<li><span class="no-is-used">' . $nr . '</span></li>';
				}

				echo '</ul></div>';
			}
		}

		$this->app->close();
	}

	/**
	 * Hide or show sidebar menu and save current setting in the user session
	 */
	public function toggleSidebar()
	{
		$value = $this->input->getInt('v');
		$this->app->setUserState('filter.toggleSidebar', $value);
		$this->app->close();
	}

	/**
	 * Hide or show the tax rate column in document view and save current setting in the user session
	 */
	public function toggleTaxRateColumn()
	{
		$value = $this->input->getInt('v', 1);
		$this->app->setUserState('filter.toggleTaxRateColumn', $value);
		$this->app->close();
	}

	/**
	 * Method to update permission and assets table 
	 */
	public function updatePermission()
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		$user = \Secretary\Joomla::getUser();
		
        if ($user->authorise('core.admin', 'com_secretary'))
		{
			$db = \Secretary\Database::getDBO();

			$rules = array();
			$input = $this->app->input->post;
			$section = $input->getVar('section');
			$action = $input->getString('action');
			$group = $input->getVar('group');
			$value = $input->getInt('value');

			// A section of the permission grid; its asset, created in its place
			// in the tree if missing.
			$sections = array_diff_key(\Secretary\Application::$sections, array('system' => 1, 'item' => 1));
			$assetName = ($section === 'component') ? 'com_secretary' : 'com_secretary.' . $section;
			$asset = new \Joomla\CMS\Table\Asset($db);

			if (!is_string($section) || !isset($sections[$section])
				|| !$asset->load(\Secretary\Assets::sectionId($section)) || $asset->name !== $assetName)
			{
				$this->app->close();
			}

			// Get current rules
            if (!empty($asset->rules))
			{
                $rules = (array) json_decode($asset->rules, true);
				
                foreach ($rules as $rule => $gr_array)
                {
					$rules[$rule] = (array) $gr_array;
                }
            }

			// Set action if not exists
            if (!isset($rules[$action]))
			{
                $rules[$action] = array();
            }

			unset($rules[$action]['' . $group]);

			// Save Value only if yes or no, 1 or 0
            if ($value < 2)
			{
                $rules[$action][$group] = $value;
            }

			$asset->rules = json_encode($rules);
			$asset->store();

			// Set Rules for secretary_settings
			\Secretary\Helpers\Access::updateSecretaryRules();
		}

		$this->app->close();
	}

	private function _update($section, $fields, $conditions)
	{
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);
		$query->update($db->quoteName('#__secretary_' . $db->escape($section)));
		$query->set($fields);
		$query->where($conditions);
		$db->setQuery($query);
		$result = $db->execute();
		
        return $result;
	}
}