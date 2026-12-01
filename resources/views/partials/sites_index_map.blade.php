<div id="map_wrapper" class="map-frame h-72 md:h-[26rem]">
    <div id="map_canvas" class="mapping h-full w-full"></div>
</div>

{{-- The site pop-up is one line, Customer › Site, in Google's header row beside the close X.
     The body below it is left empty, so hide it and trim Google's padding. --}}
<style>
  .gm-style-iw-c:has(.ssi-map-popup) { padding: 0 0 0 12px !important; max-height: none !important; }
  .gm-style-iw-c:has(.ssi-map-popup) .gm-style-iw-ch { padding-top: 0 !important; align-self: center; }
  .gm-style-iw-c:has(.ssi-map-popup) .gm-style-iw-d { display: none !important; }
  .gm-style-iw-c:has(.ssi-map-popup) .gm-style-iw-chr { align-items: center; }
</style>

<script src="/js/vendor/markerclusterer-2.5.3.min.js"></script>
<script src="{{ versioned_asset('js/map-markers.js') }}"></script>
<script>

  jQuery(function($) {
      // Asynchronously Load the map API
      var script = document.createElement('script');
      script.src = "//maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&callback=initialize";
      document.body.appendChild(script);
  });

  function initialize() {
      var map;
      var bounds = new google.maps.LatLngBounds();
      var mapOptions = {
          mapTypeId: 'roadmap',
      };

      // Display a map on the page
      map = new google.maps.Map(document.getElementById("map_canvas"), mapOptions);
      map.setTilt(45);

      // One entry per site, in the same order as the table rows (data-index).
      var markers = {!! json_encode($sites->map(function ($site) {
          return [
              'lat' => (float) $site->lat,
              'lon' => (float) $site->lon,
              'customer' => $site->customer->name,
              'customerUrl' => $site->customer->path(),
              'site' => $site->name,
              'siteUrl' => $site->path(),
          ];
      })->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};

      // Pop-up content, built as elements so names never need HTML escaping.
      function el(tag, className, text) {
          var node = document.createElement(tag);
          if (className) { node.className = className; }
          if (text) { node.textContent = text; }
          return node;
      }
      function link(href, text, className) {
          var a = el('a', className, text);
          a.href = href;
          return a;
      }
      // One line: Customer › Site. It goes in the info window's header, beside the close X.
      function popup(s) {
          var line = el('div', 'ssi-map-popup py-2 pr-1 font-sans text-sm leading-snug text-neutral-800');
          line.appendChild(link(s.customerUrl, s.customer, 'text-neutral-500 hover:underline'));
          line.appendChild(el('span', 'px-1 text-neutral-400', '\u203a'));
          line.appendChild(link(s.siteUrl, s.site, 'font-semibold text-blue-700 hover:underline'));
          return line;
      }

      // Display multiple markers on a map
      var infoWindow = new google.maps.InfoWindow({ maxWidth: 320 }), marker, i;
      var mapMarkers = [];

      // Loop through our array of markers & place each one on the map
      for( i = 0; i < markers.length; i++ ) {
          var position = new google.maps.LatLng(markers[i].lat, markers[i].lon);
          bounds.extend(position);
          marker = ssiMaps.marker(position, markers[i].customer + ' | ' + markers[i].site);
          mapMarkers.push(marker);

          // Allow each marker to have an info window
          google.maps.event.addListener(marker, 'click', (function(marker, i) {
              return function() {
                  if (infoWindow.setHeaderContent) {
                      infoWindow.setHeaderContent(popup(markers[i]));
                      infoWindow.setContent(el('span'));
                  } else {
                      infoWindow.setContent(popup(markers[i])); // older Maps API: no header slot
                  }
                  infoWindow.open(map, marker);
              }
          })(marker, i));
      }
      map.fitBounds(bounds);

      // Small dots; overlapping sites are grouped into a numbered circle
      var clusterer = ssiMaps.cluster(map, mapMarkers);

      // Follow the filter above the table: show only the sites whose rows are visible and
      // fit the map to them. Rows and markers are in the same order (data-index).
      var allBounds = bounds;
      var fitTimer = null;
      function followFilter() {
          var rows = document.querySelectorAll('#site-rows > tr[data-index]');
          var shown = [];
          var shownBounds = new google.maps.LatLngBounds();
          for (var r = 0; r < rows.length; r++) {
              var m = mapMarkers[rows[r].getAttribute('data-index')];
              if (m && !rows[r].hidden) {
                  shown.push(m);
                  shownBounds.extend(m.getPosition());
              }
          }
          infoWindow.close();
          if (clusterer) {
              clusterer.clearMarkers(true);
              clusterer.addMarkers(shown);
          } else {
              mapMarkers.forEach(function (m) { m.setMap(shown.indexOf(m) === -1 ? null : map); });
          }
          // Fit after typing pauses, so the map doesn't jump on every key.
          clearTimeout(fitTimer);
          fitTimer = setTimeout(function () {
              if (shown.length === 1) {
                  map.setCenter(shown[0].getPosition());
                  map.setZoom(14);
              } else if (shown.length > 1) {
                  map.fitBounds(shown.length === mapMarkers.length ? allBounds : shownBounds);
              }
          }, 250);
      }
      document.addEventListener('sites:filtered', followFilter);
      // The map can load after someone has already typed in the filter.
      if (document.querySelector('#site-rows > tr[hidden]')) { followFilter(); }
  }

</script>
