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

      // Multiple Markers
      var markers = [
          @foreach($sites as $site)
            ['{{ $site->customer->name }} | {{ $site->name }}', {{ $site->lat }}, {{ $site->lon }}],
          @endforeach
      ];

      // Info Window Content
      var infoWindowContent = [
          @foreach($sites as $site)
            ['<div class="info_content">' +
            '<h5><a href="{{ $site->customer->path() }}" target="blank">{{ $site->customer->name }}</a> {{ config('constants.SEPARATOR') }} <a href="{{ $site->path() }}" target="blank">{{ $site->name }}</a></h5>' +
            '<p><small><strong>' +
            @foreach($site->systems as $system)
                '<a href="{{ $system->path() }}" target="blank">{{ $system->name }}</a><br>' +
                @if($system->next_test_date)'&nbsp;&nbsp;&nbsp;&nbsp;Next Test Due By: {{ $system->formatted_next_test_date }}<br>' + @endif
                @foreach($system->tests as $test)
                  '&nbsp;&nbsp;&nbsp;&nbsp;<a href="{{ $test->path() }}" target="blank">{{ $test->formatted_test_date }} {{ config('constants.SEPARATOR') }} {{ $test->testType->name }}</a><br>' +
                @endforeach
                '<br>' +
            @endforeach
            '</small></p>' +
            '</div>'],
          @endforeach
      ];

      // Display multiple markers on a map
      var infoWindow = new google.maps.InfoWindow(), marker, i;
      var mapMarkers = [];

      // Loop through our array of markers & place each one on the map
      for( i = 0; i < markers.length; i++ ) {
          var position = new google.maps.LatLng(markers[i][1], markers[i][2]);
          bounds.extend(position);
          marker = ssiMaps.marker(position, markers[i][0]);
          mapMarkers.push(marker);

          // Allow each marker to have an info window
          google.maps.event.addListener(marker, 'click', (function(marker, i) {
              return function() {
                  infoWindow.setContent(infoWindowContent[i][0]);
                  infoWindow.open(map, marker);
              }
          })(marker, i));

          // Automatically center the map fitting all markers on the screen
          map.fitBounds(bounds);
      }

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
