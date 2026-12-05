@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Manufacturers')

@section('content')
@php
  // [sort key, label, first-click direction, th class]
  $columns = [
      ['name', 'Name', 'asc', ''],
      ['phone', 'Phone', 'asc', 'hidden md:table-cell'],
      ['web', 'Website', 'asc', 'hidden lg:table-cell'],
      ['distributor', 'Distributor Website', 'asc', 'hidden lg:table-cell'],
      ['components', 'Components', 'desc', 'text-right'],
  ];
  // Show a web address without https://, www. or a trailing slash.
  $shortUrl = function ($url) {
      return rtrim(preg_replace('#^(https?://)?(www\.)?#i', '', trim($url)), '/');
  };
  $href = function ($url) {
      $url = trim($url);
      return preg_match('#^https?://#i', $url) ? $url : 'https://' . $url;
  };
@endphp
<main class="page">
  @include('partials.tw.flash')

  <div id="manufacturers-header" data-live-region>
  @component('ui.page-header', [
    'title' => 'Manufacturers',
    'subtitle' => ($manufacturers->count() === $total ? number_format($total) : number_format($manufacturers->count()) . ' of ' . number_format($total))
        . ' ' . \Illuminate\Support\Str::plural('manufacturer', $total),
    'icon' => 'manufacturer',
  ])
    @can('Edit Manufacturer')
    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addManufacturerModal">
      @include('partials.icon', ['name' => 'plus']) New Manufacturer
    </button>
    @endcan
  @endcomponent
  </div>

  {{-- Search reloads the table in place (public/js/live-filter.js) and stays in the URL. --}}
  <form id="manufacturers-filters" action="/manufacturers" method="GET" data-live-filter class="flex flex-wrap items-center gap-2">
    <label class="input w-full sm:max-w-sm">
      @include('partials.icon', ['name' => 'search', 'iconClass' => 'opacity-50'])
      <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name or website" aria-label="Search Manufacturers" autocomplete="off">
    </label>
    <input type="hidden" name="sort" value="{{ $sort }}">
    <input type="hidden" name="dir" value="{{ $dir }}">
    <noscript><button type="submit" class="btn btn-sm btn-primary">Search</button></noscript>
  </form>

  <div id="manufacturers-results" data-live-region class="flex flex-col gap-6">
  @component('ui.card', ['flush' => true])
    @if ($manufacturers->count())
      <div class="table-wrap">
        <table class="table table-sm">
          <thead>
            <tr>
              @foreach ($columns as $col)
                @include('partials.tw.sort-th', ['sortKey' => $col[0], 'sortLabel' => $col[1], 'sortFirst' => $col[2], 'sortClass' => $col[3]])
              @endforeach
            </tr>
          </thead>
          <tbody>
            @foreach ($manufacturers as $manufacturer)
              <tr class="hover:bg-base-200/60">
                <td class="min-w-48"><a href="{{ $manufacturer->path() }}" class="ssi-link font-semibold">{{ $manufacturer->name }}</a></td>
                <td class="hidden whitespace-nowrap md:table-cell">
                  @if ($manufacturer->phone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', preg_replace('/\s*x.*$/i', '', $manufacturer->phone)) }}" class="ssi-link">{{ $manufacturer->phone }}</a>
                  @endif
                </td>
                <td class="hidden max-w-64 truncate lg:table-cell">
                  @if (trim((string) $manufacturer->web) !== '')
                    <a href="{{ $href($manufacturer->web) }}" target="_blank" rel="noopener" class="ssi-link" title="{{ $manufacturer->web }}">{{ $shortUrl($manufacturer->web) }}</a>
                  @endif
                </td>
                <td class="hidden max-w-64 truncate lg:table-cell">
                  @if (trim((string) $manufacturer->distributor_login) !== '')
                    <a href="{{ $href($manufacturer->distributor_login) }}" target="_blank" rel="noopener" class="ssi-link" title="{{ $manufacturer->distributor_login }}">{{ $shortUrl($manufacturer->distributor_login) }}</a>
                  @endif
                </td>
                <td class="num pr-7 text-right">
                  @if ($manufacturer->components_count)
                    {{ $manufacturer->components_count }}
                  @else
                    <span class="text-base-content/40">0</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p class="p-4 text-sm text-base-content/60">No manufacturers match that search.</p>
    @endif
  @endcomponent
  </div>
</main>

@can('Edit Manufacturer')
@include('partials.tw.modals.add_manufacturer')
@endcan
@endsection

@push('scripts')
  <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
@endpush
