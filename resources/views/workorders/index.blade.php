@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Work Orders')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  <div id="workorders-header" data-live-region>
  @component('ui.page-header', [
    'title' => 'Work Orders',
    'subtitle' => number_format($workOrders->total()) . ' ' . \Illuminate\Support\Str::plural('work order', $workOrders->total()),
    'icon' => 'clipboard',
  ])
    @include('partials.tw.pin-button', ['pageKey' => 'workorders'])
    @can('Create Work Order')
      <a href="/workorders/create" class="btn btn-sm btn-primary">@include('partials.icon', ['name' => 'plus']) New Work Order</a>
    @endcan
  @endcomponent
  </div>

  @include('workorders.partials.filters', ['action' => '/workorders', 'customers' => $customers, 'statusDefault' => 'Open'])

  <div id="workorders-results" data-live-region class="flex flex-col gap-6">
    @include('workorders.partials.table', ['showCustomer' => true])
  </div>
</main>
@endsection

@push('scripts')
  <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
@endpush
