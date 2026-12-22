<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\HTML;

defined('_JEXEC') or die;

require_once SECRETARY_ADMIN_PATH . '/application/HTML.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Secretary\Application;
use Secretary\Helpers\Locations;

/**
 * The map above the contacts and the locations list, with a marker for each
 * record of the page that has coordinates, from the map service of the
 * settings: OpenStreetMap, or Google Maps with an API key. Without a map
 * service there is none.
 */
class Maps
{

    /**
     * @param   array   $items  Records with lat and lng
     * @param   string  $type   contacts or locations
     *
     * @return  string  HTML
     */
    public static function show($items, $type = 'contacts')
    {
        $provider = Locations::mapProvider();

        // No map service chosen: no map, nothing loaded from elsewhere
        if ($provider === Locations::MAP_NONE)
        {
            return '';
        }

        $points = self::points($items, $type);
        $google = $provider === Locations::MAP_GOOGLE;

        // Google without its key finds no position either: the hint, also for
        // a page without markers
        if ($google && strlen(Application::parameters()->get('gMapsAPI', '')) === 0)
        {
            return self::google($points);
        }

        // No record of the page has a position: no empty map of the world
        if (empty($points))
        {
            return '';
        }

        return $google ? self::google($points) : self::openStreetMap($points);
    }

    /**
     * The markers: the records with coordinates, each with its name and
     * address as HTML for the marker's window
     *
     * @param   array   $items
     * @param   string  $type
     *
     * @return  array   of name, lat and lng
     */
    protected static function points($items, $type)
    {
        $points = array();

        foreach ($items as $item)
        {
            if ($item->lat == 0 || $item->lng == 0)
            {
                continue;
            }

            $lines = array();

            if ($type == 'contacts')
            {
                $lines[] = $item->firstname . ' ' . $item->lastname;
            }

            if (!empty($item->street))
            {
                $lines[] = $item->street;
            }

            if (!empty($item->location))
            {
                $lines[] = $item->zip . ' ' . $item->location;
            }

            $points[] = array(
                'name' => implode('<br>', array_map(array('\\Secretary\\Utilities\\Text', 'html'), $lines)),
                'lat'  => (float) $item->lat,
                'lng'  => (float) $item->lng,
            );
        }

        return $points;
    }

    /**
     * OpenStreetMap through Leaflet, which the component brings along: no key,
     * only the map tiles come from openstreetmap.org. media/js/secretary.maps.js
     * draws it.
     *
     * @param   array  $points
     *
     * @return  string  HTML
     */
    protected static function openStreetMap($points)
    {
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();

        if (!$wa->assetExists('style', 'com_secretary.leaflet'))
        {
            $wa->registerAndUseStyle('com_secretary.leaflet', Application::asset('assets/leaflet/leaflet.css'));
            $wa->registerAndUseScript('com_secretary.leaflet', Application::asset('assets/leaflet/leaflet.js'), array(), array('defer' => true));
            $wa->registerAndUseScript('com_secretary.maps', Application::asset('js/secretary.maps.js'), array(), array('defer' => true), array('com_secretary.leaflet'));
        }

        $json = json_encode($points, JSON_INVALID_UTF8_SUBSTITUTE);

        return '<div class="secretary-map fullwidth" style="width:100%;height:400px;" data-points="' . htmlspecialchars($json, ENT_QUOTES, 'UTF-8') . '"></div>';
    }

    /**
     * Google Maps, which serves its map only with the API key of the settings
     *
     * @param   array  $points
     *
     * @return  string  HTML
     */
    protected static function google($points)
    {
        $key = Application::parameters()->get('gMapsAPI', '');

        // Without a key Google now rejects the request outright (ApiProjectMapError/
        // NoApiKeys in the console) rather than serving a degraded free map, so there's
        // nothing usable to render - show a configuration hint instead of a broken map.
        if (strlen($key) === 0)
        {
            return '<div class="alert alert-warning">' . Text::_('COM_SECRETARY_GMAPS_MISSING_KEY') . '</div>';
        }

        $html     = array();
        $html[]   = '<div id="map" class="fullwidth" style="width:100%;height:400px;"></div>';

        $html[] =  '<script type="text/javascript">';

        $html[] = '
(function($) {

    var points = ' . json_encode($points, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) . ';
    window.initMap = function() {

        var infowindow = new google.maps.InfoWindow();
        var getBoundsZoomLevel = function(bounds, mapDim) {
            var WORLD_DIM = { height: 256, width: 256 };
            var ZOOM_MAX = 18;

            function latRad(lat) {
                var sin = Math.sin(lat * Math.PI / 180);
                var radX2 = Math.log((1 + sin) / (1 - sin)) / 2;
                return Math.max(Math.min(radX2, Math.PI), -Math.PI) / 2;
            }

            function zoom(mapPx, worldPx, fraction) {
                return Math.floor(Math.log(mapPx / worldPx / fraction) / Math.LN2);
            }

            var ne = bounds.getNorthEast();
            var sw = bounds.getSouthWest();

            var latFraction = (latRad(ne.lat()) - latRad(sw.lat())) / Math.PI;

            var lngDiff = ne.lng() - sw.lng();
            var lngFraction = ((lngDiff < 0) ? (lngDiff + 360) : lngDiff) / 360;

            var latZoom = zoom(mapDim.height, WORLD_DIM.height, latFraction);
            var lngZoom = zoom(mapDim.width, WORLD_DIM.width, lngFraction);

            return Math.min(latZoom, lngZoom, ZOOM_MAX);
        };

        var createMarkerForPoint = function(point) {
            var marker = new google.maps.Marker({
                position: new google.maps.LatLng(point.lat, point.lng)
            });
			google.maps.event.addListener(marker, \'click\', (function(marker) {
			  return function() {
				infowindow.setContent(point.name);
				infowindow.open(map, marker);
			  }
			})(marker));
            return marker;
        };

        function createBoundsForMarkers(markers) {
            var bounds = new google.maps.LatLngBounds();
            $.each(markers, function() {
                bounds.extend(this.getPosition());
            });
            return bounds;
        }

        var mapDiv = document.getElementById(\'map\');

        var mapDim = {
            height: mapDiv.offsetHeight,
            width: mapDiv.offsetWidth
        }

        var markers = [];
        $.each(points, function() { markers.push(createMarkerForPoint(this)); });

        var bounds = (markers.length > 0) ? createBoundsForMarkers(markers) : null;
        var map = new google.maps.Map(mapDiv , {
            center: (bounds) ? bounds.getCenter() : new google.maps.LatLng(0, 0),
            zoom: (bounds) ? getBoundsZoomLevel(bounds, mapDim) : 0,
    		mapTypeId: google.maps.MapTypeId.ROADMAP
        });

        $.each(markers, function() { this.setMap(map); });
	}
})( jQuery );';

        $src = 'https://maps.google.com/maps/api/js?' . http_build_query(array('key' => $key, 'loading' => 'async', 'callback' => 'initMap'));

        $html[] = '</script><script async defer src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"></script>';

        return implode('', $html);
    }
}
