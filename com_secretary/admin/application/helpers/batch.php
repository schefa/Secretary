<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;


defined('_JEXEC') or die;

class Batch
{
	/**
	 * Runs the batch commands of a list on the rows picked in it. A batch
	 * that cannot run, or fails, leaves its reason on the model, for the
	 * controller's "Batch process failed" message.
	 *
	 * @param   \Joomla\CMS\MVC\Model\BaseDatabaseModel  $model     The list's model
	 * @param   string                                    $view      Table, without prefix
	 * @param   array                                     $commands  The posted batch[]
	 * @param   array                                     $pks       Ids of the rows picked
	 *
	 * @return  boolean
	 */
	public static function batch($model, $view, $commands, $pks)
	{
		// Permission. Tasks have the rights of the times section.
		$section = \Secretary\Application::getSingularSection(($view === 'tasks') ? 'times' : $view);

		if (!\Secretary\Joomla::getUser()->authorise('core.edit', 'com_secretary.' . $section))
		{
			throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSION_FAILED'), 403);
		}

		// The helpers below put these ids into SQL as they are. time.batch
		// hands over the posted cid unfiltered. Rows of another business are
		// left out, as in the list they were picked from.
		$pks = Access::idsInActiveBusiness($view, $pks);

		if (empty($pks))
		{
			$model->setError(\Joomla\CMS\Language\Text::_('COM_SECRETARY_NO_ITEM_SELECTED'));

			return false;
		}

		$data = \Secretary\Joomla::getApplication()->input->get('jform', array(), 'RAW');
		$done = false;

		try
		{
			if (!empty($commands['folder_id']))
			{
				self::batchCategory($view, $pks, $commands['folder_id']);
				$done = true;
			}

			// Tasks only: the ids of picked events or projects are no task ids.
			if (!empty($commands['project_id_copy']) && $view === 'tasks')
			{
				self::batchCopyTasksToProject($view, $pks, $commands['project_id_copy']);
				$done = true;
			}

			if (!empty($commands['states']))
			{
				self::batchStates($view, $pks, $commands['states']);
				$done = true;
			}

			if (isset($commands['template']) && strlen($commands['template']) > 0)
			{
				self::batchTemplate($view, $pks, $commands['template']);
				$done = true;
			}

			if (!empty($commands['removefield']))
			{
				self::removeField($view, $pks, $commands['removefield']);
				$done = true;
			}

			if (is_array($data) && count($data['fields'] ?? []) > 1)
			{
				self::addField($view, $pks, $data['fields']);
				$done = true;
			}
		}
		catch (\RuntimeException $e)
		{
			$model->setError($e->getMessage());

			return false;
		}

		if (!$done)
		{
			$model->setError(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_INSUFFICIENT_BATCH_INFORMATION'));

			return false;
		}

		return true;
	}

	/**
	 * @throws  \RuntimeException  when the rows cannot be updated
	 */
	private static function batchCategory($view, $entries_ids, $ids)
	{
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);

		$query->update($db->quoteName('#__secretary_' . $view))
			->set($db->quoteName('catid') . ' = ' . intval($ids))
			->where($db->quoteName('id') . ' IN (' . implode(',', $entries_ids) . ')');

		$db->setQuery($query)->execute();
	}

	/**
	 * @throws  \RuntimeException  when the user may not edit the project, or
	 *                              a copy cannot be stored
	 */
	private static function batchCopyTasksToProject($view, $tasks_ids, $projectID)
	{
		// Into a project the user may edit, as when adding a task to it.
		if (!Access::allowEditProject((int) $projectID))
		{
			throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSION_FAILED'));
		}

		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true)
			->select('*')
			->from($db->quoteName('#__secretary_tasks'))
			->whereIn($db->quoteName('id'), array_map('intval', $tasks_ids))
			->order($db->quoteName('id'));

		$errors = Times::copyTasks($db->setQuery($query)->loadObjectList(), (int) $projectID);

		if (!empty($errors))
		{
			throw new \RuntimeException(implode(' ', $errors));
		}
	}

	/**
	 * @throws  \RuntimeException  when the rows cannot be updated
	 */
	private static function batchStates($view, $entries_ids, $ids)
	{
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);

		$query->update($db->quoteName('#__secretary_' . $view))
			->set($db->quoteName('state') . ' = ' . intval($ids))
			->where($db->quoteName('id') . ' IN (' . implode(',', $entries_ids) . ')');

		$db->setQuery($query)->execute();
	}

	/**
	 * @throws  \RuntimeException  when the rows cannot be updated
	 */
	private static function batchTemplate($view, $entries_ids, $ids)
	{
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);

		$query->update($db->quoteName('#__secretary_' . $view))
			->set($db->quoteName('template') . ' = ' . intval($ids))
			->where($db->quoteName('id') . ' IN (' . implode(',', $entries_ids) . ')');

		$db->setQuery($query)->execute();
	}


	/**
	 * @throws  \RuntimeException  when the user may not delete in the section,
	 *                              or the rows cannot be updated
	 */
	private static function removeField($view, $entries_ids, $searchfield = "")
	{
		$can = \Secretary\Helpers\Access::getActions($view);

		if (!$can->get('core.delete'))
		{
			throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSION_FAILED'));
		}

		// Get the DB object
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);

		$query->select('id,fields')->from($db->quoteName('#__secretary_' . $view))->where($db->quoteName('id') . ' IN (' . implode(',', $entries_ids) . ')')->where('fields like ' . $db->quote('%,"' . $searchfield . '",%'));
		$db->setQuery($query);
		$items = $db->loadObjectList();

		foreach ($items as $item)
		{
			$query = $db->getQuery(true);

			$newFields = array();
			
            if ($fields = json_decode($item->fields))
			{
				if (!empty($fields))
				{
					foreach ($fields as $key => $field)
					{
						if (!is_array($field) || $field[1] != $searchfield)
						{
							if (is_numeric($key))
							{
								unset($key);
							}
							$newFields[$key] = $field;
						}
					}
                }
			}
			$newFields = json_encode($newFields, JSON_NUMERIC_CHECK);

			// Update 
			$query->update($db->quoteName('#__secretary_' . $view))
				->set($db->quoteName('fields') . ' = ' . $db->quote($newFields))
				->where($db->quoteName('id') . ' = (' . (int) $item->id . ')');

			$db->setQuery($query);
			$db->execute();
		}
	}

	/**
	 * @throws  \RuntimeException  when the user may not edit in the section,
	 *                              or the rows cannot be updated
	 */
	private static function addField($view, $entries_ids, $fields)
	{
		$can = \Secretary\Helpers\Access::getActions($view);

		if (!$can->get('core.edit'))
		{
			throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSION_FAILED'));
		}

		// Get the DB object
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);

		$db->setQuery("SELECT id, fields FROM " . $db->quoteName('#__secretary_' . $view) . " WHERE " . $db->quoteName('id') . ' IN (' . implode(',', $entries_ids) . ')');
		$items = $db->loadObjectList();

		foreach ($items as $item)
		{
			$query = $db->getQuery(true);
			$newFields = array();

			$oldFields = json_decode($item->fields, true);
			
            if (!empty($oldFields))
			{
				$newFields = $oldFields;
			}

			foreach ($fields as $key => $field)
			{
				if (is_numeric($key))
				{
					$field = array_values($field);
					$newFields[] = array($field[0], $field[2], $field[3], $field[1]);
				}
			}

			$newFields = json_encode($newFields, JSON_NUMERIC_CHECK);

			// Update
			$query->update($db->quoteName('#__secretary_' . $view))
				->set($db->quoteName('fields') . ' = ' . $db->quote($newFields))
				->where($db->quoteName('id') . ' = (' . (int) $item->id . ')');

			$db->setQuery($query);
			$db->execute();
		}
	}
}