<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;

use Secretary\Exception;
use DateTime;
use stdClass;

defined('_JEXEC') or die;

class Times
{

	public static function secondsToWorktime($seconds, $format = 'h')
	{
		$hours = round(($seconds / 3600), 2);
		$result = $hours . ' h';
		
        return $result;
	}

	public static function getWeekOfDayMonth($day, $month, $year)
	{
		$ddate = $year . '-' . $month . '-' . $day;
		$date = new DateTime($ddate);
		
        return $date->format("W");
	}

	public static function getProjectStatus($itemID, $projectID)
	{
		$status = '';
		$business = \Secretary\Application::company();
		
        if (isset($itemID))
		{
			// Project Timer
			$user = \Secretary\Joomla::getUser();
			$db = \Secretary\Database::getDBO();
			$query = $db->getQuery(true);
			$query->select($db->qn(array('id', 'action', 'created')))
				->from($db->qn('#__secretary_activities'))
				->where($db->qn('extension') . '= ' . $db->quote("tasks"))
				->where($db->qn('created_by') . '=' . (int) $user->id)
				->where($db->qn('itemID') . '=' . (int) $itemID)
				->where($db->qn('catid') . '=' . (int) $projectID)
				->where($db->qn('business') . "=" . intval($business['id']))
				->where('(' . $db->qn('action') . ' = ' . $db->quote('start') . ' OR ' . $db->qn('action') . ' = ' . $db->quote('stop') . ')')
				->order('created DESC');

			$db->setQuery($query);
			$status = $db->loadObject();
		}

		if (empty($status))
		{
			$status = new \Joomla\CMS\Object\CMSObject;
			$status->id = 0;
			$status->action = 'stop';
			$status->created = NULL;
		}

		return $status;
	}

	public static function cleanRepetitions($id = '', $created = NULL)
	{
		if (!empty($id))
		{
			$db = \Secretary\Database::getDbo();
			$query = $db->getQuery(true);
			$query->delete($db->qn('#__secretary_repetition'));
			$query->where($db->qn('time_id') . ' = ' . (int) $id);
			$query->where($db->qn('extension') . ' = ' . $db->quote("documents"));
			$query->where($db->qn('startTime') . ' = ' . (int) strtotime($created));
			$db->setQuery($query);
			$db->execute();
		}
		
        return;
	}

	public static function getMonthname($id = null)
	{

		if (!empty($id))
		{
			$dateObj = DateTime::createFromFormat('!m', $id);
			$result = $dateObj->format('F');
		}
        else
		{
			$result = array();
			
            for ($m = 1; $m <= 12; $m++)
			{
				$month = date('F', mktime(0, 0, 0, $m, 1, date('Y')));
				$result[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $m, $month);
            }
		}
		
        return $result;
	}

	public static function getWeekDayname($id = null)
	{
		if (!empty($id))
		{
			$result = date('D', strtotime("Sunday +{$id} days"));
		}
        else
		{
			$result = array();
			
            foreach ($rows as $key => $value)
			{
				$result[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $key, \Joomla\CMS\Language\Text::_($value));
            }
		}
		
        return $result;
	}

	public static function getIsoWeeksInYear($year)
	{
		$date = new DateTime;
		$date->setISODate($year, 53);
		$weeks = ($date->format("W") === "53" ? 53 : 52);
		
        return array_combine(range(1, $weeks), range(1, $weeks));
	}

	public static function getTimesToolbar($task)
	{

		$array = array();
		$array[] = array('link' => 'index.php?option=com_secretary&view=times&section=week', 'title' => 'COM_SECRETARY_TIMES_WEEKS_VIEW');
		$array[] = array('link' => 'index.php?option=com_secretary&view=times&section=month', 'title' => 'COM_SECRETARY_TIMES_MONTH_VIEW');
		$array[] = array('link' => 'index.php?option=com_secretary&view=times&section=year', 'title' => 'COM_SECRETARY_TIMES_YEARS_VIEW');
		// $array[] = array( 'link'=>'index.php?option=com_secretary&view=events&section=day', 'title'=>'COM_SECRETARY_TIMES_DAY_VIEW' );

		$result = '';
		
        for ($x = 0; $x < count($array ?? []); $x++)
		{
			$active = '';
			
            if ($task && strpos($array[$x]['link'], $task) !== false)
			{
				$active = ' active';
            }
			$result .= '<a href="' . \Joomla\CMS\Router\Route::_($array[$x]['link']) . '" class="secretary-btn' . $active . '">' . \Joomla\CMS\Language\Text::_($array[$x]['title']) . '</a>';
		}

		return $result;
	}

	public static function getLookAfterRepetitions($extension = 'documents', $date = NULL, $ids = array())
	{

		// Format should be Y-m-d; due on that day, whatever the time
		if (is_null($date))
		{
			$date = date('Y-m-d');
		}
		$nextTime = strtotime('+1 day', strtotime($date)) - 1;

		// Without ids every due repetition is returned; ids that are all
		// invalid must not fall through to that.
		$repetitionIds = \Secretary\Database::ids($ids);

		if (!empty($ids) && empty($repetitionIds))
		{
			return array();
		}

		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);

		// Select
		$query->select("r.*,r.id as repetition_id");
		$query->from($db->qn('#__secretary_repetition', 'r'));

		// Join extension
		$query->select("item.*");
		$query->leftJoin($db->qn('#__secretary_' . $db->escape($extension), 'item') . ' ON item.id = r.time_id');

		// Join category
		$query->select("category.title as category_title");
		$query->leftJoin($db->qn('#__secretary_folders', 'category') . ' ON category.id = item.catid');

		if ($extension === 'documents')
		{
			// Join contact
			$query->select("CONCAT_WS(' ', firstname, lastname) as contact");
			$query->leftJoin($db->qn('#__secretary_subjects', 'subject') . ' ON subject.id = item.subjectid');

			// Join currency
			$query->select('cur.symbol as currencySymbol');
			$query->leftJoin('#__secretary_currencies AS cur ON item.currency = cur.currency');
		}

		if (!empty($repetitionIds))
		{
			$query->whereIn($db->qn('r.id'), $repetitionIds);
		}

		// Repetitions of records of the active business only, as in their lists.
		$business = \Secretary\Application::company();
		$query->where($db->qn('item.business') . ' = ' . (int) ($business['id'] ?? 0));

		$query->where($db->qn("r.extension") . " =" . $db->quote($extension));
		// Due: its next copy is today or earlier, and not past its end
		$query->where($db->qn("r.nextTime") . " <=" . (int) $nextTime);
		$query->where($db->qn("r.nextTime") . " <= " . $db->qn("r.endTime"));
		$query->order($db->qn("r.startTime") . " ASC");

		$db->setQuery($query);
		
        return $db->loadObjectList();
	}

	/**
	 * The ids among $ids of repetitions of $extension ('documents', 'times')
	 * whose record is in the active business, for actions on repetitions
	 * picked in a popup (see getLookAfterRepetitions()).
	 *
	 * @param   string  $extension  Table of the repeated records
	 * @param   mixed   $ids        Repetition ids as posted
	 *
	 * @return  integer[]
	 */
	public static function repetitionIdsInActiveBusiness($extension, $ids)
	{
		$ids = \Secretary\Database::ids($ids);

		if (empty($ids) || !in_array($extension, array('documents', 'times'), true))
		{
			return array();
		}

		$business = \Secretary\Application::company();
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true)
			->select($db->qn('r.id'))
			->from($db->qn('#__secretary_repetition', 'r'))
			->innerJoin($db->qn('#__secretary_' . $extension, 'item') . ' ON ' . $db->qn('item.id') . ' = ' . $db->qn('r.time_id'))
			->whereIn($db->qn('r.id'), $ids)
			->where($db->qn('r.extension') . ' = ' . $db->quote($extension))
			->where($db->qn('item.business') . ' = ' . (int) ($business['id'] ?? 0));

		return array_map('intval', $db->setQuery($query)->loadColumn());
	}

	/**
	 * Until when repetitions are due now: the end of today. Their copies are
	 * due on their day, whatever the time a repetition keeps (an event's).
	 *
	 * @return  integer  Timestamp
	 */
	public static function dueUntil()
	{
		return strtotime('tomorrow') - 1;
	}

	/**
	 * The dates of the copies a repetition makes from its next one on, up to
	 * $until and never past its own end.
	 *
	 * @param   object   $repetition  A row of getLookAfterRepetitions()
	 * @param   integer  $until       Timestamp; null for its end
	 *
	 * @return  integer[]  Timestamps
	 */
	public static function repetitionDates($repetition, $until = null)
	{
		$end   = (int) $repetition->endTime;
		$until = ($until === null) ? $end : min((int) $until, $end);
		$next  = (int) $repetition->nextTime;
		$dates = array();

		while ($next <= $until)
		{
			$dates[] = $next;
			$following = strtotime((string) $repetition->int_in_words, $next);

			// An interval that does not move on would never end the loop
			if ($following === false || $following <= $next)
			{
				break;
			}

			$next = $following;
		}

		return $dates;
	}

	/**
	 * The number of a document's next copy: "<its number>-<n>", n counting on
	 * after the copies in its folder, so that a later run of its repetition
	 * does not try the numbers of an earlier one again.
	 *
	 * @param   object  $document  The repeated document
	 *
	 * @return  string
	 */
	protected static function nextCopyNumber($document)
	{
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true)
			->select($db->qn('nr'))
			->from($db->qn('#__secretary_documents'))
			->where($db->qn('business') . ' = ' . (int) $document->business)
			->where($db->qn('catid') . ' = ' . (int) $document->catid)
			->where($db->qn('nr') . ' LIKE ' . $db->quote($db->escape($document->nr . '-', true) . '%', false));

		// As stored, HTML-encoded like the number they continue
		return Numbering::next($document->nr . '-{CNT}', $db->setQuery($query)->loadColumn());
	}

	/**
	 * The projects of the active business, for the lists to pick one from.
	 *
	 * @return  object[]  id and title
	 */
	public static function getProjects()
	{
		$business = \Secretary\Application::company();

		return \Secretary\Database::getObjectList('times', array('id', 'title'), array(
			'extension = ' . \Secretary\Database::getDBO()->quote('projects'),
			'business = ' . (int) ($business['id'] ?? 0),
		));
	}

	/**
	 * A record's repetition as the forms post it and as its fields store it:
	 * whether it repeats, how many entries, every how many units and which
	 * unit. The numbers come back as numbers and the unit as one the forms
	 * offer, whatever was posted or stored, since they are put into the
	 * forms and into the date of the next entry as they are.
	 *
	 * @param   mixed  $repetition  check, endTime, zyklus and type
	 *
	 * @return  array
	 */
	public static function repetitionSettings($repetition)
	{
		$repetition = (array) $repetition;
		$type       = $repetition['type'] ?? '';

		return array(
			'check'   => ((int) ($repetition['check'] ?? 0) === 1) ? 1 : 0,
			'endTime' => max(0, (int) ($repetition['endTime'] ?? 0)),
			'zyklus'  => max(0, (int) ($repetition['zyklus'] ?? 0)),
			'type'    => in_array($type, array('days', 'weeks', 'months'), true) ? $type : 'days',
		);
	}

	public static function saveRepetition($extension, $id, $created, $repetition, $zyklus = false)
	{


		$table = '#__secretary_repetition';
		
        if ($zyklus == false)
		{
			$zyklus = '+' . $repetition['zyklus'] . ' ' . $repetition['type'];
		}


		$startTime = strtotime($created);
		$nextTime = strtotime($zyklus, $startTime);
		$nextInt = $nextTime - $startTime;
		
        if (!empty($repetition))
		{
			$endTime = strtotime('+' . ($repetition['zyklus'] * $repetition['endTime']) . ' ' . $repetition['type'], $startTime);
		}

		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);
		$sql = $db->getQuery(true);

		$query->select("*");
		$query->from($table);
		$query->where($db->qn('extension') . '=' . $db->quote($extension));
		$query->where($db->qn('time_id') . '=' . (int) $id);

		$db->setQuery($query);
		$saved = $db->loadObject();

		if (!empty($saved) && $saved->time_id > 0)
		{
			$sql->update($table);
			$sql->set($db->qn('startTime') . ' = ' . (int) $startTime);
			$sql->set($db->qn('nextTime') . ' = ' . (int) $nextTime);
			
            if (!empty($endTime))
			{
				$sql->set('endTime = ' . (int) $endTime);
			}

			$sql->set($db->qn('intervall') . ' = ' . (int) $nextInt);
			$sql->set($db->qn('int_in_words') . ' = ' . $db->quote($zyklus));
			$sql->where($db->qn('time_id') . ' = ' . (int) $id);
			$sql->where($db->qn('extension') . ' =' . $db->quote($extension));

			try
			{
				$db->setQuery($sql);
				$db->execute();
			}
            catch (\Exception $e)
			{
				throw new \Exception($e->getMessage());
			}
		}
        else
		{
			$object = new stdClass;
			$object->time_id = $id;
			$object->startTime = $startTime;
			$object->nextTime = $nextTime;
			$object->extension = $extension;
			
            if (!empty($endTime))
			{
				$object->endTime = $endTime;
            }
			$object->intervall = $nextInt;
			$object->int_in_words = $zyklus;
			$object->time_id = $id;
			$object->time_id = $id;

			try
			{
				$result = $db->insertObject($table, $object);
            }
            catch (Exception $e)
			{
				throw new Exception($e->getMessage());
            }
			// $newId = $dbaseConnection->insertid();
		}
		
        return true;
	}

	/**
	 * Creates the due copies of repeated records, up to today.
	 *
	 * @param   string  $extension  'documents' or 'times'
	 * @param   array   $ids        Repetition ids; all due ones without
	 *
	 * @return  array  The message and its type ('warning' when a copy failed)
	 */
	public static function updateRepetitions($extension, $ids = array())
	{
		// Naive Loesung
		\Joomla\CMS\Table\Table::addIncludePath(SECRETARY_ADMIN_PATH . '/models/tables');
		$section = \Secretary\Application::getSingularSection($extension);
		$table = \Joomla\CMS\Table\Table::getInstance($section, "SecretaryTable");

		// Alle wo ein Update nötig ist
		$results = self::getLookAfterRepetitions($extension, null, $ids);

		$until = self::dueUntil();
		$user = \Secretary\Joomla::getUser();

		$msgResult = array();
		$made = 0;
		$failed = array();

		// Each repetition makes the copies due up to today, within its own end
		foreach ($results as $result)
		{
			if ($extension == 'times')
			{
				$nextEndTime = strtotime($result->int_in_words, strtotime($result->endDate));
			}

			$entries = array();

			foreach (self::repetitionDates($result, $until) as $date)
			{
				$result->nextTime = $date;

				// Erzeugen einer fast identischen Kopie
				$data = (array) $result;

				if (!empty($data['fields']))
				{
					$fields = json_decode($data['fields']);
					
                    if (isset($fields->repetition))
					{
						unset($fields->repetition);
					}
					$data['fields'] = json_encode($fields);
				}

				switch ($extension)
				{
					case 'documents':
						$data['id'] = '';
						$data['accounting_id'] = 0;
						$data['nr'] = self::nextCopyNumber($result);
						$data['createdEntry'] = $result->nextTime;
						$data['created'] = date('Y-m-d', $result->nextTime);
						$data['created_by'] = $user->id;
						$entry = $data['nr'];
						break;

					case 'times':
						$data['id'] = '';
						$data['created'] = date('Y-m-d H:i:s');
						$data['created_by'] = $user->id;
						$data['startDate'] = date('Y-m-d H:i:s', $result->nextTime);
						$data['endDate'] = date('Y-m-d H:i:s', $nextEndTime);
						$nextEndTime = strtotime($result->int_in_words, $nextEndTime);
						$entry = $data['title'] . ' (' . date(\Joomla\CMS\Language\Text::_('DATE_FORMAT_LC4'), $result->nextTime) . ')';
						break;
				}

				// A copy that cannot be saved stops this repetition at its
				// date, so that it stays due instead of skipping the period.
				if (!$table->save($data))
				{
					$failed[] = htmlspecialchars($entry, ENT_QUOTES, 'UTF-8') . ': ' . $table->getError();
					break;
				}

				$entries[] = htmlspecialchars($entry, ENT_QUOTES, 'UTF-8');

				$result->startTime = $date;
			}

			// One line per repetition: its first and its last copy
			if (!empty($entries))
			{
				$made += count($entries);
				$msgResult[] = (count($entries) > 1) ? reset($entries) . ' &ndash; ' . end($entries) : reset($entries);
			}

			// Update der Wiederholungstabelle
			self::saveRepetition($extension, $result->time_id, date('Y-m-d', $result->startTime), false, $result->int_in_words);
		}

		// Only documents have numbers to look after
		$saved = ($extension == 'times') ? 'COM_SECRETARY_REPETITION_SAVED_TIMES' : 'COM_SECRETARY_REPETITION_SAVED';

		if (empty($msgResult))
		{
			$msg = \Joomla\CMS\Language\Text::sprintf($saved, 0) . '<br>' . \Joomla\CMS\Language\Text::_("COM_SECRETARY_REPETITION_NON");
		}
        else
		{
			$msg = \Joomla\CMS\Language\Text::sprintf($saved, $made) . '<br>' . implode("<br>", $msgResult);
		}

		if (!empty($failed))
		{
			$msg .= '<br>' . \Joomla\CMS\Language\Text::_('COM_SECRETARY_REPETITION_NOT_SAVED') . '<br>' . implode('<br>', $failed);
		}

        return array($msg, empty($failed) ? 'message' : 'warning');
	}

	public static function getTimeColor($fieldss)
	{
		$result = "";
		
        if ($fields = json_decode($fieldss))
		{
			foreach ($fields as $field)
			{
				if (is_array($field) && isset($field[3]) && ($field[3] == 'timeColor' || $field[3] == 'color'))
				{
					$result = 'background-color:' . trim($field[2]) . ';';
				}
            }
		}
		
        return $result;
	}

	public static function reorderTasks($oldItems, $getOrdered = FALSE)
	{
		// Preprocess the list of items to find ordering divisions.
		$result = array();

		// Items in correct order
		// There's a bug with array (slice), so we need to do it naive
		$ordered = "";

		// dummy
		$items = array();

		// parent ids
		$levelParentIds = array();
		
        foreach ($oldItems as $item)
		{
			$ordered .= '-' . $item->id . '-';
			$items[$item->id] = $item;
			$levelParentIds[$item->level][$item->parentID][] = $item->id;
		}

		// sort by level
		ksort($levelParentIds);

		// Loop parent ids
		if (!empty($levelParentIds))
		{
			foreach ($levelParentIds as $level => $parentIds)
			{
				foreach ($parentIds as $pid => $childIds)
				{
					// Search value parent_id
					$search = '-' . (string) $pid . '-';
					// Length
					$searchlen = strlen($search);
					// Position found or nah?
					// Found : There are childs 
					if (strpos($ordered, $search) !== false)
					{
						// Loop through childs
						foreach ($childIds as $childId)
						{
							// Input value
							$input = '-' . $childId . '-';

							// First Remove
							$ordered = str_replace($input, "", $ordered);

							// Insert but search new structure
							$newPos = strpos($ordered, $search);
							$ordered = substr_replace($ordered, $input, ($newPos + $searchlen), 0);
						}
					}
				}
			}
		}

		// Finalize
		$ordered = array_filter(explode("-", $ordered));
		
        if ($getOrdered)
		{
			// Returns the reordered Ids of all Items
			return array_values($ordered);
		}
        else
		{
			// Returns the reordered items
			foreach ($ordered as $id)
			{
				$result[] = $items[$id];
            }
			
            return $result;
		}
	}

	/**
	 * Copies tasks into a project. Each copy is stored through the task table,
	 * so that it gets an asset of its own with the original's rules, as a task
	 * saved in its form does. A copy's parent is the copy of its parent, or
	 * none when its parent is not among the tasks copied.
	 *
	 * @param   object[]  $tasks      Rows of #__secretary_tasks
	 * @param   integer   $projectID  The project the copies go into
	 *
	 * @return  string[]  The errors of copies that could not be stored
	 */
	public static function copyTasks(array $tasks, $projectID)
	{
		$db     = \Secretary\Database::getDBO();
		$copies = array();
		$errors = array();

		foreach ($tasks as $task)
		{
			$copy = \Joomla\CMS\Table\Table::getInstance('Task', 'SecretaryTable');

			foreach (get_object_vars($task) as $column => $value)
			{
				if ($column !== 'id' && $column !== 'asset_id')
				{
					$copy->$column = $value;
				}
			}

			$copy->projectID = (int) $projectID;
			$copy->setRules(\Secretary\Assets::ownRules('com_secretary.task.' . (int) $task->id));

			if (!$copy->store())
			{
				$errors[] = $copy->getError();

				continue;
			}

			$copies[(int) $task->id] = (int) $copy->id;
		}

		foreach ($tasks as $task)
		{
			$parentID = (int) $task->parentID;

			if ($parentID > 0 && isset($copies[(int) $task->id]))
			{
				$db->setQuery(
					$db->getQuery(true)
						->update($db->quoteName('#__secretary_tasks'))
						->set($db->quoteName('parentID') . ' = ' . (int) ($copies[$parentID] ?? 0))
						->where($db->quoteName('id') . ' = ' . $copies[(int) $task->id])
				)->execute();
			}
		}

		return $errors;
	}

	protected static $getProjectTasks = array();
	public static function getProjectTasks($pid, $parentID = 0)
	{

		if (empty(self::$getProjectTasks[$pid]))
		{
			$tasks = array();
			$app = \Secretary\Joomla::getApplication();
			$db = \Secretary\Database::getDbo();

			// Alle Aufgaben des Projekts
			$sql = $db->getQuery(true);
			$sql->select($db->qn(array('id', 'projectID', 'parentID', 'level', 'title', 'ordering', 'progress', 'contacts', 'startDate', 'endDate', 'calctime', 'totaltime', 'fields')))
				->from($db->qn('#__secretary_tasks'))
				->where($db->qn('projectID') . ' = ' . (int) $pid)
				->order('ordering ASC');

			// Filter by search in title
			$search = $app->getUserStateFromRequest('com_secretary.times.filter.search', 'filter_search');
			;
			
            if (!empty($search))
			{
				$sql->where(\Secretary\Database::contains(array('title', 'text'), $search));
			}

			$db->setQuery($sql);
			$tasks = $db->loadObjectList();

			//$tasks = self::reorderTasks($tasks);

			$count = 0;
			$worktime = 0;
			
            foreach ($tasks as $result)
			{
				if (!empty($result->fields))
				{
					$result->timeColor = self::getTimeColor($result->fields);
                }
				$worktime += $result->totaltime;
				$count++;
			}
			$tasks['worktime'] = $worktime;
			$tasks['count'] = $count;

			self::$getProjectTasks[$pid] = $tasks;
		}
		
        return self::$getProjectTasks[$pid];
	}

	/**
	 * Whether the current user can sign up for an event: the rule of the
	 * form in the event's single view, which subscription() enforces.
	 *
	 * Only events take sign-ups, and only with a number of places
	 * (maxContacts) set. The user must see the event (active business, Show)
	 * and hold its access level, must not be signed up with their own contact
	 * yet, and a place must be left.
	 *
	 * @param   object  $event  Row of #__secretary_times
	 *
	 * @return  string  'open', or why not: 'none' (no sign-up for this item),
	 *                  'denied', 'attending' or 'full'
	 */
	public static function subscriptionState($event)
	{
		if (empty($event->id) || ($event->extension ?? '') !== 'events' || (int) ($event->maxContacts ?? 0) < 1)
		{
			return 'none';
		}

		$levels = array_map('intval', \Secretary\Joomla::getUser()->getAuthorisedViewLevels());

		if (!Access::show('time', (int) $event->id, (int) $event->created_by) || !in_array((int) $event->access, $levels, true))
		{
			return 'denied';
		}

		$attendees = self::attendeeIds($event->contacts);
		$contactId = Access::userContactId();

		if ($contactId > 0 && in_array($contactId, $attendees, true))
		{
			return 'attending';
		}

		return (count($attendees) < (int) $event->maxContacts) ? 'open' : 'full';
	}

	/**
	 * The attendees of an event that still exist as contacts, as its single
	 * view lists and counts them.
	 *
	 * @param   string|null  $contacts  The event's contacts column (JSON)
	 *
	 * @return  integer[]
	 */
	protected static function attendeeIds($contacts)
	{
		$ids = array();

		foreach ((json_decode($contacts ?? '', true) ?: array()) as $contact)
		{
			if (is_array($contact) && (int) ($contact['id'] ?? 0) > 0)
			{
				$ids[] = (int) $contact['id'];
			}
		}

		if (empty($ids))
		{
			return array();
		}

		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true)
			->select($db->qn('id'))
			->from($db->qn('#__secretary_subjects'))
			->where($db->qn('id') . ' IN (' . implode(',', array_unique($ids)) . ')');

		return array_map('intval', $db->setQuery($query)->loadColumn());
	}

	/**
	 * Signs the current user up for an event (task time.subscription).
	 *
	 * The event comes from the form of its single view, under the rule of
	 * subscriptionState(). A user with a contact of their own (see
	 * Access::userContactId()) signs up with it. Anyone else signs up with the
	 * name and e-mail address typed into the form, from which a contact is
	 * created; a logged-in user owns it, so the next sign-up finds it.
	 *
	 * @return  array  [message, message type, the event to go back to or
	 *                 null if it cannot be shown]
	 */
	public static function subscription()
	{
		\Joomla\CMS\Table\Table::addIncludePath(SECRETARY_ADMIN_PATH . '/models/tables');

		$input = \Secretary\Joomla::getApplication()->input;
		$id    = (int) \Secretary\Security::encryptor('open', $input->getString('id'));
		$event = \Joomla\CMS\Table\Table::getInstance('Time', 'SecretaryTable');

		if ($id < 1 || !$event->load($id) || !Access::show('time', (int) $event->id, (int) $event->created_by))
		{
			return array(\Joomla\CMS\Language\Text::_('COM_SECRETARY_NOT_FOUND') . ': ' . \Joomla\CMS\Language\Text::_('COM_SECRETARY_EVENT'), 'error', null);
		}

		$refused = self::subscriptionRefused(self::subscriptionState($event), $event);

		if ($refused !== null)
		{
			return $refused;
		}

		$created   = false;
		$contactId = Access::userContactId();

		if ($contactId < 1)
		{
			$name  = self::splitName($input->getString('cname', ''));
			$email = trim($input->getString('cemail', ''));

			if (!filter_var($email, FILTER_VALIDATE_EMAIL))
			{
				return array(\Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL_INVALID'), 'warning', $event);
			}

			$contactId = self::findAttendee($event, $name, $email);

			if ($contactId < 1)
			{
				$contactId = self::createAttendee($event, $name, $email);

				if (is_string($contactId))
				{
					return array($contactId, 'warning', $event);
				}
				$created = true;
			}
		}

		if (self::addAttendee($event, $contactId))
		{
			return self::subscriptionRefused('attending', $event);
		}

		// The last place went to someone else meanwhile: a contact made for
		// this sign-up has no other use.
		if ($created)
		{
			\Joomla\CMS\Table\Table::getInstance('Subject', 'SecretaryTable')->delete($contactId);
		}

		return self::subscriptionRefused('full', $event);
	}

	/**
	 * Adds a contact to an event's attendees while a place is left.
	 *
	 * Compare and set on the contacts column: a sign-up (or an edit of the
	 * event) that came in between is kept, and the places are counted again.
	 * Each retry follows a change by someone else, so it ends; the bound only
	 * guards against an endless stream of edits.
	 *
	 * @param   \Joomla\CMS\Table\Table  $event      The event, reloaded on a conflict
	 * @param   integer                  $contactId  The contact
	 *
	 * @return  boolean  Whether the contact attends; false if no place is left
	 */
	protected static function addAttendee($event, $contactId)
	{
		$db = \Secretary\Database::getDBO();

		for ($try = 0; $try < 20; $try++)
		{
			$attendees = self::attendeeIds($event->contacts);

			if (in_array($contactId, $attendees, true))
			{
				return true;
			}

			if (count($attendees) >= (int) $event->maxContacts)
			{
				return false;
			}

			$contacts = json_decode($event->contacts ?? '', true) ?: array();
			$contacts[] = array('id' => $contactId, 'note' => '');

			$query = $db->getQuery(true)
				->update($db->qn($event->getTableName()))
				->set($db->qn('contacts') . ' = ' . $db->quote(json_encode(array_values($contacts), JSON_NUMERIC_CHECK)))
				->where($db->qn('id') . ' = ' . (int) $event->id)
				->where(($event->contacts === null) ? $db->qn('contacts') . ' IS NULL' : $db->qn('contacts') . ' = ' . $db->quote($event->contacts));
			$db->setQuery($query)->execute();

			if ($db->getAffectedRows() > 0)
			{
				return true;
			}

			$event->load($event->id);
		}

		return false;
	}

	/**
	 * The answer of subscription() for a state of subscriptionState() other
	 * than 'open'; 'attending' is the success.
	 *
	 * @param   string  $state  State
	 * @param   object  $event  The event
	 *
	 * @return  array|null  [message, type, event], null for 'open'
	 */
	protected static function subscriptionRefused($state, $event)
	{
		switch ($state)
		{
			case 'open':
				return null;

			case 'attending':
				return array(\Joomla\CMS\Language\Text::_('COM_SECRETARY_TIME_SUBSCRIPTION_SUCCESS'), 'message', $event);

			case 'full':
				$reason = \Joomla\CMS\Language\Text::_('COM_SECRETARY_TIME_ENOUGH_ATTENDEES');
				break;

			default:
				$reason = \Joomla\CMS\Language\Text::_('COM_SECRETARY_TIME_JOIN_BUT_NO_PERMISSION');
				break;
		}

		return array(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_TIME_JOIN_EVENT_NOT_POSSIBLE_BECAUSE', $reason), 'warning', $event);
	}

	/**
	 * A name typed into the sign-up form as stored in a contact: the last
	 * word is the last name, the words before it the first name, both
	 * encoded as the contact form's filter does.
	 *
	 * @param   string  $name  Full name
	 *
	 * @return  string[]  [first name, last name]
	 */
	protected static function splitName($name)
	{
		$words    = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
		$lastname = (string) array_pop($words);

		return array(\Secretary\Utilities::cleaner(implode(' ', $words)), \Secretary\Utilities::cleaner($lastname));
	}

	/**
	 * The existing contact a sign-up from the form stands for: one of the
	 * event's business with exactly the typed name and e-mail address, so that
	 * signing up again, or for someone already entered, adds no duplicate.
	 *
	 * Only the full match counts. The event's page lists its attendees by
	 * name, so a match on the address alone would show a visitor the name
	 * stored for any address; with the name compared as typed (case and all),
	 * the page shows nothing the visitor did not type.
	 *
	 * @param   object    $event  The event
	 * @param   string[]  $name   [first name, last name] from splitName()
	 * @param   string    $email  E-mail address
	 *
	 * @return  integer  The contact's id, 0 if there is none
	 */
	protected static function findAttendee($event, array $name, $email)
	{
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true)
			->select($db->qn(array('id', 'firstname', 'lastname', 'email')))
			->from($db->qn('#__secretary_subjects'))
			->where($db->qn('business') . ' = ' . (int) $event->business)
			->where('LOWER(' . $db->qn('email') . ') = ' . $db->quote(mb_strtolower($email)))
			->order($db->qn('id') . ' ASC');

		foreach ($db->setQuery($query)->loadObjectList() as $contact)
		{
			if (\Secretary\Utilities::cleaner($contact->firstname, true) === \Secretary\Utilities::cleaner($name[0], true)
				&& \Secretary\Utilities::cleaner($contact->lastname, true) === \Secretary\Utilities::cleaner($name[1], true)
				&& mb_strtolower(trim((string) $contact->email)) === mb_strtolower($email))
			{
				return (int) $contact->id;
			}
		}

		return 0;
	}

	/**
	 * Creates the contact of a sign-up from the name and e-mail address typed
	 * into the form, in the event's business; owned by the user if logged in.
	 *
	 * @param   object    $event  The event
	 * @param   string[]  $name   [first name, last name] from splitName()
	 * @param   string    $email  E-mail address, valid
	 *
	 * @return  integer|string  The contact's id, or the error
	 */
	protected static function createAttendee($event, array $name, $email)
	{
		$data = array(
			'id'         => 0,
			'business'   => (int) $event->business,
			'firstname'  => $name[0],
			'lastname'   => $name[1],
			'email'      => $email,
			'created_by' => (int) \Secretary\Joomla::getUser()->id,
		);

		$contact = \Joomla\CMS\Table\Table::getInstance('Subject', 'SecretaryTable');
		$contact->prepareStore($data);

		if (!$contact->bind($data) || !$contact->check() || !$contact->store())
		{
			return $contact->getError();
		}

		return (int) $contact->id;
	}

	public static function getListScaleOptions()
	{
		$result = array();
		$rows = array(
			"hours" => "COM_SECRETARY_HOURS",
			"days" => "COM_SECRETARY_DAYS",
			"weeks" => "COM_SECRETARY_WEEKS",
			"months" => "COM_SECRETARY_MONTHS"
		);
		
        foreach ($rows as $key => $value)
		{
			$result[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $key, \Joomla\CMS\Language\Text::_($value));
		}
		
        return $result;
	}
}