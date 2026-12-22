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
	 * Map services of the setting "mapProvider"
	 */
	public const MAP_OPENSTREETMAP = 'osm';
	public const MAP_GOOGLE = 'google';

	/**
	 * The map service of the settings, for the maps and the coordinates of
	 * addresses: OpenStreetMap unless Google Maps is chosen.
	 *
	 * @return string self::MAP_OPENSTREETMAP or self::MAP_GOOGLE
	 */
	public static function mapProvider()
	{
		$provider = \Secretary\Application::parameters()->get('mapProvider', self::MAP_OPENSTREETMAP);

		return ($provider === self::MAP_GOOGLE) ? self::MAP_GOOGLE : self::MAP_OPENSTREETMAP;
	}

	/**
	 * Method to get the GPS coordinates, from the map service of the settings
	 *
	 * @param string $street
	 * @param string $zip
	 * @param string $location
	 * @return array latitude and longitude, empty when the address was not found
	 */
	public static function getCoords($street = NULL, $zip = NULL, $location = NULL)
	{
		$address = html_entity_decode(trim($street . ' ' . $zip . ' ' . $location), ENT_QUOTES, 'UTF-8');

		// Saving a contact or a location waits for the answer, so a server that
		// cannot reach the service gives up after a few seconds.
		try
		{
			$place = (self::mapProvider() === self::MAP_GOOGLE) ? self::geocodeGoogle($address) : self::geocodeOpenStreetMap($address);
		}
		catch (\Exception $e)
		{
			return array();
		}

		if (!isset($place['lat'], $place['lng']) || !is_numeric($place['lat']) || !is_numeric($place['lng']))
		{
			return array();
		}

		return array('lat' => (float) $place['lat'], 'lng' => (float) $place['lng']);
	}

	/**
	 * Coordinates of an address from Google, which answers only requests with
	 * a key, the one of the settings.
	 *
	 * @param string $address
	 * @return array|null lat and lng
	 */
	protected static function geocodeGoogle($address)
	{
		$key = \Secretary\Application::parameters()->get('gMapsAPI', '');

		if (strlen($key) === 0)
		{
			return null;
		}

		$url = 'https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query(array('address' => $address, 'key' => $key));
		$response = (new \Joomla\Http\HttpFactory)->getHttp()->get($url, array(), 3);

		return json_decode((string) $response->getBody(), true)['results'][0]['geometry']['location'] ?? null;
	}

	/**
	 * Coordinates of an address from OpenStreetMap's geocoder Nominatim. Its
	 * usage policy asks for a User-Agent of the application and at most one
	 * request a second, so a request that saves several addresses waits
	 * between them.
	 *
	 * @param string $address
	 * @return array|null lat and lng
	 */
	protected static function geocodeOpenStreetMap($address)
	{
		static $lastRequest = 0.0;

		$wait = $lastRequest + 1.0 - microtime(true);

		if ($wait > 0)
		{
			usleep((int) ceil($wait * 1000000));
		}

		$url = 'https://nominatim.openstreetmap.org/search?' . http_build_query(array('q' => $address, 'format' => 'jsonv2', 'limit' => 1));
		$userAgent = 'Secretary/' . \Secretary\Application::getVersion() . ' (Joomla component; https://github.com/schefa/Secretary)';
		$http = (new \Joomla\Http\HttpFactory)->getHttp(array('userAgent' => $userAgent));

		try
		{
			$response = $http->get($url, array('Referer' => \Joomla\CMS\Uri\Uri::root()), 3);
		}
		finally
		{
			$lastRequest = microtime(true);
		}

		$place = json_decode((string) $response->getBody(), true)[0] ?? null;

		return isset($place['lat'], $place['lon']) ? array('lat' => $place['lat'], 'lng' => $place['lon']) : null;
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