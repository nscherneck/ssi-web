<div id="map_wrapper" class="map-frame h-64 md:h-80">
    <div id="map_canvas" class="mapping h-full w-full"></div>
</div>

{{-- The site pop-up is one line (the site name; we're already on its customer's page) in Google's
     header row beside the close X, styled like the Sites page map. The empty body is hidden. --}}
<style>
  .gm-style-iw-c:has(.ssi-map-popup) { padding: 0 0 0 12px !important; max-height: none !important; }
  .gm-style-iw-c:has(.ssi-map-popup) .gm-style-iw-ch { padding-top: 0 !important; align-self: center; }
  .gm-style-iw-c:has(.ssi-map-popup) .gm-style-iw-d { display: none !important; }
  .gm-style-iw-c:has(.ssi-map-popup) .gm-style-iw-chr { align-items: center; }
</style>

<script src="/js/vendor/markerclusterer-2.5.3.min.js"></script>
<script src="{{ versioned_asset('js/map-markers.js') }}"></script>
<script>

  // Load the Maps API once the page is ready; it calls initialize().
  document.addEventListener('DOMContentLoaded', function () {
      var script = document.createElement('script');
      script.src = "//maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&callback=initialize";
      document.body.appendChild(script);
  });

  function initialize() {
      var map;
      var bounds = new google.maps.LatLngBounds();
      var mapOptions = {
          mapTypeId: 'roadmap',
          gestureHandling: 'greedy'
      };

      // Display a map on the page
      map = new google.maps.Map(document.getElementById("map_canvas"), mapOptions);
      map.setTilt(45);

      // One entry per site.
      var markers = {!! json_encode($customer->sites->map(function ($site) {
          return ['lat' => (float) $site->lat, 'lon' => (float) $site->lon, 'site' => $site->name, 'siteUrl' => $site->path()];
      })->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};

      // Pop-up: the site name as a link, built as elements so names never need HTML escaping.
      function popup(s) {
          var line = document.createElement('div');
          line.className = 'ssi-map-popup py-2 pr-1 font-sans text-sm leading-snug text-neutral-800';
          var a = document.createElement('a');
          a.className = 'font-semibold text-blue-700 hover:underline';
          a.href = s.siteUrl;
          a.textContent = s.site;
          line.appendChild(a);
          return line;
      }

      var infoWindow = new google.maps.InfoWindow({ maxWidth: 320 }), marker, i;
      var mapMarkers = [];

      for (i = 0; i < markers.length; i++) {
          var position = new google.maps.LatLng(markers[i].lat, markers[i].lon);
          bounds.extend(position);
          marker = ssiMaps.marker(position, markers[i].site);
          mapMarkers.push(marker);

          google.maps.event.addListener(marker, 'click', (function(marker, i) {
              return function() {
                  if (infoWindow.setHeaderContent) {
                      infoWindow.setHeaderContent(popup(markers[i]));
                      infoWindow.setContent(document.createElement('span'));
                  } else {
                      infoWindow.setContent(popup(markers[i])); // older Maps API: no header slot
                  }
                  infoWindow.open(map, marker);
              }
          })(marker, i));
      }
      // One site: center on it at street level instead of zooming all the way in.
      if (markers.length === 1) { map.setCenter(bounds.getCenter()); map.setZoom(14); }
      else if (markers.length) { map.fitBounds(bounds); }

      // Small dots; overlapping sites are grouped into a numbered circle
      ssiMaps.cluster(map, mapMarkers);

      // Override our map zoom level once our fitBounds function runs (Make sure it only runs once)
      var boundsListener = google.maps.event.addListener((map), 'bounds_changed', function(event) {
          google.maps.event.removeListener(boundsListener);
      });

  }

</script>
