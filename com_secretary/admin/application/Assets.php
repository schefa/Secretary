<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary;

defined('_JEXEC') or die;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Asset;

/**
 * Secretary's place in Joomla's asset tree: com_secretary under the root, a
 * section asset under it for each section (com_secretary.document), and the
 * records' assets under their section's (com_secretary.document.5; tasks under
 * com_secretary.time).
 *
 * Permissions follow parent_id; Joomla's nested set (lft, rgt) must agree, or
 * Asset::delete() and every rebuild see another tree.
 */
class Assets
{
	/**
	 * Section asset ids, once found or created in this request
	 *
	 * @var  integer[]
	 */
	private static $sectionIds = array();

	/**
	 * The asset of a section, for the parent of its records' assets. One
	 * missing is created in its place, under the component's: Joomla files a
	 * record's asset whose parent is unknown at the top of the tree.
	 *
	 * @param   string  $section  Singular section ('document'), or 'component'
	 *
	 * @return  integer  Asset id; the root's if the section asset cannot be created
	 */
	public static function sectionId($section)
	{
		if (!empty(self::$sectionIds[$section]))
		{
			return self::$sectionIds[$section];
		}

		$db = Database::getDBO();
		$name = ($section === 'component') ? 'com_secretary' : 'com_secretary.' . $section;
		$asset = new Asset($db);

		if (!$asset->loadByName($name))
		{
			$parentId = ($section === 'component') ? (int) $asset->getRootId() : self::sectionId('component');
			$plural = Application::$sections[$section] ?? $section;

			$asset->reset();
			$asset->id = null;
			$asset->name = $name;
			$asset->title = Text::_('COM_SECRETARY_' . strtoupper($plural));
			$asset->rules = '{}';
			$asset->setLocation($parentId, 'last-child');

			if (!$asset->check() || !$asset->store())
			{
				return (int) $asset->getRootId();
			}
		}

		return self::$sectionIds[$section] = (int) $asset->id;
	}

	/**
	 * The rules set on an asset itself, none when it does not exist (Joomla's
	 * Access::getAssetRules() would give the component's instead).
	 *
	 * @param   string  $name  Asset name, such as com_secretary.task.5
	 *
	 * @return  Rules
	 */
	public static function ownRules($name)
	{
		$asset = new Asset(Database::getDBO());

		return new Rules($asset->loadByName($name) ? (string) $asset->rules : '{}');
	}

	/**
	 * Puts Secretary's assets back in their places and rebuilds the tree from
	 * parent_id. Earlier versions filed assets at the top of the tree (or
	 * under the root) when a section asset was missing, created section
	 * assets in the wrong place in the nested set, and kept the asset of an
	 * insert that failed (com_secretary.business.0). Can run any number of
	 * times.
	 *
	 * - The component's asset under the root, the sections' under it.
	 * - A record's asset under its section's; one whose record does not exist
	 *   is removed, after its children (if any) moved to the section.
	 * - A record's asset_id names its own asset, or none (0) if it has none.
	 *   Copies kept the original's, and deleted assets left theirs behind.
	 *   Access checks go by the asset's name, but the Permissions tab shows
	 *   the asset of asset_id: another record's rules, or the component's.
	 * - lft, rgt and level rebuilt, if every asset then hangs from the root:
	 *   a rebuild leaves out whatever does not.
	 *
	 * @return  string[]  What was changed, for the installer's message
	 */
	public static function repair()
	{
		$db = Database::getDBO();
		$done = array();
		$tree = new Asset($db);
		$rootId = (int) $tree->getRootId();

		if ($rootId < 1)
		{
			return array('Assets: the root asset is not unique, nothing changed.');
		}

		$parentOf = function ($id) use ($db) {
			return (int) $db->setQuery('SELECT parent_id FROM #__assets WHERE id = ' . (int) $id)->loadResult();
		};
		$setParent = function ($id, $parentId, $name) use ($db, &$done) {
			$db->setQuery('UPDATE #__assets SET parent_id = ' . (int) $parentId . ' WHERE id = ' . (int) $id)->execute();
			$done[] = 'Assets: ' . $name . ' moved under asset ' . (int) $parentId . '.';
		};

		// The component and its sections
		$componentId = self::sectionId('component');

		if ($parentOf($componentId) !== $rootId)
		{
			$setParent($componentId, $rootId, 'com_secretary');
		}

		$sections = array_diff_key(Application::$sections, array('component' => 1, 'system' => 1, 'item' => 1));
		$query = $db->getQuery(true)
			->select($db->quoteName(array('id', 'name', 'parent_id')))
			->from($db->quoteName('#__assets'))
			->whereIn($db->quoteName('name'), array_map(function ($section) {
				return 'com_secretary.' . $section;
			}, array_keys($sections)), \Joomla\Database\ParameterType::STRING);

		foreach ($db->setQuery($query)->loadObjectList() as $asset)
		{
			if ((int) $asset->parent_id !== $componentId)
			{
				$setParent($asset->id, $componentId, $asset->name);
			}
		}

		// The records'
		$tables = $sections + array('task' => 'tasks');
		$query = $db->getQuery(true)
			->select($db->quoteName(array('id', 'name', 'parent_id')))
			->from($db->quoteName('#__assets'))
			->where($db->quoteName('name') . ' LIKE ' . $db->quote('com_secretary.%.%'))
			->order($db->quoteName('id'));

		foreach ($db->setQuery($query)->loadObjectList() as $asset)
		{
			if (!preg_match('/^com_secretary\.([a-z]+)\.([0-9]+)$/', $asset->name, $m) || !isset($tables[$m[1]]) || $m[1] === 'reports')
			{
				continue;
			}

			$recordId = (int) $m[2];
			$parentId = self::sectionId(($m[1] === 'task') ? 'time' : $m[1]);
			$table = '#__secretary_' . $tables[$m[1]];
			$record = ($recordId > 0)
				? $db->setQuery('SELECT id FROM ' . $db->quoteName($table) . ' WHERE id = ' . $recordId)->loadObject()
				: null;

			if (empty($record))
			{
				$db->setQuery('UPDATE #__assets SET parent_id = ' . $parentId . ' WHERE parent_id = ' . (int) $asset->id)->execute();
				$db->setQuery('DELETE FROM #__assets WHERE id = ' . (int) $asset->id)->execute();
				$done[] = 'Assets: ' . $asset->name . ' removed, its record does not exist.';

				continue;
			}

			if ((int) $asset->parent_id !== $parentId)
			{
				$setParent($asset->id, $parentId, $asset->name);
			}
		}

		// The records' links to them
		$own = $db->setQuery(
			$db->getQuery(true)
				->select($db->quoteName(array('name', 'id')))
				->from($db->quoteName('#__assets'))
				->where($db->quoteName('name') . ' LIKE ' . $db->quote('com_secretary.%.%'))
		)->loadAssocList('name', 'id');

		foreach ($tables as $section => $plural)
		{
			if ($section === 'reports')
			{
				continue;
			}

			$table = '#__secretary_' . $plural;
			$linked = 0;
			$unlink = array();

			foreach ($db->setQuery('SELECT id, asset_id FROM ' . $db->quoteName($table))->loadObjectList() as $record)
			{
				$assetId = (int) ($own['com_secretary.' . $section . '.' . (int) $record->id] ?? 0);

				if ((int) $record->asset_id === $assetId)
				{
					continue;
				}

				if ($assetId === 0)
				{
					$unlink[] = (int) $record->id;

					continue;
				}

				$db->setQuery('UPDATE ' . $db->quoteName($table) . ' SET asset_id = ' . $assetId . ' WHERE id = ' . (int) $record->id)->execute();
				$linked++;
			}

			foreach (array_chunk($unlink, 1000) as $ids)
			{
				$db->setQuery('UPDATE ' . $db->quoteName($table) . ' SET asset_id = 0 WHERE id IN (' . implode(',', $ids) . ')')->execute();
			}

			if ($linked > 0)
			{
				$done[] = 'Assets: ' . $linked . ' ' . $plural . ' linked to their own assets.';
			}

			if (!empty($unlink))
			{
				$done[] = 'Assets: ' . count($unlink) . ' ' . $plural . ' unlinked from assets that are not theirs.';
			}
		}

		// The nested set, from parent_id
		$tops = (int) $db->setQuery('SELECT COUNT(*) FROM #__assets WHERE parent_id = 0')->loadResult();
		$lost = (int) $db->setQuery(
			'SELECT COUNT(*) FROM #__assets a LEFT JOIN #__assets p ON p.id = a.parent_id WHERE a.parent_id > 0 AND p.id IS NULL'
		)->loadResult();

		if ($tops !== 1 || $lost !== 0)
		{
			$done[] = 'Assets: not rebuilt, ' . ($tops - 1) . ' assets besides the root are at the top and ' . $lost . ' have no parent.';

			return $done;
		}

		$before = $db->setQuery('SELECT id, lft, rgt, level FROM #__assets ORDER BY id')->loadRowList();

		if ($tree->rebuild($rootId) === false)
		{
			$done[] = 'Assets: rebuilding the tree failed.';

			return $done;
		}

		if ($db->setQuery('SELECT id, lft, rgt, level FROM #__assets ORDER BY id')->loadRowList() != $before)
		{
			$done[] = 'Assets: tree rebuilt.';
		}

		return $done;
	}
}
