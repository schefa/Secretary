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
		$result = array();
		$searchLocation = $street . ' ' . $zip . ' ' . $location;
		$searchLocation = str_replace(' ', '+', $searchLocation);

		$url = "http://maps.google.com/maps/api/geocode/json?address=" . html_entity_decode($searchLocation) . "&sensor=false";
		$response = file_get_contents($url);
		$response = json_decode($response, true);

		$result['lat'] = $response['results'][0]['geometry']['location']['lat'];
		$result['lng'] = $response['results'][0]['geometry']['location']['lng'];
		
        return $result;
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