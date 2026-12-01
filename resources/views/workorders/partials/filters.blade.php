{{-- GET filter form for a work order table, reloaded in place by public/js/live-filter.js.
     Needs $action (this page's path), $sort, $dir. Optional: $plain (no box, for use inside a panel), $customers (customer picker,
     on the queue), $sites (site picker, on a customer page), $hidden ([name => value]),
     $statusDefault (the Status used when none is picked, e.g. 'Open' on the all work orders page;
     "Any status" is then sent as status=any). --}}
@php
  $woSelected = function ($key, $id) { return (string) request($key) === (string) $id ? 'selected' : ''; };
@endphp
<form id="workorder-filters" action="{{ $action }}" method="GET" data-live-filter
      class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end {{ !empty($plain) ? '' : 'rounded-box border border-base-300 bg-base-100 p-4 shadow-xs' }}">
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Search</span>
    <input type="search" name="q" value="{{ request('q') }}" placeholder="ID, scope, PO..." class="input input-sm w-full" autocomplete="off">
  </label>
  @if (!empty($customers))
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Customer</span>
      <select name="customer" class="select select-sm w-full">
        <option value="">Any customer</option>
        @foreach ($customers as $woCustomer)
          <option value="{{ $woCustomer->id }}" {{ $woSelected('customer', $woCustomer->id) }}>{{ $woCustomer->name }}</option>
        @endforeach
      </select>
    </label>
  @endif
  @if (!empty($sites) && count($sites) > 1)
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Site</span>
      <select name="site" class="select select-sm w-full">
        <option value="">Any site</option>
        @foreach ($sites as $woSite)
          <option value="{{ $woSite->id }}" {{ $woSelected('site', $woSite->id) }}>{{ $woSite->name }}</option>
        @endforeach
      </select>
    </label>
  @endif
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Status</span>
    @php $woStatusNow = request()->has('status') ? (string) request('status') : (string) ($statusDefault ?? ''); @endphp
    <select name="status" class="select select-sm w-full" @if (!empty($statusDefault)) data-default="{{ $statusDefault }}" @endif>
      <option value="{{ !empty($statusDefault) ? 'any' : '' }}" {{ in_array($woStatusNow, ['', 'any'], true) ? 'selected' : '' }}>Any status</option>
      @foreach (\App\WorkOrder::STATUSES as $woStatus)
        <option value="{{ $woStatus }}" {{ $woStatusNow === $woStatus ? 'selected' : '' }}>{{ $woStatus }}</option>
      @endforeach
    </select>
  </label>
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Category</span>
    <select name="category" class="select select-sm w-full">
      <option value="">Any category</option>
      @foreach (\App\WorkOrder::CATEGORIES as $woCategory)
        <option value="{{ $woCategory }}" {{ $woSelected('category', $woCategory) }}>{{ $woCategory }}</option>
      @endforeach
    </select>
  </label>
  @foreach (['warranty' => 'Warranty', 'billed' => 'Billed', 'paid' => 'Paid'] as $woFlag => $woFlagLabel)
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">{{ $woFlagLabel }}</span>
      <select name="{{ $woFlag }}" class="select select-sm w-full">
        <option value="">Either</option>
        <option value="yes" {{ $woSelected($woFlag, 'yes') }}>Yes</option>
        <option value="no" {{ $woSelected($woFlag, 'no') }}>No</option>
      </select>
    </label>
  @endforeach
  <div class="flex gap-2">
    @foreach ($hidden ?? [] as $woHiddenName => $woHiddenValue)
      <input type="hidden" name="{{ $woHiddenName }}" value="{{ $woHiddenValue }}">
    @endforeach
    <input type="hidden" name="sort" value="{{ $sort }}" data-default="number">
    <input type="hidden" name="dir" value="{{ $dir }}" data-default="desc">
    <noscript><button type="submit" class="btn btn-sm btn-primary">Filter</button></noscript>
    <a href="{{ $action }}{{ !empty($hidden) ? '?' . http_build_query($hidden) : '' }}" class="btn btn-sm btn-ghost" data-live-clear>Clear Filters</a>
  </div>
</form>
