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
    private static $userContacts = array();

    /**
     * Sections whose records belong to one business, with their tables: their
     * lists show the records of the active business only. Times are events
     * and projects; tasks carry the business of their project. Locations and
     * templates are shared by every business, so they are not here.
     */
    private static $businessSections = array(
        'document' => 'documents',
        'folder'   => 'folders',
        'product'  => 'products',
        'subject'  => 'subjects',
        'task'     => 'tasks',
        'time'     => 'times',
    );

    /**
     * The key of $businessSections for a section, singular or plural. Tasks
     * are no section of their own (their rights are the times section's), so
     * Application::getSingularSection() does not know them.
     *
     * @param   string  $section  Section ('document', 'subjects', 'tasks')
     *
     * @return  string|null  null for a section that is not business-scoped
     */
    private static function businessSection($section)
    {
        $section  = (string) $section;
        $singular = \Secretary\Application::getSingularSection($section)
            ?? (($section === 'tasks') ? 'task' : $section);

        return isset(self::$businessSections[$singular]) ? $singular : null;
    }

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
     * @param   string        $section  Section, singular or plural ('document', 'subjects', 'task')
     * @param   object|array  $record   A row from the database: its id, and its business if
     *                                  the row has it (it is looked up otherwise)
     *
     * @return  boolean
     */
    public static function inActiveBusiness($section, $record)
    {
        $section = self::businessSection($section);

        if ($section === null)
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
     * @param   string  $section  Section, singular or plural ('times', 'tasks')
     * @param   mixed   $ids      Row ids as posted
     *
     * @return  integer[]  Not in the order of $ids
     */
    public static function idsInActiveBusiness($section, $ids)
    {
        $section = self::businessSection($section);
        $ids     = \Secretary\Database::ids($ids);

        if (empty($ids) || $section === null)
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

    /**
     * Whether the current user may see the reports: Show on them, and on the
     * documents, contacts and products they sum up, the records of others
     * as well (Show other or Edit on the section, as canSee() counts them).
     * The reports add up every record of the business, whoever made it.
     *
     * @return  boolean
     */
    public static function canSeeReports()
    {
        $user = Joomla::getUser();

        if (!$user->authorise('core.show', 'com_secretary.reports'))
        {
            return false;
        }

        foreach (array('document', 'subject', 'product') as $section)
        {
            $asset = 'com_secretary.' . $section;

            if (
                !$user->authorise('core.show', $asset)
                || !($user->authorise('core.show.other', $asset) || $user->authorise('core.edit', $asset))
            )
            {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the current user may see a record's single view: Show on the
     * section, and then the record is the user's own or the user holds Show
     * other on it or on the section. A record without an owner (created_by
     * 0, or none passed) is nobody's own.
     *
     * @param   string   $section     Singular section ('business')
     * @param   integer  $id          Record id, 0 for none
     * @param   mixed    $created_by  The record's owner from the database
     *
     * @return  boolean
     */
    public static function show($section, $id = 0, $created_by = '')
    {
        $user = \Secretary\Joomla::getUser();
        $id   = (int) $id;

        if ($id > 0 && !self::inActiveBusiness($section, array('id' => $id)))
        {
            return false;
        }

        if (\Secretary\Helpers\Access::checkAdmin())
        {
            return true;
        }

        $asset = 'com_secretary' . ((!empty($section)) ? ('.' . $section) : '');

        // Show on the section comes first, as in the list views and canSee().
        if (!$user->authorise('core.show', $asset))
        {
            return false;
        }

        if ($id < 1 || empty($section))
        {
            return true;
        }

        $recordAsset = self::recordAsset($section, $id);

        // Both sides cast: created_by is a string from the database, and
        // User::$id is a string after User::load() but an integer after
        // bind(). Compared strictly, the owner matched only by chance: the
        // contact and time views pass an integer and never matched a
        // session user. An owner of 0 is nobody's.
        return ((int) $created_by > 0 && (int) $created_by === (int) $user->id)
            || $user->authorise('core.show.other', $recordAsset)
            || $user->authorise('core.show.other', $asset);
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
            $contactId = self::userContactId();

            return $contactId > 0 && $contactId === (int) $item->subjectid;
        }

        return false;
    }

    /**
     * The current user's own contact: the first contact of the active
     * business that the user created (the user import creates it with the
     * user as its creator). A document addressed to it is the user's own,
     * see canSee().
     *
     * @return  integer  Contact id, 0 if the user has none
     */
    public static function userContactId()
    {
        $userId  = (int) Joomla::getUser()->id;
        $company = \Secretary\Application::company();

        if ($userId < 1 || empty($company['id']))
        {
            return 0;
        }

        $key = $userId . ':' . (int) $company['id'];

        if (!isset(self::$userContacts[$key]))
        {
            $db = \Secretary\Database::getDBO();
            $query = $db->getQuery(true)
                ->select($db->qn('id'))
                ->from($db->qn('#__secretary_subjects'))
                ->where($db->qn('created_by') . ' = ' . $userId)
                ->where($db->qn('business') . ' = ' . (int) $company['id'])
                ->order($db->qn('id') . ' ASC');

            self::$userContacts[$key] = (int) $db->setQuery($query, 0, 1)->loadResult();
        }

        return self::$userContacts[$key];
    }

    /**
     * Ids of a section's items whose own asset grants the current user an
     * action. Only assets with a rule for that action can grant more than
     * the section does.
     *
     * @param   string  $section  Singular section ('document')
     * @param   string  $action   Action ('core.show.other')
     *
     * @return  integer[]
     */
    public static function itemsGranting($section, $action)
    {
        $db     = \Secretary\Database::getDBO();
        $user   = Joomla::getUser();
        $prefix = 'com_secretary.' . $section . '.';
        $query  = $db->getQuery(true)
            ->select($db->qn('name'))
            ->from($db->qn('#__assets'))
            ->where($db->qn('name') . ' LIKE ' . $db->quote($db->escape($prefix, true) . '%', false))
            ->where($db->qn('rules') . ' LIKE ' . $db->quote('%' . $db->escape(json_encode($action), true) . '%', false));

        $ids = array();

        foreach ($db->setQuery($query)->loadColumn() as $name)
        {
            $id = substr($name, strlen($prefix));

            if (ctype_digit($id) && $user->authorise($action, $name))
            {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    /**
     * SQL condition that keeps the rows of a list that canSee() lets the
     * current user see, so that the pagination counts what the list shows.
     * The list still checks each row with canSee().
     *
     * @param   string  $section  Singular section ('document')
     * @param   string  $alias    Alias of the section's table in the query
     *
     * @return  string|null  null when the user may see every row
     */
    public static function visibleCondition($section, $alias = 'a')
    {
        $user  = Joomla::getUser();
        $asset = 'com_secretary.' . $section;
        $db    = \Secretary\Database::getDBO();

        if (!$user->authorise('core.show', $asset))
        {
            return '0 = 1';
        }

        if ($user->authorise('core.show.other', $asset) || $user->authorise('core.edit', $asset))
        {
            return null;
        }

        $visible = array();

        if ((int) $user->id > 0)
        {
            $visible[] = $db->qn($alias . '.created_by') . ' = ' . (int) $user->id;

            if ($section === 'document' && ($contactId = self::userContactId()) > 0)
            {
                $visible[] = $db->qn($alias . '.subjectid') . ' = ' . $contactId;
            }
        }

        if ($granted = self::itemsGranting($section, 'core.show.other'))
        {
            $visible[] = $db->qn($alias . '.id') . ' IN (' . implode(',', $granted) . ')';
        }

        return empty($visible) ? '0 = 1' : '(' . implode(' OR ', $visible) . ')';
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
                // As read: stored encoded and as typed it is one value
                $value = ($distinct !== null) ? \Secretary\Utilities::cleaner($result->$distinct, true) : null;

                if ($distinct !== null && isset($seen[$value]))
                {
                    continue;
                }

                if (!self::canSee($section, $result))
                {
                    continue;
                }

                if ($distinct !== null)
                {
                    $seen[$value] = true;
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

    /**
     * Whether the current user may open a record's edit form, and with it
     * its edit button: as saving asks, past a rule on the record itself
     * (canEditRecord()). Without a record, Create. Show on the section, too.
     *
     * @param   string   $section     Singular section ('document')
     * @param   integer  $id          Record id
     * @param   integer  $created_by  Who created the record, from the database
     *
     * @return  boolean
     */
    public static function edit($section = '', $id = '', $created_by = '')
    {
        $test = false;
        $user = \Secretary\Joomla::getUser();

        if ((int) $id > 0 && !self::inActiveBusiness($section, array('id' => (int) $id)))
        {
            return false;
        }

        $record  = (string) $section;
        $section = (!empty($section)) ? ('.' . $section) : '';

        // Edit
        if ((int) $id > 0 && $record !== '')
        {
            $test = self::canEditRecord($record, (int) $id, (int) $created_by);
        }
        elseif (isset($id) && isset($created_by))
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

        // Seeing it is the rule of the list and of every other way to a
        // document (see canSee()).
        return $layout != 'edit' && self::canSee($section, $item);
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
     * Edit on the project, or Edit Own on a project the user created, of the
     * active business.
     *
     * @param   integer  $projectId  Id of the project (a times row)
     *
     * @return  boolean
     */
    public static function allowEditProject($projectId)
    {
        $project = \Secretary\Database::getQuery('times', (int) $projectId, 'id', 'id,business,extension,created_by', 'loadObject', true);

        if (empty($project) || $project->extension !== 'projects' || !self::inActiveBusiness('time', $project))
        {
            return false;
        }

        return self::canEditRecord('time', (int) $project->id, (int) $project->created_by);
    }

    /**
     * Whether the current user may edit a task of the active business. A
     * task has no owner of its own: Edit Own goes by its project's, and Edit
     * by the task's asset or else the times section.
     *
     * @param   integer  $taskId  Id of the task
     *
     * @return  boolean
     */
    public static function allowEditTask($taskId)
    {
        $task = \Secretary\Database::getQuery('tasks', (int) $taskId, 'id', 'id,business,projectID', 'loadObject', true);

        if (empty($task) || !self::inActiveBusiness('task', $task))
        {
            return false;
        }

        $ownerId = (int) \Secretary\Database::getQuery('times', (int) $task->projectID, 'id', 'created_by', 'loadResult', true);

        return self::canEditRecord('task', (int) $task->id, $ownerId, 'time');
    }

    /**
     * Whether the current user may see a task's single view or, with $edit,
     * its edit form.
     *
     * A task has no owner, so show() and edit() would take every task for
     * the user's own. It goes with its project instead: the single view is
     * for whoever may see the project (show()), the edit form follows the
     * task controller (allowEditTask(), or allowEditProject() for a new task
     * of that project).
     *
     * @param   object   $task  The task as the model loaded it: id, business, projectID
     * @param   boolean  $edit  The edit form instead of the single view
     *
     * @return  boolean
     */
    public static function showTask($task, $edit = false)
    {
        $id        = (int) ($task->id ?? 0);
        $projectId = (int) ($task->projectID ?? 0);

        if ($edit)
        {
            return \Secretary\Joomla::getUser()->authorise('core.show', 'com_secretary.time')
                && (($id > 0) ? self::allowEditTask($id) : self::allowEditProject($projectId));
        }

        if ($id < 1 || !self::inActiveBusiness('task', $task))
        {
            return false;
        }

        $project = \Secretary\Database::getQuery('times', $projectId, 'id', 'id,created_by', 'loadObject', true);

        return !empty($project) && self::show('time', $projectId, (int) $project->created_by);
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

        $sections = \Secretary\Application::$sections;
        unset($sections['system']);
        unset($sections['item']);

        foreach (array_keys($sections) as $singular)
		{
            \Secretary\Assets::sectionId($singular);
        }

        // Set Rules for secretary_settings
        \Secretary\Helpers\Access::updateSecretaryRules();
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
