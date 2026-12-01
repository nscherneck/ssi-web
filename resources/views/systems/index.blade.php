@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Systems Lookup')

@section('content')
@php
  $selected = function ($key, $id) { return (string) request($key) === (string) $id ? 'selected' : ''; };
  // [sort key, label, first-click direction, th class]
  $columns = [
      ['customer', 'Customer / site', 'asc', ''],
      ['system', 'System', 'asc', ''],
      ['type', 'Type', 'asc', 'hidden sm:table-cell'],
      ['next_test', 'Next test', 'asc', ''],
      ['components', 'Components', 'desc', 'hidden text-right md:table-cell'],
  ];
  $yesNo = [
      ['active', 'Status', 'Any status', 'Active', 'Inactive'],
      ['ssi_test_account', 'Tested By', 'Anyone', 'SSI', 'Others'],
      ['ssi_install', 'Installed By', 'Anyone', 'SSI', 'Others'],
  ];
  $ranges = [
      ['next_from', 'next_to', 'Next Test Between', 'date'],
      ['tested_from', 'tested_to', 'Tested Between', 'date'],
      ['components_min', 'components_max', 'Component Count', 'number'],
  ];
@endphp
<main class="page">
  @include('partials.tw.flash')

  <div id="systems-header" data-live-region>
  @component('ui.page-header', [
    'title' => 'Systems',
    'subtitle' => number_format($systems->total()) . ' ' . \Illuminate\Support\Str::plural('system', $systems->total()),
    'icon' => 'system',
  ])
  @endcomponent
  </div>

  {{-- GET filters read by App\Filters\SystemFilter. public/js/live-filter.js reloads the table
       as they change and keeps them in the URL; without JS the Filter button submits the form. --}}
  <form id="systems-filters" action="/systems" method="GET" data-live-filter class="grid grid-cols-1 gap-3 rounded-box border border-base-300 bg-base-100 p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Name</span>
      <input type="search" name="name" value="{{ request('name') }}" placeholder="Server Room Novec" class="input input-sm w-full" autocomplete="off">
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
      <span class="text-sm font-medium">System Type</span>
      <select name="type" class="select select-sm w-full">
        <option value="">Any system type</option>
        @foreach ($systemTypes as $systemType)
          <option value="{{ $systemType->id }}" {{ $selected('type', $systemType->id) }}>{{ $systemType->type }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Panel Model</span>
      <select name="panel" class="select select-sm w-full">
        <option value="">Any panel</option>
        @foreach ($panels as $panel)
          <option value="{{ $panel->id }}" {{ $selected('panel', $panel->id) }}>{{ $panel->manufacturer->name }} {{ $panel->description }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Servicing Branch</span>
      <select name="branch_office" class="select select-sm w-full">
        <option value="">Any branch</option>
        @foreach ($branchOffices as $office)
          <option value="{{ $office->id }}" {{ $selected('branch_office', $office->id) }}>{{ $office->name }}</option>
        @endforeach
      </select>
    </label>
    @foreach ($yesNo as $flag)
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">{{ $flag[1] }}</span>
        <select name="{{ $flag[0] }}" class="select select-sm w-full">
          <option value="">{{ $flag[2] }}</option>
          <option value="yes" {{ $selected($flag[0], 'yes') }}>{{ $flag[3] }}</option>
          <option value="no" {{ $selected($flag[0], 'no') }}>{{ $flag[4] }}</option>
        </select>
      </label>
    @endforeach
    @foreach ($ranges as $range)
      <fieldset class="flex flex-col gap-1">
        <legend class="mb-1 text-sm font-medium">{{ $range[2] }}</legend>
        <div class="grid grid-cols-2 gap-2">
          <input type="{{ $range[3] }}" name="{{ $range[0] }}" value="{{ request($range[0]) }}" aria-label="{{ $range[2] }}, from"
                 class="input input-sm w-full" @if ($range[3] === 'number') min="0" placeholder="min" @endif>
          <input type="{{ $range[3] }}" name="{{ $range[1] }}" value="{{ request($range[1]) }}" aria-label="{{ $range[2] }}, to"
                 class="input input-sm w-full" @if ($range[3] === 'number') min="0" placeholder="max" @endif>
        </div>
      </fieldset>
    @endforeach
    <div class="flex gap-2">
      <input type="hidden" name="sort" value="{{ $sort }}" data-default="customer">
      <input type="hidden" name="dir" value="{{ $dir }}" data-default="asc">
      <noscript><button type="submit" class="btn btn-sm btn-primary">Filter</button></noscript>
      <a href="/systems" class="btn btn-sm btn-ghost" data-live-clear>Clear Filters</a>
    </div>
  </form>

  <div id="systems-results" data-live-region class="flex flex-col gap-6">
  @component('ui.card', ['flush' => true])
    @if ($systems->count())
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
            @foreach ($systems as $system)
              <tr class="hover:bg-base-200/60">
                <td class="min-w-48">
                  @if ($system->site)
                    <div class="trail text-sm">
                      @if ($system->site->customer)
                        <a href="{{ $system->site->customer->path() }}" class="ssi-link">{{ $system->site->customer->name }}</a>
                      @endif
                      <a href="{{ $system->site->path() }}" class="ssi-link">{{ $system->site->name }}</a>
                    </div>
                  @endif
                </td>
                <td class="min-w-40"><a href="{{ $system->path() }}" class="ssi-link font-semibold">{{ $system->name }}</a></td>
                <td class="hidden whitespace-nowrap sm:table-cell">{{ $system->systemType ? $system->systemType->type : '' }}</td>
                <td class="whitespace-nowrap">{{ $system->next_test_date ? date('F Y', strtotime($system->next_test_date)) : '' }}</td>
                <td class="num hidden text-right md:table-cell">{{ $system->components_qty }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p class="p-4 text-sm text-base-content/60">No systems match these filters.</p>
    @endif
  @endcomponent

  @include('partials.tw.pager', ['paginator' => $systems])
  </div>
</main>
@endsection

@push('scripts')
  <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
@endpush
