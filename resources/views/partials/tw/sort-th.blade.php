{{--
  Sortable column header for a server-sorted table. Needs $sort and $dir (current sort) and
  sortKey, sortLabel, sortFirst (the first-click direction: 'desc' for dates and counts,
  'asc' for names). Optional sortClass for the <th>, and sortExtra ([name => value]) for query
  values the link must always carry (e.g. ['tab' => 'installed'] inside a tabbed panel). The link keeps the current filters,
  and data-live-link lets public/js/live-filter.js load it without a full page load. The
  controller remembers each user's last sort per table (App\Support\TableSort).
--}}
@php
  $sortActive = $sort === $sortKey;
  $sortNext = $sortActive ? ($dir === 'asc' ? 'desc' : 'asc') : $sortFirst;
  $sortQuery = array_filter(request()->except(['page', 'sort', 'dir']), function ($v) { return $v !== null && $v !== ''; });
  $sortHref = url()->current() . '?' . http_build_query(array_merge($sortQuery, $sortExtra ?? [], ['sort' => $sortKey, 'dir' => $sortNext]));
@endphp
<th class="{{ isset($sortClass) ? $sortClass : '' }}" @if ($sortActive) aria-sort="{{ $dir === 'asc' ? 'ascending' : 'descending' }}" @endif>
  <a href="{{ $sortHref }}" data-live-link
     class="inline-flex items-center gap-1 whitespace-nowrap hover:text-base-content {{ $sortActive ? 'text-base-content' : '' }}"
     title="Sort by {{ strtolower($sortLabel) }}">
    {{ $sortLabel }}
    @if ($sortActive)
      @include('partials.icon', ['name' => $dir === 'asc' ? 'arrow-up' : 'arrow-down', 'iconSize' => 12])
    @else
      <span class="opacity-0">@include('partials.icon', ['name' => 'arrow-down', 'iconSize' => 12])</span>
    @endif
  </a>
</th>
