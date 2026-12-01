@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Customers Lookup')

@section('content')
@php
  // [sort key, label, first-click direction, th class]
  $columns = [
      ['name', 'Customer', 'asc', ''],
      ['location', 'Location', 'asc', 'hidden sm:table-cell'],
      ['sites', 'Sites', 'desc', 'text-right'],
      ['systems', 'Systems', 'desc', 'text-right'],
      ['open_work_orders', 'Open Work Orders', 'desc', 'text-right'],
  ];
@endphp
<main class="page">
  @include('partials.tw.flash')

  <div id="customers-header" data-live-region>
  @component('ui.page-header', [
    'title' => 'Customers',
    'subtitle' => ($customers->count() === $total ? number_format($total) : number_format($customers->count()) . ' of ' . number_format($total))
        . ' ' . \Illuminate\Support\Str::plural('customer', $total),
    'icon' => 'customer',
  ])
    @can('Create Customer')
      <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addCustomerModal">
        @include('partials.icon', ['name' => 'plus']) New Customer
      </button>
    @endcan
  @endcomponent
  </div>

  {{-- Search reloads the table in place (public/js/live-filter.js) and stays in the URL. --}}
  <form id="customers-filters" action="/customers" method="GET" data-live-filter class="flex flex-wrap items-center gap-2">
    <label class="input w-full sm:max-w-sm">
      @include('partials.icon', ['name' => 'search', 'iconClass' => 'opacity-50'])
      <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name or city" aria-label="Search Customers" autocomplete="off">
    </label>
    <input type="hidden" name="sort" value="{{ $sort }}" data-default="name">
    <input type="hidden" name="dir" value="{{ $dir }}" data-default="asc">
    <noscript><button type="submit" class="btn btn-sm btn-primary">Search</button></noscript>
  </form>

  <div id="customers-results" data-live-region class="flex flex-col gap-6">
  @component('ui.card', ['flush' => true])
    @if ($customers->count())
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
            @foreach ($customers as $customer)
              <tr class="hover:bg-base-200/60">
                <td class="min-w-48"><a href="{{ $customer->path() }}" class="ssi-link font-semibold">{{ $customer->name }}</a></td>
                <td class="hidden whitespace-nowrap text-base-content/70 sm:table-cell">
                  {{ implode(', ', array_filter([$customer->city, $customer->state ? $customer->state->abbreviated : null])) }}
                </td>
                <td class="num pr-7 text-right">{{ $customer->sites_count }}</td>
                <td class="num pr-7 text-right">{{ $customer->systems_count }}</td>
                <td class="num pr-7 text-right">
                  @if ($customer->open_work_orders_count)
                    <a href="{{ $customer->path() }}?tab=workorders&amp;status=Open" class="ssi-link font-semibold">{{ $customer->open_work_orders_count }}</a>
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
      <p class="p-4 text-sm text-base-content/60">No customers match that search.</p>
    @endif
  @endcomponent
  </div>
</main>

@can('Create Customer')
  @include('partials.tw.modals.add_customer')
@endcan
@endsection

@push('scripts')
  <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
@endpush
