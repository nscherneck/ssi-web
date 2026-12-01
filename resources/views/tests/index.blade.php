@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | ITM')

@section('content')
@php
  $selected = function ($key, $id) { return request($key) == $id ? 'selected' : ''; };
  // Older links may still carry ?date_range[]=from&date_range[]=to.
  $dates = request('date_range', []);
  $dateFrom = request('date_from', isset($dates[0]) ? $dates[0] : '');
  $dateTo = request('date_to', isset($dates[1]) ? $dates[1] : '');
  // [sort key, label, first-click direction, th class]
  $columns = [
      ['date', 'Date', 'desc', ''],
      ['system', 'System', 'asc', ''],
      ['type', 'Test', 'asc', ''],
      ['result', 'Result', 'asc', ''],
      ['tech', 'Tech', 'asc', ''],
      ['reports', 'Reports', 'desc', 'text-right'],
  ];
@endphp
<main class="page">
  @include('partials.tw.flash')

  <div id="tests-header" data-live-region>
  @component('ui.page-header', [
    'title' => 'ITM',
    'subtitle' => 'Inspection, Tests & Maintenance · ' . number_format($tests->total()) . ' ' . \Illuminate\Support\Str::plural('record', $tests->total()),
    'icon' => 'check-circle',
    'crumbs' => ['Service' => '/service/home', 'ITM' => null],
  ])
  @endcomponent
  </div>

  {{-- GET filters read by App\TestFilters. public/js/live-filter.js reloads the table as they
       change and keeps them in the URL; without JS the Filter button submits the form. --}}
  <form id="test-filters" action="/tests" method="GET" data-live-filter class="grid grid-cols-1 gap-3 rounded-box border border-base-300 bg-base-100 p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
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
      <select name="system_type" class="select select-sm w-full">
        <option value="">Any system type</option>
        @foreach ($systemTypes as $systemType)
          <option value="{{ $systemType->id }}" {{ $selected('system_type', $systemType->id) }}>{{ $systemType->type }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Technician</span>
      <select name="technician" class="select select-sm w-full">
        <option value="">Anyone</option>
        @foreach ($technicians as $technician)
          <option value="{{ $technician->id }}" {{ $selected('technician', $technician->id) }}>{{ $technician->first_name }} {{ $technician->last_name }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Test Type</span>
      <select name="test_type" class="select select-sm w-full">
        <option value="">Any type</option>
        @foreach ($testTypes as $testType)
          <option value="{{ $testType->id }}" {{ $selected('test_type', $testType->id) }}>{{ $testType->name }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Result</span>
      <select name="test_result" class="select select-sm w-full">
        <option value="">Any result</option>
        @foreach ($testResults as $result)
          <option value="{{ $result->id }}" {{ $selected('test_result', $result->id) }}>{{ $result->name }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">From</span>
      <input type="date" name="date_from" value="{{ $dateFrom }}" class="input input-sm w-full">
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">To</span>
      <input type="date" name="date_to" value="{{ $dateTo }}" class="input input-sm w-full">
    </label>
    <div class="flex gap-2">
      <input type="hidden" name="sort" value="{{ $sort }}" data-default="date">
      <input type="hidden" name="dir" value="{{ $dir }}" data-default="desc">
      <noscript><button type="submit" class="btn btn-sm btn-primary">Filter</button></noscript>
      <a href="/tests" class="btn btn-sm btn-ghost" data-live-clear>Clear Filters</a>
    </div>
  </form>

  <div id="tests-results" data-live-region class="flex flex-col gap-6">
  @component('ui.card', ['flush' => true])
    @if ($tests->count())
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
            @foreach ($tests as $test)
              <tr class="hover:bg-base-200/60">
                <td class="whitespace-nowrap"><a href="/tests/{{ $test->id }}" class="ssi-link font-medium">{{ $test->test_date->format('M j, Y') }}</a></td>
                <td class="min-w-64">
                  <a href="{{ $test->system->path() }}" class="ssi-link font-medium">{{ $test->system->name }}</a>
                  <div class="trail text-xs text-base-content/60">
                    <a href="{{ $test->system->site->customer->path() }}" class="ssi-link">{{ $test->system->site->customer->name }}</a>
                    <a href="{{ $test->system->site->path() }}" class="ssi-link">{{ $test->system->site->name }}</a>
                  </div>
                </td>
                <td class="whitespace-nowrap">{{ $test->testType->name }}</td>
                <td>@include('partials.tw.test-result-badge')</td>
                <td class="whitespace-nowrap">{{ $test->technician->first_name }}</td>
                <td class="num text-right">{{ $test->reports_count }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p class="p-4 text-sm text-base-content/60">No tests match these filters.</p>
    @endif
  @endcomponent

  @include('partials.tw.pager', ['paginator' => $tests])
  </div>
</main>
@endsection

@push('scripts')
  <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
@endpush
