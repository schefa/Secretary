<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\HTML;

defined('_JEXEC') or die;

require_once SECRETARY_ADMIN_PATH . '/application/HTML.php';

use Secretary\Application;

class Google
{

    public static function maps($items, $type = 'contacts')
    {

        $params = Application::parameters();
        $key       = $params->get('gMapsAPI', "");

        // Without a key Google now rejects the request outright (ApiProjectMapError/
        // NoApiKeys in the console) rather than serving a degraded free map, so there's
        // nothing usable to render - show a configuration hint instead of a broken map.
        if (strlen($key) === 0)
		{
            return '<div class="alert alert-warning">' . \Joomla\CMS\Language\Text::_('COM_SECRETARY_GMAPS_MISSING_KEY') . '</div>';
        }

        $keyString = 'key=' . $key . '&amp;';

        $points   = array();
        $html     = array();
        $html[]   = '<div id="map" class="fullwidth" style="width:100%;height:400px;"></div>';

        foreach ($items as $i => $item)
		{
            if ($item->lat != 0 && $item->lng != 0)
			{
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

                // The marker's window takes the name as HTML
                $points[] = array(
                    'name' => implode('<br>', array_map(array('\\Secretary\\Utilities\\Text', 'html'), $lines)),
                    'lat'  => (float) $item->lat,
                    'lng'  => (float) $item->lng,
                );
            }
        }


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

        $html[] = '</script><script async defer src="https://maps.google.com/maps/api/js?' . $keyString . 'loading=async&amp;callback=initMap"></script>';

        return implode('', $html);
    }
}
