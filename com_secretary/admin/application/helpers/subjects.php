<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;

use stdClass;

defined('_JEXEC') or die;

class Subjects
{
	public static $selectedColumns = array(
		'category' => true,
		'street' => false,
		'zip' => true,
		'location' => true,
		'country' => false,
		'phone' => false,
		'email' => false,
		'number' => false,
		'id' => false,
	);

	public static function cleanSubject($array)
	{
		foreach ($array as $i => $a)
		{
			// Columns a contact never filled in are NULL
			$array[$i] = \Secretary\Utilities::cleaner(trim((string) $a));
		}
		
        return $array;
	}

	/**
	 * A person's name as one text, split as contacts store it: the last word
	 * is the last name, the words before it the first name.
	 *
	 * @param   string  $name
	 *
	 * @return  string[]  first name and last name
	 */
	public static function splitName($name)
	{
		$words = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
		$lastname = (string) array_pop($words);

		return array(implode(' ', $words), $lastname);
	}

	/**
	 * The id of a contact of the active business with these details, encoded
	 * as cleanSubject() does. An empty one is not compared. Only a contact the
	 * user may see is found: the name and place of another one would make it
	 * the contact of the user's document.
	 *
	 * @param   integer  $gender
	 *
	 * @return  mixed  the id, null if there is none
	 */
	public static function getSubjectByName($gender, $lastname, $firstname = false, $street = false, $zip = false, $location = false)
	{
		$business = \Secretary\Application::company();

		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);
		$query->select($db->qn(array('id', 'business', 'created_by', 'firstname', 'lastname', 'street', 'zip', 'location')))
			->from($db->qn('#__secretary_subjects'))
			->where($db->qn('business') . '=' . (int) $business['id'])
			->where($db->qn('gender') . '=' . (int) $gender)
			->order($db->qn('id') . ' ASC');

		$typed = array();

		foreach (array_filter(compact('firstname', 'lastname', 'street', 'zip', 'location')) as $column => $value)
		{
			$typed[$column] = \Secretary\Utilities::cleaner($value, true);
			$forms = array_map(array($db, 'quote'), \Secretary\Utilities::storedForms($typed[$column]));
			$query->where($db->qn($column) . ' IN (' . implode(',', $forms) . ')');
		}

		// The database may take "Müller" and "Muller" for the same word. They
		// are two names: only the case may differ.
		$key = function ($text) {
			return mb_strtolower(trim($text));
		};

		foreach ($db->setQuery($query)->loadObjectList() as $contact)
		{
			foreach ($typed as $column => $value)
			{
				if ($key(\Secretary\Utilities::cleaner($contact->$column, true)) !== $key($value))
				{
					continue 2;
				}
			}

			if (!\Secretary\Helpers\Access::canSee('subject', $contact))
			{
				continue;
			}

			return $contact->id;
		}

		return null;
	}

	public static function addNewSubject($subject, $timestamp = false, $created_by = false)
	{
		$zip = '';

		$gender = (int) $subject[0];
		$name = $subject[1];
		$street = $subject[2];
		$zip = $subject[3];
		$location = $subject[4];
		$phone = $subject[5];
		$email = $subject[6];

		if ($gender == 2)
		{
			$lastname = trim($name);
			$firstname = '';
		}
        else
		{
			list($firstname, $lastname) = self::splitName($name);
		}

		$subjectID = self::getSubjectByName($gender, $lastname, $firstname, $street, $zip, $location);

		// Insert the object into the user profile table.
		if (empty($subjectID) && !empty($subject[1]))
		{
			// Create and populate an object.
			$db = \Secretary\Database::getDbo();
			$profile = new stdClass;

			// The position on the map
			$coords = (!empty($subject[3])) ? \Secretary\Helpers\Locations::getCoords($street, $zip, $location) : array();
			$profile->lat = (isset($coords['lat'])) ? $coords['lat'] : 0.0;
			$profile->lng = (isset($coords['lng'])) ? $coords['lng'] : 0.0;

			// sollte im constructor stehen funx aber nicht
			$business = \Secretary\Application::company();

			// Prepare Object
			$profile->business = $business['id'];
			$profile->gender = $gender;
			$profile->firstname = $firstname;
			$profile->lastname = $lastname;
			$profile->street = $street;
			$profile->zip = $zip;
			$profile->location = $location;
			$profile->phone = $phone;
			$profile->email = $email;
			$profile->created_by = (int) ((empty($created_by)) ? 0 : $created_by);
			$profile->created = $timestamp;

			$result = $db->insertObject('#__secretary_subjects', $profile);
			$subjectID = $db->insertid();

			// Activity
			\Secretary\Helpers\Activity::set('subjects', 'created', 0, $subjectID, \Secretary\Joomla::getUser()->id);
		}

		return $subjectID;
	}


	/**
	 * Contact autocomplete: up to ten contacts the current user may see.
	 *
	 * There used to be a second source, 'users', that searched the whole
	 * Joomla user table; nothing in the component asked for it.
	 */
	public static function getSubjects($search)
	{
		$json = array();

		if (!isset($search))
		{
			exit;
		}

		$business = \Secretary\Application::company();
		$db = \Secretary\Database::getDBO();

		$query = $db->getQuery(true);
		$query->select($db->qn(array('s.id', 's.gender', 's.firstname', 's.lastname', 's.street', 's.zip', 's.location', 's.phone', 's.email', 's.created_by')))
			->from($db->qn('#__secretary_subjects', 's'))
			->where('s.business = ' . (int) $business['id'])
			->where(\Secretary\Database::contains(array("CONCAT(s.firstname, ' ', s.lastname)"), $search))
			->order('s.lastname ASC');

		// Filtered per item like the contacts list: the answer carries
		// address, phone and e-mail.
		foreach (\Secretary\Helpers\Access::loadVisible($query, 'subject') as $result)
		{
			$json[] = array(
				'connections' => \Secretary\Helpers\Connections::getConnectionsSubjectData($result->id),
				'id'          => (int) $result->id,
				'value'       => \Secretary\Utilities::cleaner($result->firstname, true) . ' ' . \Secretary\Utilities::cleaner($result->lastname, true),
				'street'      => \Secretary\Utilities::cleaner($result->street, true),
				'zip'         => $result->zip,
				'location'    => \Secretary\Utilities::cleaner($result->location, true),
				'phone'       => $result->phone,
				'email'       => $result->email,
				'gender'      => $result->gender,
			);
		}

		flush();

		return json_encode($json);
	}

	/**
	 * Makes a contact of the active business of every Joomla user who has
	 * none there yet: no contact with the user's email address, none of the
	 * user's name. Run again, it adds only the users added since.
	 *
	 * @return string The message for the user, HTML
	 */
	public static function importUsers()
	{
		$db = \Secretary\Database::getDBO();
		$business = \Secretary\Application::company();

		try
		{
			$allUsers = $db->setQuery(
				$db->getQuery(true)
					->select($db->qn(array('id', 'name', 'email', 'registerDate')))
					->from($db->qn('#__users'))
			)->loadObjectList();

			$contacts = $db->setQuery(
				$db->getQuery(true)
					->select($db->qn(array('id', 'firstname', 'lastname', 'email')))
					->from($db->qn('#__secretary_subjects'))
					->where($db->qn('business') . ' = ' . (int) $business['id'])
			)->loadObjectList();
		}
        catch (\RuntimeException $e)
		{
			\Joomla\CMS\Factory::getApplication()->enqueueMessage($e->getMessage(), 'warning');

            return false;
		}

		// Compared as typed (contacts store them HTML-encoded) and without case
		$key = function ($text) {
			return mb_strtolower(trim(html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8')));
		};
		$ids    = array();
		$emails = array();
		$names  = array();

		foreach ($contacts as $contact)
		{
			$ids[(int) $contact->id] = true;
			$emails[$key($contact->email)] = true;
			$names[$key($contact->firstname) . '|' . $key($contact->lastname)] = true;
		}

		$added = array();

		foreach ($allUsers as $u)
		{
			list($firstname, $lastname) = self::splitName($u->name);
			$name  = $key($firstname) . '|' . $key($lastname);
			$email = $key($u->email);

			if ($lastname === '' || ($email !== '' && isset($emails[$email])) || isset($names[$name]))
			{
				continue;
			}

			$subject = self::cleanSubject(array(0, $u->name, '', '', '', '', $u->email));
			$id = (int) self::addNewSubject($subject, $u->registerDate, $u->id);
			$emails[$email] = true;
			$names[$name] = true;

			// addNewSubject() hands back a contact it finds by the name
			if ($id < 1 || isset($ids[$id]))
			{
				continue;
			}

			$ids[$id] = true;
			$added[] = htmlspecialchars($u->name, ENT_QUOTES, 'UTF-8');
		}

		if (empty($added))
		{
			return \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECTS_IMPORT_NOONE');
		}

		return \Joomla\CMS\Language\Text::plural('COM_SECRETARY_SUBJECTS_IMPORT_ADDED_NAMES', count($added)) . '<br>' . implode(', ', $added);
	}

	public static function convertIDtoJSON($id)
	{
		$id = (int) $id;
		$subject = array("", "", "", "", "", "");
		
        if (!empty($id))
		{
			$subAssoc = \Secretary\Database::getQuery('subjects', $id, 'id', 'gender,firstname,lastname,street,zip,location,phone,email', 'loadAssoc');
			$subject[0] = $subAssoc['gender'];
			$subject[1] = $subAssoc['firstname'] . ' ' . $subAssoc['lastname'];
			$subject[2] = $subAssoc['street'];
			$subject[3] = $subAssoc['zip'];
			$subject[4] = $subAssoc['location'];
			$subject[5] = $subAssoc['phone'];
			$subject[6] = $subAssoc['email'];
		}
		
        return json_encode($subject);
	}


	public static function searchLocations($term, $field)
	{
		$json = array();

		if (!isset($term) || !in_array($field, array('zip', 'location'), true))
		{
			return json_encode($json);
		}

		$business = \Secretary\Application::company();
		$db = \Secretary\Database::getDBO();

		// The values are parts of contacts' addresses: only contacts of this
		// business that the user may see, as in the contact search.
		$query = $db->getQuery(true)
			->select($db->qn(array('id', 'created_by', 'zip', 'location')))
			->from($db->qn('#__secretary_subjects'))
			->where($db->qn('business') . ' = ' . (int) $business['id'])
			->where(\Secretary\Database::contains(array($db->qn($field)), $term))
			->order($db->qn($field) . ', ' . $db->qn('id'));

		foreach (\Secretary\Helpers\Access::loadVisible($query, 'subject', 10, $field) as $result)
		{
			$json[] = array(
				'value'    => \Secretary\Utilities::cleaner($result->$field, true),
				'zip'      => \Secretary\Utilities::cleaner($result->zip, true),
				'location' => \Secretary\Utilities::cleaner($result->location, true),
			);
		}

		return json_encode($json);
	}
}