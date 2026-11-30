<div id="map_wrapper" class="map-frame h-72 md:h-[26rem]">
    <div id="map_canvas" class="mapping h-full w-full"></div>
</div>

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
              'place' => trim($site->address1 . ', ' . $site->city . ($site->state ? ', ' . $site->state->abbreviated : ''), ', '),
              'photo' => $photo ? ['thumb' => $photo->thumbnailUrl(), 'full' => $photo->url(), 'url' => $photo->pagePath()] : null,
              'systems' => $site->systems->map(function ($system) {
                  return ['name' => $system->name, 'url' => $system->path(), 'type' => $system->systemType ? $system->systemType->type : ''];
              })->values(),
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
      function popup(s) {
          var box = el('div', 'flex w-64 max-w-full flex-col gap-2 font-sans text-sm text-neutral-800');
          if (s.photo) {
              var pic = link(s.photo.url, '', 'block overflow-hidden rounded-md bg-neutral-100');
              var img = el('img', 'h-36 w-full object-cover');
              img.src = s.photo.thumb;
              img.alt = s.site;
              img.onerror = function () { img.onerror = null; img.src = s.photo.full; };
              pic.appendChild(img);
              box.appendChild(pic);
          }
          var head = el('div');
          head.appendChild(link(s.customerUrl, s.customer, 'block text-xs text-neutral-500 hover:underline'));
          head.appendChild(link(s.siteUrl, s.site, 'block text-base font-semibold leading-snug text-blue-700 hover:underline'));
          if (s.place) { head.appendChild(el('div', 'text-xs text-neutral-500', s.place)); }
          box.appendChild(head);
          if (s.systems.length) {
              var list = el('ul', 'flex flex-col gap-1 border-t border-neutral-200 pt-2');
              s.systems.forEach(function (sys) {
                  var li = el('li', 'flex items-baseline justify-between gap-3');
                  li.appendChild(link(sys.url, sys.name, 'font-medium text-blue-700 hover:underline'));
                  if (sys.type) { li.appendChild(el('span', 'shrink-0 text-xs text-neutral-500', sys.type)); }
                  list.appendChild(li);
              });
              box.appendChild(list);
          }
          return box;
      }

      // Display multiple markers on a map
      var infoWindow = new google.maps.InfoWindow({ maxWidth: 300 }), marker, i;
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
