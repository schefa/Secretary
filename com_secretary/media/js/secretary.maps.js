/**
 * The OpenStreetMap map above the contacts and the locations list, drawn by
 * Leaflet (media/assets/leaflet). Each .secretary-map element carries its
 * markers in data-points: a list of {name, lat, lng}, the name as HTML the
 * server has escaped.
 */
(function () {
    "use strict";

    // A single marker would otherwise be shown at the closest zoom level
    var MAX_ZOOM_TO_FIT = 16;

    function render(element) {
        var points = JSON.parse(element.getAttribute("data-points") || "[]");

        // The map sits above a long list: scrolling the page across it must
        // not zoom it. The buttons and a double click still do.
        var map = L.map(element, { scrollWheelZoom: false });

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution:
                '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
        }).addTo(map);

        var markers = points.map(function (point) {
            return L.marker([point.lat, point.lng]).bindPopup(point.name);
        });

        if (markers.length === 0) {
            map.setView([0, 0], 1);
            return;
        }

        var group = L.featureGroup(markers).addTo(map);
        map.fitBounds(group.getBounds(), { padding: [30, 30], maxZoom: MAX_ZOOM_TO_FIT });
    }

    function init() {
        document.querySelectorAll(".secretary-map[data-points]").forEach(render);
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
