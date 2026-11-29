/*
 * Small map markers + clustering for the multi-site Google Maps (customer, sites, service).
 *
 * ssiMaps.marker(position, title)  -> a small dot marker (not yet on a map)
 * ssiMaps.cluster(map, markers)    -> puts the markers on the map, grouping ones that
 *                                     overlap into a numbered circle (zoom in to split).
 * Needs public/js/vendor/markerclusterer-*.min.js loaded first; without it the markers
 * are simply placed on the map without grouping.
 */
(function () {
    'use strict';

    var COLOR = '#dc2626';

    function marker(position, title) {
        return new google.maps.Marker({
            position: position,
            title: title,
            icon: {
                path: google.maps.SymbolPath.CIRCLE,
                scale: 6,
                fillColor: COLOR,
                fillOpacity: 1,
                strokeColor: '#ffffff',
                strokeWeight: 2
            }
        });
    }

    var renderer = {
        render: function (cluster) {
            var count = cluster.count;
            return new google.maps.Marker({
                position: cluster.position,
                title: count + ' sites, click to zoom in',
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: count < 10 ? 10 : (count < 100 ? 12 : 14),
                    fillColor: COLOR,
                    fillOpacity: 0.9,
                    strokeColor: '#ffffff',
                    strokeWeight: 2
                },
                label: { text: String(count), color: '#ffffff', fontSize: '11px', fontWeight: '600' },
                zIndex: google.maps.Marker.MAX_ZINDEX + count
            });
        }
    };

    function cluster(map, markers) {
        var mc = window.markerClusterer;
        if (!mc || !mc.MarkerClusterer) {
            markers.forEach(function (m) { m.setMap(map); });
            return null;
        }
        var options = { map: map, markers: markers, renderer: renderer };
        if (mc.SuperClusterAlgorithm) {
            options.algorithm = new mc.SuperClusterAlgorithm({ radius: 40, maxZoom: 15 });
        }
        return new mc.MarkerClusterer(options);
    }

    window.ssiMaps = { marker: marker, cluster: cluster };
})();
