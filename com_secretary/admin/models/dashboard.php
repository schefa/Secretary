<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Language\Text;

class SecretaryModelDashboard extends ListModel
{

	/**
	 * Constructor
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id', 'a.id',
				'created', 'a.created',
				'extension', 'a.extension',
			);
		}
		parent::__construct($config);
	}

	/**
	 * Override method session state 
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		parent::populateState('a.created', 'desc');
	}

	/**
	 * @Override
	 * Method to get activities
	 * 
	 * @return array activities
	 */
	protected function getListQuery()
	{
		$db		= $this->getDbo();
		$query	= $db->getQuery(true);

		$query->select($this->getState('list.select', 'a.*'));
		$query->from($db->qn('#__secretary_activities', 'a'));

		// The activities of the active business
		$business = \Secretary\Application::company();
		$query->where($db->qn('a.business') . ' = ' . (int) ($business['id'] ?? 0));

		// Add the list ordering clause.
		$orderCol = $this->state->get('list.ordering');
		$orderDirn = $this->state->get('list.direction');
		
        if ($orderCol && $orderDirn)
		{
			$query->order($db->escape($orderCol . ' ' . $orderDirn));
		}

		return $query;
	}

	/**
	 * Method to prepare activity items
	 * 
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\ListModel::getItems()
	 */
	public function getItems()
	{
		$items	= parent::getItems();
		$user	= \Secretary\Joomla::getUser();

		if (!empty($items))
		{
			foreach ($items as $x => $activity)
			{
				// The section of the record the activity is about: projects,
				// events and tasks are times
				$isTime    = in_array($activity->extension, array('projects', 'events', 'tasks'), true);
				$extension = $isTime ? 'time' : Secretary\Application::getSingularSection($activity->extension);
				$canSee    = false;
				
                if (((int) $user->id > 0 && (int) $user->id === (int) $activity->created_by) || $user->authorise('core.show.other', 'com_secretary.' . $extension))
				{
					$canSee = true;
				}

				if (!$canSee && !empty($extension))
				{
					// A rule on the record itself
					$record = ($activity->extension === 'tasks') ? 'task' : $extension;
					$canSee = $user->authorise('core.show.other', \Secretary\Helpers\Access::recordAsset($record, (int) $activity->itemID, $isTime ? 'time' : null));
				}
				
                if (!$canSee)
				{
					unset($items[$x]);
					continue;
				}
			}
		}

		return $items;
	}

	/**
	 * The figures of the active business, counted as the reports count them:
	 * per currency the net earnings and spendings of this month and of this
	 * year, cancelled documents left out, and what the invoices still lack.
	 * Only for those who may open the reports, since they add up the
	 * documents of everyone.
	 *
	 * @return  array|null  'month' and 'year' (DateTimeImmutable, the first
	 *                      day of each), 'categories' (whether the business
	 *                      has categories of earnings or spendings) and
	 *                      'currencies': per currency earnings, spendings,
	 *                      yearEarnings, yearSpendings, outstanding (gross),
	 *                      open and overdue (numbers of invoices)
	 */
	public function getFigures()
	{
		if (!\Secretary\Helpers\Access::canSeeReports())
		{
			return null;
		}

		$business = \Secretary\Application::company();
		$incomes  = $this->categories($business, 'guv1');
		$costs    = $this->categories($business, 'guv2');
		$today    = $this->now();
		$month    = $today->modify('first day of this month');
		$year     = $today->setDate((int) $today->format('Y'), 1, 1);

		$sums = array(
			'earnings'      => $this->netTotals($business, $incomes, $month->format('Y-m-01'), $month->format('Y-m-t')),
			'spendings'     => $this->netTotals($business, $costs, $month->format('Y-m-01'), $month->format('Y-m-t')),
			'yearEarnings'  => $this->netTotals($business, $incomes, $year->format('Y-01-01'), $year->format('Y-12-31')),
			'yearSpendings' => $this->netTotals($business, $costs, $year->format('Y-01-01'), $year->format('Y-12-31')),
		);
		$open = $this->outstanding($business, $incomes, $today->format('Y-m-d'));

		$codes = array_keys($open);

		foreach ($sums as $totals)
		{
			$codes = array_merge($codes, array_keys($totals));
		}

		// The business's own currency first, with zeros when nothing was counted
		$codes = array_unique(array_merge(array((string) ($business['currency'] ?? '')), $codes));
		$currencies = array();

		foreach ($codes as $code)
		{
			$code = (string) $code;

			if ($code === '' && count($codes) > 1)
			{
				continue;
			}

			$currencies[$code] = array(
				'earnings'      => (float) ($sums['earnings'][$code] ?? 0),
				'spendings'     => (float) ($sums['spendings'][$code] ?? 0),
				'yearEarnings'  => (float) ($sums['yearEarnings'][$code] ?? 0),
				'yearSpendings' => (float) ($sums['yearSpendings'][$code] ?? 0),
				'outstanding'   => (float) ($open[$code]['amount'] ?? 0),
				'open'          => (int) ($open[$code]['count'] ?? 0),
				'overdue'       => (int) ($open[$code]['overdue'] ?? 0),
			);
		}

		return array(
			'month'      => $month,
			'year'       => $year,
			'categories' => !empty($incomes) || !empty($costs),
			'currencies' => $currencies,
		);
	}

	/**
	 * The overdue invoices the user may see, the longest overdue first: those
	 * still to be paid (see unpaid()) whose deadline has passed.
	 *
	 * @param   integer  $limit  How many to return at most
	 *
	 * @return  array|null  The documents, with contact_name; null for a guest,
	 *                      without Show on documents, or when the business has
	 *                      no categories of earnings
	 */
	public function getOverdue($limit = 5)
	{
		$user = \Secretary\Joomla::getUser();

		if ($user->guest || !$user->authorise('core.show', 'com_secretary.document'))
		{
			return null;
		}

		$business = \Secretary\Application::company();
		$incomes  = $this->categories($business, 'guv1');

		if (empty($incomes))
		{
			return null;
		}

		$db    = \Secretary\Database::getDBO();
		$query = $this->unpaid($db, $business, $incomes)
			->select($db->qn(array('a.id', 'a.business', 'a.catid', 'a.nr', 'a.title', 'a.subjectid', 'a.created_by', 'a.created', 'a.deadline', 'a.total', 'a.paid', 'a.currency')))
			->select("CONCAT(sub.firstname, ' ', sub.lastname) AS contact_name")
			->leftJoin($db->qn('#__secretary_subjects', 'sub') . ' ON sub.id = a.subjectid')
			->where($db->qn('a.deadline') . ' > ' . $db->quote('1970-01-01'))
			->where($db->qn('a.deadline') . ' < ' . $db->quote($this->now()->format('Y-m-d')))
			->order($db->qn('a.deadline') . ' ASC, ' . $db->qn('a.id') . ' ASC');

		$overdue = array();

		foreach ($db->setQuery($query)->loadObjectList() as $document)
		{
			if (count($overdue) >= $limit)
			{
				break;
			}

			if (\Secretary\Helpers\Access::canSee('document', $document))
			{
				$overdue[] = $document;
			}
		}

		return $overdue;
	}

	/**
	 * What comes up in the next days, as far as the user may see it, soonest
	 * first: the events that run now or start until then, and the tasks not
	 * done that are due until then. Their dates are stored as typed, so they
	 * are compared in the user's time zone.
	 *
	 * @param   integer  $days   How many days after today
	 * @param   integer  $limit  How many to return at most
	 *
	 * @return  array|null  Events and tasks, each with type ('events' or
	 *                      'tasks') and date (an event's start, a task's due
	 *                      date); null for a guest or without Show on times
	 */
	public function getUpcoming($days = 7, $limit = 8)
	{
		$user = \Secretary\Joomla::getUser();

		if ($user->guest || !$user->authorise('core.show', 'com_secretary.time'))
		{
			return null;
		}

		$business = \Secretary\Application::company();
		$now      = $this->now();
		$from     = $now->format('Y-m-d H:i:s');
		$until    = $now->modify('+' . (int) $days . ' days')->format('Y-m-d 23:59:59');
		$db       = \Secretary\Database::getDBO();

		$events = $db->getQuery(true)
			->select($db->qn(array('id', 'business', 'extension', 'title', 'startDate', 'endDate', 'created_by')))
			->from($db->qn('#__secretary_times'))
			->where($db->qn('business') . ' = ' . (int) ($business['id'] ?? 0))
			->where($db->qn('extension') . ' = ' . $db->quote('events'))
			->where('((' . $db->qn('startDate') . ' >= ' . $db->quote($from) . ' AND ' . $db->qn('startDate') . ' <= ' . $db->quote($until) . ')'
				. ' OR (' . $db->qn('startDate') . ' < ' . $db->quote($from) . ' AND ' . $db->qn('endDate') . ' >= ' . $db->quote($from) . '))')
			->order($db->qn('startDate') . ' ASC');

		$tasks = $db->getQuery(true)
			->select($db->qn(array('id', 'business', 'projectID', 'title', 'startDate', 'endDate', 'progress')))
			->from($db->qn('#__secretary_tasks'))
			->where($db->qn('business') . ' = ' . (int) ($business['id'] ?? 0))
			->where($db->qn('progress') . ' < 100')
			->where($db->qn('endDate') . ' >= ' . $db->quote($now->format('Y-m-d 00:00:00')))
			->where($db->qn('endDate') . ' <= ' . $db->quote($until))
			->order($db->qn('endDate') . ' ASC');

		$upcoming = array();

		foreach ($db->setQuery($events)->loadObjectList() as $event)
		{
			if (\Secretary\Helpers\Access::canSee('time', $event))
			{
				$event->type = 'events';
				$event->date = $event->startDate;
				$upcoming[]  = $event;
			}
		}

		foreach ($db->setQuery($tasks)->loadObjectList() as $task)
		{
			if (\Secretary\Helpers\Access::showTask($task))
			{
				$task->type = 'tasks';
				$task->date = $task->endDate;
				$upcoming[] = $task;
			}
		}

		usort($upcoming, function ($a, $b) {
			return array($a->date, $a->type, (int) $a->id) <=> array($b->date, $b->type, (int) $b->id);
		});

		return array_slice($upcoming, 0, (int) $limit);
	}

	/**
	 * Now, in the current user's time zone
	 *
	 * @return  DateTimeImmutable
	 */
	private function now()
	{
		return new DateTimeImmutable('now', \Secretary\Joomla::getUser()->getTimezone());
	}

	/**
	 * The categories of earnings (guv1) or spendings (guv2) of a business
	 *
	 * @param   array   $business  The business
	 * @param   string  $setting   guv1 or guv2
	 *
	 * @return  integer[]
	 */
	private function categories(array $business, $setting)
	{
		return \Secretary\Database::ids(json_decode((string) ($business[$setting] ?? ''), true));
	}

	/**
	 * The documents of a business in some categories or their subcategories,
	 * as the reports take them
	 *
	 * @param   \Joomla\Database\DatabaseInterface  $db          The database
	 * @param   array                                $business    The business
	 * @param   integer[]                            $categories  Category ids, not empty
	 *
	 * @return  \Joomla\Database\QueryInterface
	 */
	private function documentsIn($db, array $business, array $categories)
	{
		$in = implode(',', \Secretary\Database::ids($categories));

		return $db->getQuery(true)
			->from($db->qn('#__secretary_documents', 'a'))
			->leftJoin($db->qn('#__secretary_status', 's') . ' ON s.id = a.state')
			->leftJoin($db->qn('#__secretary_folders', 'c') . ' ON c.id = a.catid')
			->where($db->qn('a.business') . ' = ' . (int) ($business['id'] ?? 0))
			->where($db->qn('c.extension') . ' = ' . $db->quote('documents'))
			->where('(' . $db->qn('a.catid') . ' IN (' . $in . ') OR ' . $db->qn('c.parent_id') . ' IN (' . $in . '))');
	}

	/**
	 * The net totals per currency of the documents in some categories created
	 * from one day to another, cancelled ones left out
	 *
	 * @param   array      $business    The business
	 * @param   integer[]  $categories  Category ids
	 * @param   string     $from        First day, Y-m-d
	 * @param   string     $to          Last day, Y-m-d
	 *
	 * @return  array  Currency => net total
	 */
	private function netTotals(array $business, array $categories, $from, $to)
	{
		if (empty($categories))
		{
			return array();
		}

		$db    = \Secretary\Database::getDBO();
		$query = $this->documentsIn($db, $business, $categories)
			->select($db->qn('a.currency') . ', SUM(' . $db->qn('a.subtotal') . ') AS ' . $db->qn('net'))
			->where($db->qn('s.class') . ' != ' . $db->quote('canceled'))
			->where($db->qn('a.created') . ' >= ' . $db->quote($from))
			->where($db->qn('a.created') . ' <= ' . $db->quote($to))
			->group($db->qn('a.currency'));

		return $db->setQuery($query)->loadAssocList('currency', 'net') ?: array();
	}

	/**
	 * The invoices still to be paid: those of the categories of earnings that
	 * are neither cancelled nor done and of which less than the total is paid
	 *
	 * @param   \Joomla\Database\DatabaseInterface  $db        The database
	 * @param   array                                $business  The business
	 * @param   integer[]                            $incomes   Categories of earnings, not empty
	 *
	 * @return  \Joomla\Database\QueryInterface
	 */
	private function unpaid($db, array $business, array $incomes)
	{
		return $this->documentsIn($db, $business, $incomes)
			->where($db->qn('s.class') . ' NOT IN (' . $db->quote('canceled') . ', ' . $db->quote('paid') . ')')
			->where('COALESCE(' . $db->qn('a.paid') . ', 0) < ' . $db->qn('a.total'));
	}

	/**
	 * What the invoices still lack, per currency: the amount (gross), their
	 * number, and the number of those whose deadline has passed
	 *
	 * @param   array      $business  The business
	 * @param   integer[]  $incomes   Categories of earnings
	 * @param   string     $today     Today, Y-m-d
	 *
	 * @return  array  Currency => amount, count, overdue
	 */
	private function outstanding(array $business, array $incomes, $today)
	{
		if (empty($incomes))
		{
			return array();
		}

		$db    = \Secretary\Database::getDBO();
		$query = $this->unpaid($db, $business, $incomes)
			->select($db->qn('a.currency'))
			->select('SUM(' . $db->qn('a.total') . ' - COALESCE(' . $db->qn('a.paid') . ', 0)) AS ' . $db->qn('amount'))
			->select('COUNT(*) AS ' . $db->qn('count'))
			->select('SUM(CASE WHEN ' . $db->qn('a.deadline') . ' > ' . $db->quote('1970-01-01')
				. ' AND ' . $db->qn('a.deadline') . ' < ' . $db->quote($today) . ' THEN 1 ELSE 0 END) AS ' . $db->qn('overdue'))
			->group($db->qn('a.currency'));

		return $db->setQuery($query)->loadAssocList('currency') ?: array();
	}

	/**
	 * Method to delete a single activity
	 */
	public function delete(&$pks)
	{
		$app = Factory::getApplication();
		$pks = (array) $pks;
		$table = Table::getInstance('Activities', 'SecretaryTable');
		$user	= \Secretary\Joomla::getUser();

		PluginHelper::importPlugin('content');

		foreach ($pks as $i => $pk)
		{
			if ($table->load($pk))
			{
				$business = \Secretary\Application::company();

				if ($user->authorise('core.delete', 'com_secretary') && (int) $table->business === (int) ($business['id'] ?? 0))
				{
					$context = 'com_secretary.' . $this->name;
					$result = $app->triggerEvent($this->event_before_delete, array($context, $table));

					if (in_array(false, $result, true))
					{
						$this->setError($table->getError());
						
                        return false;
					}

					if (!$table->delete($pk))
					{
						$this->setError($table->getError());
						
                        return false;
					}

					// Trigger the onContentAfterDelete event.
					$app->triggerEvent($this->event_after_delete, array($context, $table));
				}
                else
				{
					// Prune items that you can't change.
					unset($pks[$i]);
					$error = $this->getError();
					
                    if ($error)
					{
						Log::add($error, Log::WARNING, 'jerror');
						
                        return false;
                    }
                    else
					{
                        Log::add(Text::_('JLIB_APPLICATION_ERROR_DELETE_NOT_PERMITTED'), Log::WARNING, 'jerror');
						
                        return false;
                    }
				}
			}
            else
			{
				$this->setError($table->getError());
				
                return false;
			}
		}

		$this->cleanCache();
		
        return true;
	}
}
