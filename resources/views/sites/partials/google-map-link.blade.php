{{-- Directions link. Without JavaScript it opens Google Maps; with public/js/map-chooser.js
     loaded, tapping it shows a chooser (Apple Maps, Google Maps, Waze).
     Use as @component with latitude/longitude slots, or @include with $latitude, $longitude
     and an optional $linkClass. --}}
<a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ trim($latitude) }},{{ trim($longitude) }}"
   target="_blank" rel="noopener"
   class="js-map-chooser {{ isset($linkClass) ? $linkClass : '' }}"
   data-lat="{{ trim($latitude) }}" data-lon="{{ trim($longitude) }}">
    Directions
</a>
