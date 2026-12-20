<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;

defined('_JEXEC') or die;

class Locations
{

	/**
	 * Global location types
	 * 
	 * @var array
	 */
	public static $options = array(
		//  'businesses' => 'COM_SECRETARY_LOCATIONS_BUSINESSES',
		'documents' => 'COM_SECRETARY_LOCATIONS_DOCUMENTS',
		'products' => 'COM_SECRETARY_LOCATIONS_PRODUCTS',
		'times' => 'COM_SECRETARY_LOCATIONS_TIMES'
	);

	/**
	 * Method to get the GPS coordinates
	 * 
	 * @param string $street
	 * @param string $zip
	 * @param string $location
	 * @return array latitude and longitude
	 */
	public static function getCoords($street = NULL, $zip = NULL, $location = NULL)
	{
		// Google answers only requests with a key, the one of the settings.
		// Saving a contact or a location waits for the answer, so a server that
		// cannot reach Google gives up after a few seconds.
		$key = \Secretary\Application::parameters()->get('gMapsAPI', '');

		if (strlen($key) === 0)
		{
			return array();
		}

		$address = html_entity_decode(trim($street . ' ' . $zip . ' ' . $location), ENT_QUOTES, 'UTF-8');
		$url = 'https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query(array('address' => $address, 'key' => $key));

		try
		{
			$response = (new \Joomla\Http\HttpFactory)->getHttp()->get($url, array(), 3);
			$place = json_decode((string) $response->getBody(), true)['results'][0]['geometry']['location'] ?? null;
		}
		catch (\Exception $e)
		{
			return array();
		}

		if (!isset($place['lat'], $place['lng']))
		{
			return array();
		}

		return array('lat' => (float) $place['lat'], 'lng' => (float) $place['lng']);
	}

	/**
	 * Method to search after a location title
	 * 
	 * @param string $term 
	 * @param string $extension 
	 * @return string JSON encoded list of locations
	 */
	public static function search($term, $extension)
	{
		$json = array();

		if (!isset($term) || !isset($extension))
		{
			exit;
		}

		$db = \Secretary\Database::getDBO();
		$searchValue = $db->quote('%' . htmlentities($term, ENT_QUOTES) . '%');

		$query = $db->getQuery(true);
		$query->select($db->qn(array('id', 'title', 'zip', 'street', 'location', 'created_by')))
			->from($db->qn("#__secretary_locations"))
			->where($db->qn("extension") . "=" . $db->quote($extension))
			->where($db->qn('title') . ' LIKE ' . $searchValue);

		// Of all businesses, as locations are shared; filtered per item like
		// the locations list.
		foreach (\Secretary\Helpers\Access::loadVisible($query, 'location') as $result)
		{
			$json[] = array(
				'id'       => $result->id,
				'title'    => \Secretary\Utilities::cleaner($result->title, true),
				'street'   => \Secretary\Utilities::cleaner($result->street, true),
				'zip'      => \Secretary\Utilities::cleaner($result->zip, true),
				'location' => \Secretary\Utilities::cleaner($result->location, true),
			);
		}

		flush();

		return json_encode($json);
	}
}