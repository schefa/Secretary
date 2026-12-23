<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryModelSubjects extends \Joomla\CMS\MVC\Model\ListModel
{
    /**
     * The postcodes the summary beside the list names one by one
     */
    public const STATS_POSTCODES = 25;

    private $app;
    private $business;
    private $catId;
    private $layout;
    private $zip;
    private $withoutZip;

    /**
     * Class constructor
     * 
     * @param array $config
     */
    public function __construct($config = array())
    {

        $this->app        = \Secretary\Joomla::getApplication();
        $this->zip        = $this->app->input->getVar('zip');
        $this->withoutZip = $this->app->input->getBool('nozip');
        $this->catId      = $this->app->input->getInt('catid');
        $this->layout     = $this->app->input->getCmd('layout');
        $this->business   = Secretary\Application::company();

        if (empty($config['filter_fields']))
		{
            if ($this->layout == 'modaljusers')
			{
                $config['filter_fields'] = array(
                    'username', 'a.username',
                    'name', 'a.name'
                );
            }
            else
			{
                $config['filter_fields'] = array(
                    'id', 'a.id',
                    'ordering', 'a.ordering',
                    'firstname', 'a.firstname',
                    'lastname', 'a.lastname',
                    'number', 'a.number',
                    'street', 'a.street',
                    'zip', 'a.zip',
                    'location', 'a.location',
                    'country', 'a.country',
                    'phone', 'a.phone',
                    'email', 'a.email',
                    'state', 'a.state',
                    'created_by', 'a.created_by',
                    'created', 'a.created',
                    'category'
                );
            }
        }

        parent::__construct($config);
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\MVC\Model\ListModel::populateState()
     */
    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState('a.lastname', 'asc');

        if ($this->layout == 'modaljusers')
        {
            $this->setState('list.ordering', null);
        }

        $search = $this->app->getUserStateFromRequest($this->context . '.filter.search', 'filter_search');
        $this->setState('filter.search', $search);

        $published = $this->app->getUserStateFromRequest($this->context . '.filter.state', 'filter_published', '', 'string');
        $this->setState('filter.state', $published);

        $params = Secretary\Application::parameters();
        $this->setState('params', $params);
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\MVC\Model\ListModel::getStoreId()
     */
    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.state');
        
        return parent::getStoreId($id);
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\MVC\Model\ListModel::getListQuery()
     */
    protected function getListQuery()
    {
        $db        = $this->getDbo();
        $query    = $db->getQuery(true);
        $search = $this->getState('filter.search');

        $orderCol = $this->state->get('list.ordering');
        $orderDirn = $this->state->get('list.direction');
        $letter    = \Secretary\Navigation::activeLetter();

        if ($this->layout == 'modaljusers')
		{
            $query->select('a.id,a.name,a.username,a.email');
            $query->from($db->qn('#__users', 'a'));

            if (!empty($search))
			{
                $search = $db->Quote('' . $db->escape($search, true) . '%');
                $query->where(' ( a.name LIKE ' . $search . ' OR a.username LIKE ' . $search . ')');
            }

            $query->select('map2.group_id');
            $query->join('LEFT', $db->qn('#__user_usergroup_map', 'map2') . ' ON map2.user_id = a.id');
            $query->group($db->qn(array('a.id', 'a.name', 'a.username', 'a.email')));

            $query->select('map3.title AS group_title');
            $query->join('LEFT', $db->qn('#__usergroups', 'map3') . ' ON map3.id = map2.group_id');
        }
        else
		{
            // Select 
            $query->select('a.*');
            $query->from($db->qn('#__secretary_subjects', 'a'));

            // Join status
            $query->select('s.title AS status_title,s.icon,s.description AS tooltip,s.class');
            $query->leftJoin($db->qn('#__secretary_status', 's') . ' ON s.id = a.state');

            // Join categories
            $query->select("c.title AS category");
            $query->join("LEFT", $db->qn('#__secretary_folders', 'c') . ' ON c.id=a.catid');

            // Join over the users for the checked out user
            $query->select("uc.name AS editor");
            $query->join("LEFT",  $db->qn('#__users', 'uc') . ' ON uc.id=a.checked_out');

            // Join over the user field 'created_by'
            $query->select('created_by.name AS created_by');
            $query->join('LEFT',  $db->qn('#__users', 'created_by') . ' ON created_by.id = a.created_by');

            $query->where($db->qn('a.business') . ' = ' . (int) $this->business['id']);

            // Filter by published state
            $published = $this->getState('filter.state');
            
            if (is_numeric($published))
			{
                $query->where($db->qn('a.state') . '=' . (int) $published);
            }

            // Required Email
            $email = $this->app->input->getInt('email');
    
            if ($email === 1)
            {
                    $query->where('a.email != ""');
            }

            // Filter by search in title
            if (!empty($search))
			{
                $matches = array();

                // From the start of a name, a space stands for anything between
                foreach (\Secretary\Utilities::storedForms($search) as $form)
                {
                    $start = $db->quote(str_replace(' ', '%', $db->escape($form, true)) . '%', false);
                    $matches[] = 'a.lastname LIKE ' . $start;
                    $matches[] = "CONCAT(a.firstname, ' ', a.lastname) LIKE " . $start;
                }

                $query->where('(' . implode(' OR ', $matches) . ')');
            }

            if (!empty($this->zip))
			{
                $query->where($db->qn('a.zip') . '=' . $db->quote($this->zip));
            }

            // The contacts the postcode summary lists as without one
            if ($this->withoutZip)
			{
                $query->where('(' . $db->qn('a.zip') . ' IS NULL OR TRIM(' . $db->qn('a.zip') . ') = ' . $db->quote('') . ')');
            }

            if (!empty($letter))
			{
                $query->where(\Secretary\Navigation::letterCondition('a.lastname', $letter));
            }

            // Filter by all categories
            if (!empty($this->catId))
			{
                $subCategories = \Secretary\Helpers\Folders::subCategories($this->catId);

                if (is_array($subCategories))
                {
                    $subCategories = implode(",", $subCategories);
                }
                $query->where($db->qn('a.catid') . ' IN (' . $subCategories . ')');
            }
        }

        // Add the list ordering clause.
        if ($orderCol && $orderDirn)
		{
            $query->order($db->escape($orderCol . ' ' . $orderDirn));
        }

        return $query;
    }

    /**
     * Method to prepare the items
     * 
     * {@inheritDoc}
     * @see \Joomla\CMS\MVC\Model\ListModel::getItems()
     */
    public function getItems()
    {
        $items = parent::getItems();
        $result = array();
        $user = \Secretary\Joomla::getUser();

        foreach ($items as $item)
		{
            // START Permission 
            $canSee = false;
            $item->canChange = false;
            $item->canCheckin = false;
            $item->canEdit = false;
            
            if (
                isset($item->created_by) && ($user->id == $item->created_by && $user->authorise('core.edit.own', 'com_secretary.subject'))
                || $user->authorise('core.edit', 'com_secretary.subject')
            )
			{
                $canSee = true;
                $item->canEdit = true;
                $item->canChange    = true;
                $item->canCheckin = true;
            }

            if (!$item->canCheckin)
            {
            	$item->canCheckin = $user->authorise('core.admin', 'com_secretary');
            }
            
            if (!$item->canChange)
            {
            	$item->canChange = $user->authorise('core.edit.state', 'com_secretary.subject');
            }
            
            if (!$canSee)
            {
            	$canSee = $user->authorise('core.show.other', 'com_secretary.subject.' . $item->id);
            }

            if (!$canSee)
            {
            	continue;
            }
            // END Permission

            // The dialog "modaljusers" lists Joomla's users, which have none of this.
            if ($this->layout !== 'modaljusers')
            {
                // firstname/lastname/street/zip/location/phone/email are stored in cleaner()'s
                // HTML-entity-encoded form; decode them back here (once, centrally for the whole
                // list) rather than leaving every template that displays these fields to rely on
                // the browser happening to decode entities in text/attribute contexts on its own.
                $item->firstname   = \Secretary\Utilities::cleaner($item->firstname, true);
                $item->lastname    = \Secretary\Utilities::cleaner($item->lastname, true);
                $item->street      = \Secretary\Utilities::cleaner($item->street, true);
                $item->zip         = \Secretary\Utilities::cleaner($item->zip, true);
                $item->location    = \Secretary\Utilities::cleaner($item->location, true);
                $item->phone       = \Secretary\Utilities::cleaner($item->phone, true);
                $item->email       = \Secretary\Utilities::cleaner($item->email, true);

                $item->fullname = (!empty($item->firstname)) ? trim($item->firstname . ' ' . $item->lastname) : trim($item->lastname);
            }

            $result[] = $item;
        }

        return $result;
    }

    /**
     * The postcode summary beside the list: how many contacts each postcode
     * has, of all contacts of the business the user may see, whatever the
     * list shows. The most frequent postcodes come one by one, up to
     * STATS_POSTCODES of them; the contacts of every further postcode are
     * counted together, as are those without one.
     *
     * @return  array  'postcodes' (objects with zip, location and total),
     *                 'other' and 'without' (numbers of contacts)
     */
    public function getStatsLocation()
    {
        $db = $this->getDbo();
        $zip = 'COALESCE(TRIM(' . $db->qn('a.zip') . '), ' . $db->quote('') . ')';

        $query = $db->getQuery(true)
            ->select($zip . ' AS ' . $db->qn('postcode'))
            ->select('COUNT(*) AS ' . $db->qn('total'))
            // One of the places written with the postcode, a written one if any
            ->select('MAX(TRIM(' . $db->qn('a.location') . ')) AS ' . $db->qn('location'))
            ->from($db->qn('#__secretary_subjects', 'a'))
            ->where($db->qn('a.business') . ' = ' . (int) $this->business['id'])
            ->group($zip)
            ->order($db->qn('total') . ' DESC, ' . $db->qn('postcode') . ' ASC');

        if (($visible = \Secretary\Helpers\Access::visibleCondition('subject', 'a')) !== null)
        {
            $query->where($visible);
        }

        $stats = array('postcodes' => array(), 'other' => 0, 'without' => 0);

        foreach ($db->setQuery($query)->loadObjectList() as $row)
        {
            if ($row->postcode === '')
            {
                $stats['without'] += (int) $row->total;
            }
            elseif (count($stats['postcodes']) < self::STATS_POSTCODES)
            {
                $stats['postcodes'][] = (object) array(
                    'zip'      => \Secretary\Utilities::cleaner($row->postcode, true),
                    'location' => \Secretary\Utilities::cleaner($row->location, true),
                    'total'    => (int) $row->total,
                );
            }
            else
            {
                $stats['other'] += (int) $row->total;
            }
        }

        return $stats;
    }
}
