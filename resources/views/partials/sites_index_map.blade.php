<div id="map_wrapper" class="map-frame h-72 md:h-[26rem]">
    <div id="map_canvas" class="mapping h-full w-full"></div>
</div>

{{-- Google's info window wraps content in .gm-style-iw-d, which shows scroll bars even when
     the content fits. The pop-up has a fixed size, so turn scrolling off there. --}}
<style>
  .gm-style-iw-d:has(.ssi-map-popup) { overflow: hidden !important; max-height: none !important; }
  .gm-style-iw-c:has(.ssi-map-popup) { max-height: none !important; }
</style>

<script src="/js/vendor/markerclusterer-2.5.3.min.js"></script>
<script src="/js/map-markers.js?v=1"></script>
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
      var markers = {!! json_encode($sites->map(function ($site) use ($sitePhotos) {
          $photo = $sitePhotos->get($site->id);
          return [
              'lat' => (float) $site->lat,
              'lon' => (float) $site->lon,
              'customer' => $site->customer->name,
              'customerUrl' => $site->customer->path(),
              'site' => $site->name,
              'siteUrl' => $site->path(),
              'photo' => $photo ? ['thumb' => $photo->thumbnailUrl(), 'full' => $photo->url(), 'url' => $photo->pagePath()] : null,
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
      // Two columns: the site's photo (when it has one) on the left, Customer › Site on the right.
      function popup(s) {
          var box = el('div', 'ssi-map-popup flex items-center gap-3 font-sans text-sm text-neutral-800 ' + (s.photo ? 'w-72' : 'max-w-64'));
          if (s.photo) {
              var pic = link(s.photo.url, '', 'block h-20 w-28 flex-none overflow-hidden rounded-md bg-neutral-100');
              var img = el('img', 'h-full w-full object-cover');
              img.src = s.photo.thumb;
              img.alt = s.site;
              img.onerror = function () { img.onerror = null; img.src = s.photo.full; };
              pic.appendChild(img);
              box.appendChild(pic);
          }
          var text = el('div', 'min-w-0 flex-1 leading-snug');
          text.appendChild(link(s.customerUrl, s.customer, 'text-neutral-500 hover:underline'));
          text.appendChild(el('span', 'px-1 text-neutral-400', '\u203a'));
          text.appendChild(link(s.siteUrl, s.site, 'font-semibold text-blue-700 hover:underline'));
          box.appendChild(text);
          return box;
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
                  infoWindow.setContent(popup(markers[i]));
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
