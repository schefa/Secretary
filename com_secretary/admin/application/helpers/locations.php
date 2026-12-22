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
	 * Map services of the setting "mapProvider". With none, no address leaves
	 * the site and no list shows a map.
	 */
	public const MAP_NONE = 'none';
	public const MAP_OPENSTREETMAP = 'osm';
	public const MAP_GOOGLE = 'google';

	/**
	 * The parts of an address that place it on the map
	 */
	private const ADDRESS_PARTS = array('street', 'zip', 'location', 'country');

	/**
	 * The map service of the settings, for the maps and the coordinates of
	 * addresses: none unless one is chosen (see providerOf()).
	 *
	 * @return string self::MAP_NONE, self::MAP_OPENSTREETMAP or self::MAP_GOOGLE
	 */
	public static function mapProvider()
	{
		return self::providerOf(\Secretary\Application::parameters()->get('mapProvider'));
	}

	/**
	 * The map service a stored setting names: a site that chose none, or
	 * none it knows, uses none.
	 *
	 * @param mixed $value the setting "mapProvider" as stored
	 * @return string self::MAP_NONE, self::MAP_OPENSTREETMAP or self::MAP_GOOGLE
	 */
	public static function providerOf($value)
	{
		return in_array($value, array(self::MAP_OPENSTREETMAP, self::MAP_GOOGLE), true) ? $value : self::MAP_NONE;
	}

	/**
	 * The position a contact or a location is saved with: looked up with the
	 * map service of the settings. Without one, the stored position stays as
	 * long as the address does, a changed address has none.
	 *
	 * @param array       $data   the record as it is saved (street, zip, location, country)
	 * @param object|null $stored the record as stored, with lat and lng; null for a new one
	 * @return array lat and lng, 0 for none
	 */
	public static function positionOnSave(array $data, $stored = null)
	{
		if (self::mapProvider() === self::MAP_NONE)
		{
			return self::keptPosition($data, $stored);
		}

		$coords = (!empty($data['location'])) ? self::getCoords($data['street'] ?? null, $data['zip'] ?? null, $data['location'], $data['country'] ?? null) : array();

		return array('lat' => $coords['lat'] ?? 0.0, 'lng' => $coords['lng'] ?? 0.0);
	}

	/**
	 * The stored position of a record saved without a map service: kept if
	 * its address is the same, else none. A part the save does not include
	 * stays as stored.
	 *
	 * @param array       $data   the record as it is saved
	 * @param object|null $stored the record as stored, with lat and lng
	 * @return array lat and lng, 0 for none
	 */
	public static function keptPosition(array $data, $stored)
	{
		$none = array('lat' => 0.0, 'lng' => 0.0);

		if (empty($stored))
		{
			return $none;
		}

		$stored = (object) $stored;

		foreach (self::ADDRESS_PARTS as $part)
		{
			if (array_key_exists($part, $data) && trim((string) $data[$part]) !== trim((string) ($stored->$part ?? '')))
			{
				return $none;
			}
		}

		return array('lat' => (float) ($stored->lat ?? 0), 'lng' => (float) ($stored->lng ?? 0));
	}

	/**
	 * Method to get the GPS coordinates, from the map service of the settings
	 *
	 * @param string $street
	 * @param string $zip
	 * @param string $location
	 * @param string $country
	 * @return array latitude and longitude, empty when the address was not
	 *               found and without a map service
	 */
	public static function getCoords($street = NULL, $zip = NULL, $location = NULL, $country = NULL)
	{
		$provider = self::mapProvider();

		if ($provider === self::MAP_NONE)
		{
			return array();
		}

		// Stored HTML-encoded, sent as typed
		$address = array_map(
			function ($part) {
				return trim(html_entity_decode((string) $part, ENT_QUOTES, 'UTF-8'));
			},
			array('street' => $street, 'zip' => $zip, 'location' => $location, 'country' => $country)
		);

		// Saving a contact or a location waits for the answer, so a server that
		// cannot reach the service gives up after a few seconds.
		try
		{
			$place = ($provider === self::MAP_GOOGLE) ? self::geocodeGoogle($address) : self::geocodeOpenStreetMap($address);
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
	 * @param array $address street, zip, location and country
	 * @return array|null lat and lng
	 */
	protected static function geocodeGoogle(array $address)
	{
		$key = \Secretary\Application::parameters()->get('gMapsAPI', '');

		if (strlen($key) === 0)
		{
			return null;
		}

		$lines = array_filter(array($address['street'], trim($address['zip'] . ' ' . $address['location']), $address['country']), 'strlen');
		$url = 'https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query(array('address' => implode(', ', $lines), 'key' => $key));
		$response = (new \Joomla\Http\HttpFactory)->getHttp()->get($url, array(), 3);

		return json_decode((string) $response->getBody(), true)['results'][0]['geometry']['location'] ?? null;
	}

	/**
	 * The searches for an address at OpenStreetMap's geocoder Nominatim, in
	 * this order. Structured, each part in its field: as one text, a street
	 * Nominatim does not know matched a like-named place elsewhere. Then
	 * without the street: an address whose street is not found is still put
	 * at its place.
	 *
	 * @param array $address street, zip, location and country, as typed
	 * @return array[] the parameters of each search
	 */
	public static function openStreetMapSearches(array $address)
	{
		$search = array_filter(
			array(
				'street'     => $address['street'] ?? '',
				'postalcode' => $address['zip'] ?? '',
				'city'       => $address['location'] ?? '',
				'country'    => $address['country'] ?? '',
			),
			'strlen'
		);

		if (empty($search))
		{
			return array();
		}

		$searches = array($search);
		unset($search['street']);

		if (count($searches[0]) > 1 && count($search) < count($searches[0]))
		{
			$searches[] = $search;
		}

		return $searches;
	}

	/**
	 * Coordinates of an address from Nominatim (see openStreetMapSearches()).
	 * Its usage policy asks for a User-Agent of the application and at most
	 * one request a second, so a request that looks up several addresses
	 * waits between them.
	 *
	 * @param array $address street, zip, location and country
	 * @return array|null lat and lng
	 */
	protected static function geocodeOpenStreetMap(array $address)
	{
		static $lastRequest = 0.0;

		$userAgent = 'Secretary/' . \Secretary\Application::getVersion() . ' (Joomla component; https://github.com/schefa/Secretary)';
		$http = (new \Joomla\Http\HttpFactory)->getHttp(array('userAgent' => $userAgent));

		foreach (self::openStreetMapSearches($address) as $search)
		{
			$wait = $lastRequest + 1.0 - microtime(true);

			if ($wait > 0)
			{
				usleep((int) ceil($wait * 1000000));
			}

			$url = 'https://nominatim.openstreetmap.org/search?' . http_build_query($search + array('format' => 'jsonv2', 'limit' => 1));

			try
			{
				$response = $http->get($url, array('Referer' => \Joomla\CMS\Uri\Uri::root()), 3);
			}
			finally
			{
				$lastRequest = microtime(true);
			}

			$place = json_decode((string) $response->getBody(), true)[0] ?? null;

			if (isset($place['lat'], $place['lon']))
			{
				return array('lat' => $place['lat'], 'lng' => $place['lon']);
			}
		}

		return null;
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