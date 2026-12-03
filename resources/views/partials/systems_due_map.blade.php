<div id="map_wrapper" class="map-frame h-72 md:h-80">
    <div id="map_canvas" class="mapping h-full w-full"></div>
</div>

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
          gestureHandling: 'greedy'
      };

      // Display a map on the page
      map = new google.maps.Map(document.getElementById("map_canvas"), mapOptions);
      map.setTilt(45);

      // Multiple Markers
      var markers = [
          @foreach($systemsDueForTest as $system)
            ['{{ $system->site->customer->name }} | {{ $system->site->name }}', {{ $system->site->lat }}, {{ $system->site->lon }}],
          @endforeach
      ];

      // Info Window Content
      var infoWindowContent = [
          @foreach($systemsDueForTest as $system)
            ['<div class="info_content">' +
            '<h5><a href="{{ $system->site->customer->path() }}" target="blank">{{ $system->site->customer->name }}</a> | <a href="{{ $system->site->path() }}" target="blank">{{ $system->site->name }}</a></h5>' +
            '<p><small><strong>' +
            @foreach($system->site->systems as $system)
                '&nbsp;<a href="{{ $system->path() }}" target="blank">{{ $system->name }}</a><br>' +
                @if($system->next_test_date)'&nbsp;&nbsp;&nbsp;&nbsp;Due: {{ $system->next_test_date->format('F Y') }}<br>' + @endif
                @foreach($system->tests as $test)
                  '&nbsp;&nbsp;&nbsp;&nbsp;<a href="{{ $test->path() }}" target="blank">{{ $test->test_date->format('F d, Y') }} | {{ $test->testType->name }}</a><br>' +
                @endforeach
            @endforeach
            '</small></p><br>' +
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
      ssiMaps.cluster(map, mapMarkers);

      // Override our map zoom level once our fitBounds function runs (Make sure it only runs once)
      var boundsListener = google.maps.event.addListener((map), 'bounds_changed', function(event) {
          google.maps.event.removeListener(boundsListener);
      });

  }

</script>
