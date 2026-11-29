@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | ITM')

@section('content')
@php
  $dates = request('date_range', []);
  $selected = function ($key, $id) { return request($key) == $id ? 'selected' : ''; };
  // Header link for a sortable column: first click uses the column's natural order
  // (newest / most first for dates and counts, A-Z for names), the next click flips it.
  $sortUrl = function ($key, $firstDir) use ($sort, $dir) {
      $next = $sort === $key ? ($dir === 'asc' ? 'desc' : 'asc') : $firstDir;
      $query = array_merge(request()->except(['page', 'sort', 'dir']), ['sort' => $key, 'dir' => $next]);
      return url('/tests') . '?' . http_build_query($query);
  };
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

  @component('ui.page-header', [
    'title' => 'ITM',
    'subtitle' => 'Inspection, Tests & Maintenance · ' . number_format($tests->total()) . ' ' . str_plural('record', $tests->total()),
    'icon' => 'check-circle',
    'crumbs' => ['Service' => '/service/home', 'ITM' => null],
  ])
  @endcomponent

  {{-- GET filters read by App\TestFilters. Empty fields are left out on submit, because a filter
       given an empty value would be called without its argument. --}}
  <form id="test-filters" action="/tests" method="GET" class="grid grid-cols-1 gap-3 rounded-box border border-base-300 bg-base-100 p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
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
      <span class="text-sm font-medium">System type</span>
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
      <span class="text-sm font-medium">Test type</span>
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
      <input type="date" name="date_range[]" value="{{ isset($dates[0]) ? $dates[0] : '' }}" class="input input-sm w-full">
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">To</span>
      <input type="date" name="date_range[]" value="{{ isset($dates[1]) ? $dates[1] : '' }}" class="input input-sm w-full">
    </label>
    <div class="flex gap-2">
      <input type="hidden" name="sort" value="{{ $sort }}">
      <input type="hidden" name="dir" value="{{ $dir }}">
      <button type="submit" class="btn btn-sm btn-primary">Filter</button>
      <a href="/tests" class="btn btn-sm btn-ghost">Clear</a>
    </div>
  </form>

  @component('ui.card', ['flush' => true])
    @if ($tests->count())
      <div class="table-wrap">
        <table class="table table-sm">
          <thead>
            <tr>
              @foreach ($columns as $col)
                @php $active = $sort === $col[0]; @endphp
                <th class="{{ $col[3] }}" @if ($active) aria-sort="{{ $dir === 'asc' ? 'ascending' : 'descending' }}" @endif>
                  <a href="{{ $sortUrl($col[0], $col[2]) }}"
                     class="inline-flex items-center gap-1 whitespace-nowrap hover:text-base-content {{ $active ? 'text-base-content' : '' }}"
                     title="Sort by {{ strtolower($col[1]) }}">
                    {{ $col[1] }}
                    @if ($active)
                      @include('partials.icon', ['name' => $dir === 'asc' ? 'arrow-up' : 'arrow-down', 'iconSize' => 12])
                    @else
                      <span class="opacity-0">@include('partials.icon', ['name' => 'arrow-down', 'iconSize' => 12])</span>
                    @endif
                  </a>
                </th>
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

  @if ($tests->lastPage() > 1)
    <nav class="flex items-center justify-between gap-3 text-sm" aria-label="Pages">
      <span class="text-base-content/60">
        {{ $tests->firstItem() }}–{{ $tests->lastItem() }} of {{ number_format($tests->total()) }}
      </span>
      <div class="join">
        <a href="{{ $tests->previousPageUrl() ?: '#' }}" class="btn btn-sm join-item {{ $tests->onFirstPage() ? 'btn-disabled' : '' }}">Previous</a>
        <span class="btn btn-sm join-item pointer-events-none">Page {{ $tests->currentPage() }} of {{ $tests->lastPage() }}</span>
        <a href="{{ $tests->nextPageUrl() ?: '#' }}" class="btn btn-sm join-item {{ $tests->hasMorePages() ? '' : 'btn-disabled' }}">Next</a>
      </div>
    </nav>
  @endif
</main>
@endsection

@push('scripts')
<script>
document.getElementById('test-filters').addEventListener('submit', function () {
  var form = this;
  form.querySelectorAll('select').forEach(function (s) { if (!s.value) s.disabled = true; });
  var d = form.querySelectorAll('input[name="date_range[]"]');
  if (!d[0].value || !d[1].value) { d[0].disabled = true; d[1].disabled = true; }
});
</script>
@endpush
