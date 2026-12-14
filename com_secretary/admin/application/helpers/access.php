<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;


use Secretary\Joomla;
use Joomla\CMS\Helper\ContentHelper;

defined('_JEXEC') or die;

abstract class Access
{
    private static $storedAssetRules = array();
    private static $actions = array();
    private static $missing = array();

    /**
     * Sections whose lists show the records of the active business only,
     * with their tables. Times, locations and templates are listed for every
     * business, so they are not here.
     */
    private static $businessSections = array(
        'document' => 'documents',
        'folder'   => 'folders',
        'product'  => 'products',
        'subject'  => 'subjects',
    );

    public static function checkAdmin()
    {
        $result = \Secretary\Joomla::getUser()->get('isRoot');
        
        return (bool) $result;
    }

    public static function getActions($section = 'component', $id = null)
    {
        $section = isset($section) ? \Secretary\Application::getSingularSection($section) : null;

        // The section's own asset (com_secretary.document), or the item's
        // (com_secretary.document.5). This used to read com_secretary.document.
        // with a trailing dot: no such asset exists, so Joomla fell back to the
        // component and every section-level permission was ignored here.
        $assetName = (empty($section) || $section === 'component') ? 'com_secretary' : 'com_secretary.' . $section;

        if ((int) $id > 0 && $assetName !== 'com_secretary')
        {
            $assetName .= '.' . (int) $id;
        }

        if (!isset(self::$actions[$assetName]))
		{
            $user = Joomla::getUser();
            $result = new \Joomla\CMS\Object\CMSObject;
            $permissions = [
                // Views guard their display with canDo->get('core.show'); without
                // it in this list the value stays null and the view throws.
                'core.show',
                'core.admin',
                'core.manage',
                'core.create',
                'core.delete',
                'core.edit',
                'core.edit.state',
                'core.edit.own',
                'core.upload'
            ];

            foreach ($permissions as $actionName)
			{
                $permission = $user->authorise($actionName, $assetName);

                $result->set($actionName, $permission);

                if (!$permission)
				{
                    self::$missing[$section][] = $actionName;
                }
            }

            self::$actions[$assetName] = $result;
        }

        return self::$actions[$assetName];
    }

    /**
     * Checks if current user has limited access and displays a message
     * 
     * @param string $section the current section view
     * @return NULL|mixed
     */
    public static function getAccessMissingMsg($section = 'component')
    {
        $params = \Secretary\Application::parameters();
        $accessMissingNote = boolval($params->get('accessMissingNote'));

        if (!$accessMissingNote)
        {
            return NULL;
        }

        $section = \Secretary\Application::getSingularSection($section);

        if (isset(self::$missing[$section]))
		{
            return '<div class="secretary-access-warning">' . \Joomla\CMS\Language\Text::_('COM_SECRETARY_ACCESS_LIMITED_ACCESS') . "</div>";
        }
    }

    /**
     * Whether a record belongs to the active business, for the sections whose
     * lists show only that business: a record the list leaves out is out of
     * reach by id as well. Only a Super User can switch the active business,
     * and the rule holds for Super Users too. Records of other sections, and
     * new records (no id yet), pass.
     *
     * @param   string        $section  Section, singular or plural ('document', 'subjects')
     * @param   object|array  $record   A row from the database: its id, and its business if
     *                                  the row has it (it is looked up otherwise)
     *
     * @return  boolean
     */
    public static function inActiveBusiness($section, $record)
    {
        $section = \Secretary\Application::getSingularSection($section);

        if (!isset(self::$businessSections[$section]))
        {
            return true;
        }

        $record = (object) $record;
        $id     = (int) ($record->id ?? 0);

        if ($id < 1)
        {
            return true;
        }

        $business = property_exists($record, 'business')
            ? $record->business
            : \Secretary\Database::getQuery(self::$businessSections[$section], $id, 'id', 'business', 'loadResult');
        $company  = \Secretary\Application::company();

        return !empty($company['id']) && $business !== null && (int) $business === (int) $company['id'];
    }

    /**
     * The ids of the active business among the given ones, for actions on
     * rows picked in a list (see inActiveBusiness()).
     *
     * @param   string  $section  Section, singular or plural
     * @param   mixed   $ids      Row ids as posted
     *
     * @return  integer[]
     */
    public static function idsInActiveBusiness($section, $ids)
    {
        $section = \Secretary\Application::getSingularSection($section);
        $ids     = \Secretary\Database::ids($ids);

        if (empty($ids) || !isset(self::$businessSections[$section]))
        {
            return $ids;
        }

        $company = \Secretary\Application::company();
        $db      = \Secretary\Database::getDBO();
        $query   = $db->getQuery(true)
            ->select($db->qn('id'))
            ->from($db->qn('#__secretary_' . self::$businessSections[$section]))
            ->whereIn($db->qn('id'), $ids)
            ->where($db->qn('business') . ' = ' . (int) ($company['id'] ?? 0));

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }

    public static function show($section, $id = 0, $created_by = '')
    {
        $user = \Secretary\Joomla::getUser();

        if ($id > 0 && !self::inActiveBusiness($section, array('id' => $id)))
        {
            return false;
        }

        $section = (!empty($section)) ? ('.' . $section) : '';

        if (\Secretary\Helpers\Access::checkAdmin())
        {
            return true;
        }


        // Show on the section comes first, as in the list views and canSee().
        if (!$user->authorise('core.show', 'com_secretary' . $section))
        {
            return false;
        }

        // Both sides cast: created_by is a string from the database, and
        // User::$id is a string after User::load() but an integer after
        // bind(). Compared strictly, the owner matched only by chance: the
        // contact and time views pass an integer and never matched a
        // session user.
        if (
            $id > 0 && ($created_by > 0)
            && (((int) $created_by === (int) $user->id || $user->authorise('core.show.other', 'com_secretary' . $section . '.' . $id) || $user->authorise('core.show.other', 'com_secretary' . $section)))
        )
		{
            return true;
        }
        elseif ($id < 1 && $user->authorise('core.show', 'com_secretary' . $section))
		{
            return true;
        }
        
        return false;
    }

    /**
     * Whether the current user may see one item of a section.
     *
     * The rule of the list views, for code that hands out single items by id
     * (AJAX load and search, e-mail): Show on the section, and then the item is
     * the user's own, the user may edit the section, or holds Show other on the
     * section or on the item. A document is also the user's own when it is
     * addressed to the user's contact. Show alone is not enough: every item
     * inherits it from the section, so a customer meant to see their own
     * documents would see everyone's.
     *
     * @param   string        $section  Section, singular or plural ('document', 'subjects')
     * @param   object|array  $item     id, created_by and, for documents, subjectid
     *
     * @return  boolean
     */
    public static function canSee($section, $item)
    {
        $section = \Secretary\Application::getSingularSection($section);
        $item    = (object) $item;
        $id      = (int) ($item->id ?? 0);
        $user    = Joomla::getUser();

        if (empty($section) || $id < 1 || !self::inActiveBusiness($section, $item))
        {
            return false;
        }

        $asset = 'com_secretary.' . $section;

        if (!$user->authorise('core.show', $asset))
        {
            return false;
        }

        if (
            $user->authorise('core.show.other', $asset)
            || $user->authorise('core.show.other', $asset . '.' . $id)
            || $user->authorise('core.edit', $asset)
        )
        {
            return true;
        }

        $userId = (int) $user->id;

        if ($userId < 1)
        {
            return false;
        }

        if (isset($item->created_by) && (int) $item->created_by === $userId)
        {
            return true;
        }

        if ($section === 'document' && !empty($item->subjectid))
        {
            $contactId = (int) \Secretary\Database::getQuery('subjects', $userId, 'created_by', 'id', 'loadResult');

            return $contactId > 0 && $contactId === (int) $item->subjectid;
        }

        return false;
    }

    /**
     * Runs a search query and keeps the rows canSee() lets the current user
     * see, up to $limit of them.
     *
     * The query is read in batches, so a customer's own items are still found
     * when newer items of others match the same term, without loading every
     * match at once. The query must select the columns canSee() reads (id,
     * created_by and, for documents, subjectid).
     *
     * @param   \Joomla\Database\QueryInterface  $query     Search query, ordered
     * @param   string                           $section   Section of the rows
     * @param   integer                          $limit     Most rows to return
     * @param   string|null                      $distinct  Column whose value must not repeat in the result
     *
     * @return  object[]
     */
    public static function loadVisible($query, $section, $limit = 10, $distinct = null)
    {
        $db     = \Secretary\Database::getDBO();
        $rows   = array();
        $seen   = array();
        $batch  = 100;
        $offset = 0;

        do
        {
            $db->setQuery($query, $offset, $batch);
            $results = $db->loadObjectList();

            foreach ($results as $result)
            {
                if ($distinct !== null && isset($seen[(string) $result->$distinct]))
                {
                    continue;
                }

                if (!self::canSee($section, $result))
                {
                    continue;
                }

                if ($distinct !== null)
                {
                    $seen[(string) $result->$distinct] = true;
                }

                $rows[] = $result;

                if (count($rows) >= $limit)
                {
                    return $rows;
                }
            }

            $offset += $batch;
        }
        while (count($results) === $batch);

        return $rows;
    }

    public static function edit($section = '', $id = '', $created_by = '')
    {
        $test = false;
        $user = \Secretary\Joomla::getUser();

        if ((int) $id > 0 && !self::inActiveBusiness($section, array('id' => (int) $id)))
        {
            return false;
        }

        $section = (!empty($section)) ? ('.' . $section) : '';

        // Edit
        if (isset($id) && isset($created_by))
		{
            if (
                ($user->id == $created_by && $user->authorise('core.edit.own', 'com_secretary' . $section))
                || $user->authorise('core.edit', 'com_secretary' . $section)
            )
			{
                $test = true;
            }
        }
        // Create
        else
		{
            if ($user->authorise('core.create', 'com_secretary' . $section))
			{
                $test = true;
            }
        }

        if (!$user->authorise('core.show', 'com_secretary' . $section))
        {
            return false;
        }

        return $test;
    }

    /**
     * Whether the current user may view a document's non-HTML output (PDF, raw preview,
     * e-invoice, ...). Shared by views/document/view.pdf.php, view.raw.php and
     * view.xrechnung.php so a future ACL fix only needs to happen in one place.
     *
     * @param object $item document item with id/created_by/subjectid
     * @param string $layout current request layout ('edit' grants access via edit permission)
     * @return bool
     */
    public static function documentExportAllowed($item, $layout)
    {
        $section = 'document';

        if ($layout == 'edit' && true === self::edit($section, $item->id, $item->created_by))
		{
            return true;
        }

        if ($layout != 'edit')
		{
            if (false !== self::show($section, $item->id, $item->created_by))
			{
                return true;
            }
            $subjectUserId = \Secretary\Database::getQuery('subjects', $item->subjectid, 'id', 'created_by', 'loadResult');
            
            if (false !== self::show($section, $item->id, $subjectUserId))
			{
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the current user may edit a record of a section, for the
     * controllers' allowEdit().
     *
     * Edit on the record's asset, or Edit Own on it for a record the user
     * created, of the active business (see inActiveBusiness()). The owner is
     * read from the database: $data is the posted form on save, and a posted
     * created_by would make anyone's record the user's own. There is no
     * fallback to Edit on the component, which would undo a deny on the
     * section.
     *
     * @param   string  $section  Singular section ('document')
     * @param   array   $data     Request data with the record id
     * @param   string  $key      Name of the id in $data
     *
     * @return  boolean
     */
    public static function allowEdit($section, $data = array(), $key = 'id')
    {
        $recordId = (int) ($data[$key] ?? 0);
        $table    = \Secretary\Application::$sections[$section] ?? null;

        if ($recordId < 1 || empty($table))
        {
            return \Secretary\Joomla::getUser()->authorise('core.edit', 'com_secretary.' . $section);
        }

        $record = \Secretary\Database::getQuery($table, $recordId, 'id', '*', 'loadObject', true);

        if (empty($record) || !self::inActiveBusiness($section, $record))
        {
            return false;
        }

        return self::canEditRecord($section, $recordId, (int) ($record->created_by ?? 0));
    }

    /**
     * Whether the current user may edit a project, and so put tasks into it:
     * Edit on the project, or Edit Own on a project the user created.
     *
     * @param   integer  $projectId  Id of the project (a times row)
     *
     * @return  boolean
     */
    public static function allowEditProject($projectId)
    {
        $project = \Secretary\Database::getQuery('times', (int) $projectId, 'id', 'id,extension,created_by', 'loadObject', true);

        if (empty($project) || $project->extension !== 'projects')
        {
            return false;
        }

        return self::canEditRecord('time', (int) $project->id, (int) $project->created_by);
    }

    /**
     * Whether the current user may edit a task. A task has no owner of its
     * own: Edit Own goes by its project's, and Edit by the task's asset or
     * else the times section.
     *
     * @param   integer  $taskId  Id of the task
     *
     * @return  boolean
     */
    public static function allowEditTask($taskId)
    {
        $task = \Secretary\Database::getQuery('tasks', (int) $taskId, 'id', 'id,projectID', 'loadObject', true);

        if (empty($task))
        {
            return false;
        }

        $ownerId = (int) \Secretary\Database::getQuery('times', (int) $task->projectID, 'id', 'created_by', 'loadResult', true);

        return self::canEditRecord('task', (int) $task->id, $ownerId, 'time');
    }

    /**
     * The asset to check a record's permissions on: its own, or its section's
     * when it has none. Joomla would fall back to the component asset, past
     * any rule set on the section.
     *
     * @param   string   $section   Singular section of the asset ('document', 'task')
     * @param   integer  $recordId  Record id
     * @param   string   $parent    Section that holds the record's asset, when it differs ('time' for tasks)
     *
     * @return  string
     */
    public static function recordAsset($section, $recordId, $parent = null)
    {
        $asset = 'com_secretary.' . $section . '.' . (int) $recordId;
        $db    = \Secretary\Database::getDBO();

        $exists = (int) $db->setQuery(
            $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->qn('#__assets'))
                ->where($db->qn('name') . ' = ' . $db->quote($asset))
        )->loadResult();

        return $exists ? $asset : 'com_secretary.' . ($parent ?? $section);
    }

    /**
     * Edit on the record's asset (see recordAsset()), or Edit Own on it with
     * $ownerId being the current user.
     *
     * @param   string   $section   Singular section of the asset ('document', 'task')
     * @param   integer  $recordId  Record id
     * @param   integer  $ownerId   Who created the record, from the database
     * @param   string   $parent    Section that holds the record's asset, when it differs ('time' for tasks)
     *
     * @return  boolean
     */
    public static function canEditRecord($section, $recordId, $ownerId, $parent = null)
    {
        $user  = \Secretary\Joomla::getUser();
        $asset = self::recordAsset($section, $recordId, $parent);

        if ($user->authorise('core.edit', $asset))
        {
            return true;
        }

        return $user->id > 0 && (int) $ownerId === (int) $user->id && $user->authorise('core.edit.own', $asset);
    }

    /**
     * Whether the current user may change the state or the ordering of a
     * record, for the models' canEditState(): Edit State on the record's
     * asset (see recordAsset()), for a record of the active business. Joomla
     * asks the component, past any rule set on the section.
     *
     * @param   object  $record  The row, as the model loaded it
     * @param   string  $view    Section, singular or plural
     *
     * @return  boolean
     */
    public static function canEditState($record, $view)
    {
        if (!self::inActiveBusiness($view, $record))
        {
            return false;
        }

        $section = \Secretary\Application::getSingularSection($view);
        $id      = (int) ($record->id ?? 0);
        $asset   = ($id > 0) ? self::recordAsset($section, $id) : 'com_secretary.' . $section;

        return \Secretary\Joomla::getUser()->authorise('core.edit.state', $asset);
    }

    /**
     * Test if user can delete a record
     * 
     * @param object $record
     * @param string $view
     * @return boolean
     */
    public static function canDelete($record, $view)
    {
        $user = \Secretary\Joomla::getUser();

        if (!self::inActiveBusiness($view, $record))
        {
            return false;
        }

        if (!empty($record->id))
		{
            return $user->authorise('core.delete', 'com_secretary.' . $view . '.' . (int) $record->id);
        }
        
        return $user->authorise('core.delete', 'com_secretary.' . $view);
    }

    public static function JAccessRulestoArray($jaccessrules)
    {
        $rules = array();
        
        foreach ($jaccessrules as $action => $jaccess)
		{
            $actions = array();
            
            foreach ($jaccess as $group => $allow)
			{
                if (is_string($allow))
				{
                    $allow = intval($allow);

                    if ($allow < 2)
                    {
                        $actions[$group] = ((int) $allow);
                    }
                }
                elseif (is_bool($allow))
				{
                    $actions[$group] = ((int) $allow);
                }
            }
            $rules[$action] = $actions;
        }
        
        return $rules;
    }

    /**
     * Returns rules for an asset item
     * 
     * @param number $assetId
     */
    public static function getAssetRules($assetId)
    {
        $db = \Secretary\Database::getDBO();
        $query = $db->getQuery(true);

        $query->select('rules');
        $query->from($db->qn('#__assets'));
        $query->where($db->qn('id') . '=' . intval($assetId));
        $db->setQuery($query);
        $list = $db->loadResult();

        if (!empty($list) && !isset(self::$storedAssetRules[$assetId]))
		{
            $tmp = (array) json_decode($list);
            
            foreach ($tmp as $key => $arr)
			{
                foreach ($arr as $key2 => $val)
				{
                    self::$storedAssetRules[$assetId][$key][(int) $key2] = $val;
                }
            }
        }
    }

    /**
     * Test if usergroup can perform the action for an asset
     * 
     * @param string $assetId
     * @param string $actionname
     * @param string $group
     * @return boolean|NULL
     */
    public static function checkAllow($assetId, $actionname, $group)
    {
        if (isset(self::$storedAssetRules[$assetId][$actionname][(int) $group]))
		{
            return (bool) self::$storedAssetRules[$assetId][$actionname][(int) $group];
        }
        
        return null;
    }

    /**
     * Method to restore both assets table and secretary rules for missing entries
     */
    public static function restoreDefaultSectionAssets()
    {
        if (!\Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary'))
        {
            return false;
        }

        $db = \Secretary\Database::getDBO();

        $sections = \Secretary\Application::$sections;
        unset($sections['system']);
        unset($sections['item']);
        
        foreach ($sections as $singular => $plural)
		{
            $test = FALSE;

            if ($singular == 'component')
            {
                $assetName = 'com_secretary';
            }
            else
            {
                $assetName = 'com_secretary.' . $singular;
            }

            // Check if has entry in assets 
            $query = $db->getQuery(true);
            $db->setQuery('SELECT name FROM #__assets WHERE name = ' . $db->quote($assetName));
            $test = $db->loadResult();

            if (!$test)
			{
                // Get Asset if exists
                $asset = \Joomla\CMS\Table\Table::getInstance('Asset');
                $asset->loadByName($assetName);

                $asset_id = $asset->id;
                $asset->name = $assetName;
                $asset->title = \Joomla\CMS\Language\Text::_('COM_SECRETARY_' . strtoupper($plural));
                $asset->rules = '{}';
                $asset->store();

                // parent id
                if (!($asset_id > 0))
				{
                    \Secretary\Helpers\Access::setParentIdAssets($assetName, $singular);
                }
            }
        }

        // Set Rules for secretary_settings
        \Secretary\Helpers\Access::updateSecretaryRules();
    }

    /**
     * Method to store parent_id and level in assets table
     * 
     * @param string $assetName
     * @param string $section
     * @return boolean
     */
    public static function setParentIdAssets($assetName, $section)
    {
        if (!\Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary'))
        {
            return false;
        }

        $db = \Secretary\Database::getDBO();
        $db->setQuery('SELECT id FROM #__assets WHERE name LIKE "com_secretary"');
        $parentAssetId = $db->loadResult();
        $asset = \Joomla\CMS\Table\Table::getInstance('Asset');
        $asset->loadByName($assetName);
        $asset->parent_id = ($section == 'component') ? 1 : $parentAssetId;
        $asset->level = ($section == 'component') ? 1 : 2;
        
        if (!$asset->store())
		{
            return false;
        }
        $asset->reset();
        
        return true;
    }

    /**
     * Method to set rules in settings by connecting them to assets table
     * 
     * @return boolean
     */
    public static function updateSecretaryRules()
    {
        if (!\Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary'))
        {
            return false;
        }

        // Set Rules for secretary_settings
        $db = \Secretary\Database::getDBO();
        $sections = \Secretary\Application::$sections;
        $newRules = array();

        foreach ($sections as $section => $plural)
		{
            if (in_array($section, array('system', 'item')))
			{
                continue;
            }
            $assetName = ($section == 'component') ? 'com_secretary' : 'com_secretary.' . $section;
            $db->setQuery('SELECT id FROM #__assets WHERE name LIKE ' . $db->quote($assetName));
            $section_id = (int) $db->loadResult();
            $newRules[$section] = ($section_id > 0) ? $section_id : 0;
        }
        $newRules = json_encode($newRules, JSON_NUMERIC_CHECK);
        $query = 'UPDATE ' . $db->qn('#__secretary_settings') . ' SET ' . $db->qn('rules') . '=' . $db->quote($newRules) . ' WHERE ' . $db->qn('id') . ' = 1';
        $db->setQuery($query);
        $db->execute();
    }
}
