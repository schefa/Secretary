<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;

use stdClass;

defined('_JEXEC') or die;

class Connections
{
    private $one;
    private $two;
    private $extension = 'system';
    private $note;

    public function __construct($extension, $myId)
    {
        $this->extension = $extension;
        $this->one = $myId;
    }

    /**
     * Method to get a list of projects and tasks where the contact is involved
     * 
     * @param int $contact_id
     * @return StdClass
     */
    public static function getContactProjects($contact_id)
    {
        $db = \Secretary\Database::getDBO();
        $search = '%"id":"' . (int) $contact_id . '","note%';

        // Times and tasks of the active business only, as in their list.
        $business = \Secretary\Application::company();
        $inBusiness = $db->qn('business') . ' = ' . (int) ($business['id'] ?? 0);

        $query = $db->getQuery(true);
        $query->select($db->quoteName(array('id', 'title', 'startDate', 'endDate')))
            ->from($db->qn('#__secretary_times'))
            ->where('contacts LIKE ' . $db->quote($search))
            ->where($inBusiness);

        $db->setQuery($query);
        $items = $db->loadObjectList();

        $query = $db->getQuery(true);
        $query->select($db->quoteName(array('id', 'title', 'startDate', 'endDate')))
            ->from($db->qn('#__secretary_tasks'))
            ->where('contacts LIKE ' . $db->quote($search))
            ->where($inBusiness);

        $db->setQuery($query);
        $tasks = $db->loadObjectList();

        return (object) array_merge((array) $items, (array) $tasks);
    }

    /**
     * Method to get a connection between a Category and a Template 
     * e.g. Document has a Category and Template and vice versa
     * Document can get Category fields through Template
     * 
     * @param int $templateID
     * @return array list
     */
    public static function getFolderToTemplate($templateID)
    {
        $db = \Secretary\Database::getDBO();
        $query = $db->getQuery(true);

        $query->select('one,two,note')
            ->from($db->qn('#__secretary_connections'))
            ->where('extension = ' . $db->quote("folders") . ' AND ( two = ' . (int) $templateID . ')');

        $db->setQuery($query);
        $items = $db->loadObjectList();
        
        return $items;
    }

    /**
     * The connected contacts for the form's script (featuresList), which
     * prints names and notes as plain text; names are stored HTML-encoded.
     *
     * @param   array  $contacts  Objects with firstname and lastname
     *
     * @return  string  JSON, safe in a script element
     */
    public static function forScript(array $contacts)
    {
        $plain = array();

        foreach ($contacts as $key => $contact)
        {
            $plain[$key] = clone $contact;
            $plain[$key]->firstname = \Secretary\Utilities::cleaner($contact->firstname, true);
            $plain[$key]->lastname = \Secretary\Utilities::cleaner($contact->lastname, true);
        }

        return json_encode($plain, JSON_HEX_TAG);
    }

    /**
     * Whether a form may name the contacts of its features: a contact's
     * connections, the team of an event, project or task, the suppliers of a
     * product. Each must be one the user may see, or one the record names
     * already. The numbers come from the request, and the forms and pages
     * show the names of the contacts named.
     *
     * @param   mixed  $features  The posted features, each with a contact's id
     * @param   int[]  $kept      The contacts the record names already
     *
     * @return  boolean
     */
    public static function allowedFeatures($features, array $kept = array())
    {
        $kept = array_map('intval', $kept);

        foreach ((array) $features as $feature)
        {
            $id = (is_array($feature)) ? (int) ($feature['id'] ?? 0) : 0;

            if ($id < 1 || in_array($id, $kept, true))
            {
                continue;
            }

            $contact = \Secretary\Database::getQuery('subjects', $id, 'id', 'id,business,created_by');

            if (empty($contact) || !Access::canSee('subject', $contact))
            {
                return false;
            }
        }

        return true;
    }

    /**
     * The contacts a record names in its stored features (its contacts column)
     *
     * @param   string|null  $json  The stored features
     *
     * @return  int[]
     */
    public static function featureIds($json)
    {
        $ids = array();

        foreach ((array) json_decode((string) $json, true) as $feature)
        {
            if (is_array($feature) && isset($feature['id']))
            {
                $ids[] = (int) $feature['id'];
            }
        }

        return $ids;
    }

    /**
     * Method to get connections from one startpoint
     */
    public static function getConnections($extension, $one, $both = true)
    {
        $db = \Secretary\Database::getDBO();
        $query = $db->getQuery(true);

        $query->select('one,two,note')
            ->from($db->qn('#__secretary_connections'));
        
        if (true === $both)
		{
            $query->where('extension = ' . $db->quote($extension) . ' AND ( one = ' . (int) $one . ' OR two = ' . (int) $one . ')');
        }
        else
		{
            $query->where('extension = ' . $db->quote($extension) . ' AND ( one = ' . (int) $one . ')');
        }

        $db->setQuery($query);
        $items = $db->loadObjectList();
        
        return $items;
    }

    /**
     * Method to get the contacts that are associated with the contact
     */
    public static function getConnectionsSubjectData($contact_id)
    {
        $db = \Secretary\Database::getDBO();
        $query = $db->getQuery(true);

        $query->select('one,two,note')
            ->from($db->qn('#__secretary_connections'))
            ->where('extension = ' . $db->quote("subjects") . ' AND one = ' . (int) $contact_id);

        $db->setQuery($query);
        $items = $db->loadObjectList();

        if (empty($items))
        {
            return array();
        }

        $query = $db->getQuery(true);
        $result = array();
        
        foreach ($items as $item)
		{
            $query = $db->getQuery(true);
            $query->select("id,CONCAT(firstname,' ',lastname) as fullname")
                ->from($db->qn('#__secretary_subjects'))
                ->where("id =" . (int) $item->two);

            $db->setQuery($query);
            $subject = $db->loadObject();
            
            if (isset($subject->fullname))
			{
                $subject->note = $item->note;
                $subject->fullname = \Secretary\Utilities::cleaner($subject->fullname, true);
                $result[] = $subject;
            }
        }
        
        return $result;
    }

    /**
     * Deletes specific contacts for this (subject) instance
     * 
     * @param array $contacts
     * @return boolean
     */
    public function deleteConnectionsSubjects($contacts)
    {
        if (empty($this->extension) || empty($this->one) || empty($contacts))
        {
            return false;
        }

        $ids = array();
        
        foreach ($contacts as $contact)
		{
            $ids[] = $contact->two;
        }
        $ids = \Secretary\Database::ids($ids);

        if (empty($ids))
        {
            return false;
        }

        $ids = implode(",", $ids);

        $db = \Secretary\Database::getDBO();
        $query = $db->getQuery(true);
        $query->delete('#__secretary_connections');
        $query->where('extension = ' . $db->quote($this->extension) . ' AND (( one = ' . (int) $this->one . ' AND two in (' . $ids . ')) OR ( one in (' . $ids . ') AND two = ' . (int) $this->one . '))');

        $db->setQuery($query);
        $db->execute();
    }

    /**
     * Deletes connections to this instance
     * 
     * @param boolean $bothWays search for this instance also as the second connection to another item 
     * @return boolean
     */
    public function deleteConnections($bothWays = true)
    {

        if (empty($this->extension) || empty($this->one))
        {
            return false;
        }

        $db = \Secretary\Database::getDBO();
        $query = $db->getQuery(true);
        $query->delete('#__secretary_connections');

        if (true === $bothWays)
		{
            $query->where('extension = ' . $db->quote($this->extension) . ' AND ( one = ' . (int) $this->one . ' OR two = ' . (int) $this->one . ')');
        }
        else
		{
            $query->where('extension = ' . $db->quote($this->extension) . ' AND ( one = ' . (int) $this->one . ')');
        }

        $db->setQuery($query);
        $db->execute();
    }

    /**
     * Method to connect a second item to this instance
     * An item can be a subject or anything else 
     * This method is used to logically couple
     * 
     * @param number $two
     * @param string $note
     * @param boolean $both
     * @return boolean
     */
    public function addConnection($two, $note, $both = false)
    {

        if (empty($this->extension) || empty($this->one))
        {
            return false;
        }

        $db = \Secretary\Database::getDBO();
        $query = $db->getQuery(true);

        $query->select('one')
            ->from($db->quoteName('#__secretary_connections'))
            ->where("one = " . (int) $this->one . " AND two = " . (int) $two . " AND extension = " . $db->quote($this->extension));

        $db->setQuery($query);
        $exists = $db->loadResult();

        if (empty($exists))
		{
            $columns = array('extension', 'one', 'two', 'note');
            $values = array($db->quote($this->extension), (int) $this->one, (int) $two, $db->quote($note));

            $query = $db->getQuery(true);
            $query->insert($db->quoteName('#__secretary_connections'))
                ->columns($db->quoteName($columns))
                ->values(implode(',', $values));

            $db->setQuery($query);
            $db->execute();

        }
        else
		{
            $query = $db->getQuery(true);
            $query->update($db->quoteName('#__secretary_connections'))
                ->set("note = " . $db->quote($note))
                ->where('extension = ' . $db->quote($this->extension))
                ->where('one = ' . (int) $this->one)
                ->where('two = ' . (int) $two);
            $db->setQuery($query);
            $db->execute();
        }

        if ($both)
		{
            $query = $db->getQuery(true);
            $query->select('one')
                ->from($db->quoteName('#__secretary_connections'))
                ->where("one = " . (int) $two)
                ->where("two = " . (int) $this->one)
                ->where("extension = " . $db->quote($this->extension));

            $db->setQuery($query);
            $exists = $db->loadResult();

            if (empty($exists))
			{
                $in = new stdClass;
                $in->extension = $this->extension;
                $in->one = (int) $two;
                $in->two = (int) $this->one;
                $in->note = "";
                $result = $db->insertObject('#__secretary_connections', $in);
            }
        }

    }

}