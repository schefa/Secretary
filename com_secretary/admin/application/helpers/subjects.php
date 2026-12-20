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

	public static function getSubjectByName($gender, $lastname, $firstname = false, $street = false, $zip = false, $location = false)
	{
		// Naive Lösung für das Holen der gespeicherten ID
		// Idee war: Wir speichern die Werte zuerst und suchen danach nach eben diesen Werten und der zugehörigen ID
		// Neu: $subjectID	= $db->insertid();

		// sollte im constructor stehen funx aber nicht
		$business = \Secretary\Application::company();

		// test if Exists
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);
		$query->select("id")
			->from($db->qn('#__secretary_subjects'))
			->where($db->qn('business') . '=' . (int) $business['id'])
			->where($db->qn('gender') . '=' . (int) $gender);

		if (!empty($firstname))
		{
			$query->where($db->qn('firstname') . '=' . $db->quote($firstname));
		}
		
        if (!empty($lastname))
		{
			$query->where($db->qn('lastname') . '=' . $db->quote($lastname));
		}
		
        if (!empty($street))
		{
			$query->where($db->qn('street') . '=' . $db->quote($street));
		}
		
        if (!empty($zip))
		{
			$query->where($db->qn('zip') . '=' . $db->quote($zip));
		}
		
        if (!empty($location))
		{
			$query->where($db->qn('location') . '=' . $db->quote($location));
		}

		$db->setQuery($query);
		$subjectID = $db->loadResult();

		return $subjectID;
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
			$cleanname = explode(" ", trim($name));
			$lastname = trim(array_pop($cleanname));
			$firstname = trim(str_replace($lastname, '', $name));
		}

		$subjectID = self::getSubjectByName($gender, $lastname, $firstname, $street, $zip, $location);

		// Insert the object into the user profile table.
		if (empty($subjectID) && !empty($subject[1]))
		{
			// Create and populate an object.
			$db = \Secretary\Database::getDbo();
			$profile = new stdClass;

			// Google Maps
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

		$searchValue = $db->quote('%' . htmlentities(strtolower($search), ENT_QUOTES) . '%');

		// The OR group is parenthesised as a whole, or the business condition
		// bound only to the last name match.
		$query = $db->getQuery(true);
		$query->select($db->qn(array('s.id', 's.gender', 's.firstname', 's.lastname', 's.street', 's.zip', 's.location', 's.phone', 's.email', 's.created_by')))
			->from($db->qn('#__secretary_subjects', 's'))
			->where('s.business = ' . (int) $business['id'])
			->where("(lower(s.lastname) LIKE " . $searchValue . " OR lower(s.firstname) LIKE " . $searchValue . "
					OR concat(s.firstname,' ',s.lastname) LIKE " . $searchValue . ')')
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

	public static function importUsers()
	{
		$db = \Secretary\Database::getDBO();
		$users = $db->getQuery(true);
		$users->select($db->qn(array("id", "name", "email", "registerDate")))
			->from($db->qn('#__users'));

		try
		{
			$db->setQuery($users);
			$allUsers = $db->loadObjectList();
		}
        catch (\RuntimeException $e)
		{
			\Joomla\CMS\Factory::getApplication()->enqueueMessage($e->getMessage(), 'warning');
			
            return false;
		}

		$result = array();
		
        foreach ($allUsers as $u)
		{
			$subject = array();
			$subject[0] = 0;
			$subject[1] = $u->name;
			$subject[2] = "";
			$subject[3] = "";
			$subject[4] = "";
			$subject[5] = "";
			$subject[6] = $u->email;

			$cleanname = explode(" ", trim($u->name));
			$lastname = trim(array_pop($cleanname));
			$firstname = trim(str_replace($lastname, '', $u->name));

			$subjectID = self::getSubjectByName(3, $lastname, $firstname, false, false, false, $u->id);
			
            if (empty($subjectID) && !empty($subject[1]))
			{
				self::addNewSubject($subject, $u->registerDate, $u->id);
				$result[] = $u->name;
            }
		}

		if (empty($result))
		{
			$msg = \Joomla\CMS\Language\Text::_("COM_SECRETARY_SUBJECTS_IMPORT_ADDED_NAMES") . '<br>' . \Joomla\CMS\Language\Text::_("COM_SECRETARY_SUBJECTS_IMPORT_NOONE");
		}
        else
		{
			$msg = \Joomla\CMS\Language\Text::sprintf("COM_SECRETARY_SUBJECTS_IMPORT_ADDED_NAMES", count($result ?? [])) . '<br>' . implode(", ", $result);
		}
		
        return $msg;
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
		$searchValue = $db->quote('%' . htmlentities($term, ENT_QUOTES) . '%');

		// The values are parts of contacts' addresses: only contacts of this
		// business that the user may see, as in the contact search.
		$query = $db->getQuery(true)
			->select($db->qn(array('id', 'created_by', 'zip', 'location')))
			->from($db->qn('#__secretary_subjects'))
			->where($db->qn('business') . ' = ' . (int) $business['id'])
			->where($db->qn($field) . ' LIKE ' . $searchValue)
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