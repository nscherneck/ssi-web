<div class="map-frame h-64 md:h-80"><div id="map" class="h-full w-full"></div></div>
<script>

function initMap() {

  var map = new google.maps.Map(document.getElementById('map'), {
  zoom: 12,
  gestureHandling: 'greedy',
  center: myLatLng
  });

  var contentString = '<div id="content">'+
    '<div id="siteNotice">'+
    '</div>'+
    '<div id="bodyContent">'+
    '<p><strong>{{ $site->customer->name }} / {{ $site->name }}</strong><br>'+
    '{{ $site->address1 }}<br>' +
    '{{ $site->city }}, {{ $site->state->abbreviated }} {{ $site->zip }}</p>' +
    '</div>'+
    '</div>';

  var infowindow = new google.maps.InfoWindow({
  content: contentString
  });

  var marker = new google.maps.Marker({
  position: myLatLng,
  map: map,
  title: 'Charter Communications / Grants Pass'
  });

  marker.addListener('click', function() {
  infowindow.open(map, marker);
  });
}

</script>

<script async defer
src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key')}}&callback=initMap">
</script>
