@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Sites Lookup')

@section('content')
@php
  $selected = function ($key, $id) { return (string) request($key) === (string) $id ? 'selected' : ''; };
  // [sort key, label, first-click direction, th class]
  $columns = [
      ['customer', 'Customer', 'asc', ''],
      ['site', 'Site', 'asc', ''],
      ['address', 'Address', 'asc', 'hidden md:table-cell'],
      ['city', 'City', 'asc', ''],
      ['state', 'State', 'asc', ''],
      ['zip', 'Zip', 'asc', 'hidden sm:table-cell'],
      ['systems', 'Systems', 'desc', 'text-right'],
  ];
@endphp
<main class="page">
  @include('partials.tw.flash')

  <div id="sites-header" data-live-region>
  @component('ui.page-header', [
    'title' => 'Sites',
    'subtitle' => ($sites->count() === $total ? number_format($total) : number_format($sites->count()) . ' of ' . number_format($total))
        . ' ' . \Illuminate\Support\Str::plural('site', $total),
    'icon' => 'site',
  ])
  @endcomponent
  </div>

  @include('partials.sites_index_map')

  {{-- GET filters. public/js/live-filter.js reloads the table as they change and keeps them in
       the URL; the map then shows only the sites in the table. Without JS the Filter button submits. --}}
  <form id="sites-filters" action="/sites" method="GET" data-live-filter
        class="grid grid-cols-1 gap-3 rounded-box border border-base-300 bg-base-100 p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Search</span>
      <input type="search" name="q" value="{{ request('q') }}" placeholder="Customer, site, address, city or zip" class="input input-sm w-full" autocomplete="off">
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Customer</span>
      <select name="customer" class="select select-sm w-full">
        <option value="">Any customer</option>
        @foreach ($customers as $customer)
          <option value="{{ $customer->id }}" {{ $selected('customer', $customer->id) }}>{{ $customer->name }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">State</span>
      <select name="state" class="select select-sm w-full">
        <option value="">Any state</option>
        @foreach ($states as $state)
          <option value="{{ $state->id }}" {{ $selected('state', $state->id) }}>{{ $state->state }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Servicing Branch</span>
      <select name="branch" class="select select-sm w-full">
        <option value="">Any branch</option>
        @foreach ($branchOffices as $office)
          <option value="{{ $office->id }}" {{ $selected('branch', $office->id) }}>{{ $office->name }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Systems</span>
      <select name="systems" class="select select-sm w-full">
        <option value="">Any</option>
        <option value="yes" {{ $selected('systems', 'yes') }}>Has systems</option>
        <option value="no" {{ $selected('systems', 'no') }}>No systems</option>
      </select>
    </label>
    <div class="flex gap-2">
      <input type="hidden" name="sort" value="{{ $sort }}" data-default="customer">
      <input type="hidden" name="dir" value="{{ $dir }}" data-default="asc">
      <noscript><button type="submit" class="btn btn-sm btn-primary">Filter</button></noscript>
      <a href="/sites" class="btn btn-sm btn-ghost" data-live-clear>Clear Filters</a>
    </div>
  </form>

  <div id="sites-results" data-live-region class="flex flex-col gap-6">
  @component('ui.card', ['flush' => true])
    @if ($sites->count())
      <div class="table-wrap">
        <table class="table table-sm">
          <thead>
            <tr>
              @foreach ($columns as $col)
                @include('partials.tw.sort-th', ['sortKey' => $col[0], 'sortLabel' => $col[1], 'sortFirst' => $col[2], 'sortClass' => $col[3]])
              @endforeach
            </tr>
          </thead>
          <tbody id="site-rows">
            @foreach ($sites as $site)
              <tr class="hover:bg-base-200/60" data-site-id="{{ $site->id }}">
                <td><a href="{{ $site->customer->path() }}" class="ssi-link">{{ $site->customer->name }}</a></td>
                <td><a href="{{ $site->path() }}" class="ssi-link font-medium">{{ $site->name }}</a></td>
                <td class="hidden md:table-cell">{{ $site->address1 }}</td>
                <td>{{ $site->city }}</td>
                <td>{{ $site->state ? $site->state->abbreviated : '' }}</td>
                <td class="hidden sm:table-cell">{{ $site->zip }}</td>
                <td class="num pr-7 text-right">{{ $site->systems_count }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p class="p-4 text-sm text-base-content/60">No sites match these filters.</p>
    @endif
  @endcomponent
  </div>
</main>
@endsection

@push('scripts')
  <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
@endpush
