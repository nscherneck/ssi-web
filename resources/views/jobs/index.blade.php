@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Jobs')

@section('content')
@php
  $jbSelected = function ($key, $id) { return (string) request($key) === (string) $id ? 'selected' : ''; };
  $jbDefaultStatus = (string) \App\JobStatus::defaultName();
  $jbStatusNow = request()->has('status') ? (string) request('status') : $jbDefaultStatus;
  $jbFiltering = count(array_filter(request()->only(['q', 'category', 'contractor', 'customer', 'site', 'design_work', 'design', 'fire_permit', 'electrical_permit'])));
@endphp
<main class="page">
  @include('partials.tw.flash')

  <div id="jobs-header" data-live-region>
  @component('ui.page-header', [
    'title' => 'Jobs',
    'subtitle' => number_format($jobs->total()) . ' ' . \Illuminate\Support\Str::plural('job', $jobs->total()),
    'icon' => 'job',
  ])
    @can('Create Job')
      <a href="/jobs/create" class="btn btn-sm btn-primary">@include('partials.icon', ['name' => 'plus']) New Job</a>
    @endcan
  @endcomponent
  </div>

  <form id="job-filters" action="/jobs" method="GET" data-live-filter
        class="grid grid-cols-1 gap-3 rounded-box border border-base-300 bg-base-100 p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Search</span>
      <input type="search" name="q" value="{{ request('q') }}" placeholder="Job number, scope..." class="input input-sm w-full" autocomplete="off">
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Customer</span>
      <select name="customer" class="select select-sm w-full">
        <option value="">Any customer</option>
        @foreach ($customers as $jbCustomer)
          <option value="{{ $jbCustomer->id }}" {{ $jbSelected('customer', $jbCustomer->id) }}>{{ $jbCustomer->name }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Contractor</span>
      <select name="contractor" class="select select-sm w-full">
        <option value="">Any contractor</option>
        @foreach ($contractors as $jbContractor)
          <option value="{{ $jbContractor->id }}" {{ $jbSelected('contractor', $jbContractor->id) }}>{{ $jbContractor->name }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Category</span>
      <select name="category" class="select select-sm w-full">
        <option value="">Any category</option>
        @foreach ($categories as $jbCategory)
          <option value="{{ $jbCategory->id }}" {{ $jbSelected('category', $jbCategory->id) }}>{{ $jbCategory->name }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Status</span>
      <select name="status" class="select select-sm w-full" data-default="{{ $jbDefaultStatus }}">
        <option value="any" {{ in_array($jbStatusNow, ['', 'any'], true) ? 'selected' : '' }}>Any status</option>
        @foreach (\App\JobStatus::names() as $jbStatus)
          <option value="{{ $jbStatus }}" {{ $jbStatusNow === $jbStatus ? 'selected' : '' }}>{{ $jbStatus }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Design Work</span>
      <select name="design_work" class="select select-sm w-full">
        <option value="">Either</option>
        <option value="yes" {{ $jbSelected('design_work', 'yes') }}>Yes</option>
        <option value="no" {{ $jbSelected('design_work', 'no') }}>No</option>
      </select>
    </label>
    @foreach (\App\JobTrackingStatus::KINDS as $jbKind => $jbKindInfo)
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">{{ $jbKindInfo[1] }}</span>
        <select name="{{ $jbKind }}" class="select select-sm w-full">
          <option value="">Any</option>
          @foreach ($trackingStatuses[$jbKind] as $jbTracking)
            <option value="{{ $jbTracking->id }}" {{ $jbSelected($jbKind, $jbTracking->id) }}>{{ $jbTracking->name }}</option>
          @endforeach
        </select>
      </label>
    @endforeach
    <div class="flex gap-2">
      @if (request('site'))<input type="hidden" name="site" value="{{ request('site') }}">@endif
      <input type="hidden" name="sort" value="{{ $sort }}" data-default="created">
      <input type="hidden" name="dir" value="{{ $dir }}" data-default="desc">
      <noscript><button type="submit" class="btn btn-sm btn-primary">Filter</button></noscript>
      <a href="/jobs" class="btn btn-sm btn-ghost" data-live-clear>Clear Filters</a>
    </div>
  </form>

  <div id="jobs-results" data-live-region class="flex flex-col gap-6">
    @include('jobs.partials.table', [
      'showCustomer' => true, 'sortable' => true,
      'emptyText' => $jbFiltering ? 'No jobs match these filters.' : (in_array($jbStatusNow, ['', 'any'], true) ? 'No jobs yet.' : 'No ' . strtolower($jbStatusNow) . ' jobs.'),
    ])
  </div>
</main>
@endsection

@push('scripts')
  <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
@endpush
