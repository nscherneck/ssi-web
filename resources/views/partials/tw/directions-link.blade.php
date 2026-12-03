{{-- Directions button for any place. Without JavaScript it opens Google Maps; with
     public/js/map-chooser.js it shows the Apple Maps / Google Maps / Waze chooser.
     Pass $lat and $lon when known, otherwise $address (one line, e.g. "1 Main St, Bend, OR 97701").
     Renders nothing when there is neither. Optional $linkClass (default 'btn btn-sm'). --}}
@php
  $dlLat = isset($lat) ? trim((string) $lat) : '';
  $dlLon = isset($lon) ? trim((string) $lon) : '';
  $dlHasCoords = $dlLat !== '' && $dlLon !== '' && (float) $dlLat != 0.0 && (float) $dlLon != 0.0;
  $dlAddress = isset($address) ? trim(preg_replace('/\s+/', ' ', (string) $address), " ,") : '';
  $dlDestination = $dlHasCoords ? $dlLat . ',' . $dlLon : $dlAddress;
@endphp
@if ($dlDestination !== '')
  <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ rawurlencode($dlDestination) }}"
     target="_blank" rel="noopener"
     class="js-map-chooser {{ $linkClass ?? 'btn btn-sm' }}"
     @if ($dlHasCoords) data-lat="{{ $dlLat }}" data-lon="{{ $dlLon }}" @else data-address="{{ $dlAddress }}" @endif>
    @include('partials.icon', ['name' => 'directions', 'iconSize' => 14]) Directions
  </a>
@endif
