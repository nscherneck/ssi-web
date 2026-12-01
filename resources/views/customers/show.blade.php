@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Customer Record')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => $customer->name,
    'icon' => 'customer',
    'crumbs' => ['Customers' => '/customers', $customer->name => null],
  ])
    @include('partials.tw.pin-button', ['item' => $customer, 'type' => 'customer'])
    @include('partials.tw.edit-delete-buttons', [
      'editPermission' => 'Edit Customer', 'editTarget' => 'updateCustomerModal',
      'deletePermission' => 'Delete Customer', 'deleteTarget' => 'deleteCustomerModal',
    ])
  @endcomponent

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
    <div class="flex min-w-0 flex-col gap-6">
      @component('ui.card', ['title' => 'Customer Info', 'icon' => 'tag'])
        <address class="text-sm not-italic leading-relaxed">
          {{ $customer->address1 }}<br>
          @if ($customer->address2) {{ $customer->address2 }}<br> @endif
          @if ($customer->address3) {{ $customer->address3 }}<br> @endif
          {{ $customer->city }}, {{ $customer->state->state }} {{ $customer->zip }}
        </address>
        @if ($customer->phone || $customer->email || $customer->web)
          <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 border-t border-base-300 pt-3 text-sm">
            @if ($customer->phone) <dt class="text-base-content/60">Phone</dt><dd>{{ $customer->phone }}</dd> @endif
            @if ($customer->email) <dt class="text-base-content/60">Email</dt><dd class="break-all">{{ $customer->email }}</dd> @endif
            @if ($customer->web)
              <dt class="text-base-content/60">Web</dt>
              <dd class="break-all"><a href="{{ $customer->web }}" target="_blank" rel="noopener" class="ssi-link">{{ $customer->web }}</a></dd>
            @endif
          </dl>
        @endif
        <div class="mt-3 border-t border-base-300 pt-3">@include('partials.tw.meta', ['model' => $customer])</div>
      @endcomponent

      @include('partials.tw.notes', ['model' => $customer])
    </div>

    <div class="flex min-w-0 flex-col gap-6">
      @include('partials.customers_map')

      {{-- Sites / Work Orders tabs. The Work Orders tab opens on load when the URL has
           ?tab=workorders or any work order filter, so filtered and shared links land on it. --}}
      @php
        $woTabOpen = $workOrders !== null && (request('tab') === 'workorders'
          || count(array_filter(request()->only(['q', 'status', 'category', 'site', 'warranty', 'billed', 'paid', 'sort', 'dir']))));
      @endphp
      @if ($workOrders !== null)
      <div role="tablist" class="tabs tabs-border" id="customer-tabs">
        <input type="radio" name="customer_tab" value="sites" class="tab" aria-label="Sites ({{ $customer->sites_count }})" @checked(!$woTabOpen)>
        <div class="tab-content pt-4">
      @endif
          @component('ui.card', ['title' => 'Sites', 'icon' => 'site', 'count' => $customer->sites_count, 'flush' => true])
            @slot('actions')
              @can('Create Site')
                <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addSiteModal">
                  @include('partials.icon', ['name' => 'plus']) Add Site
                </button>
              @endcan
            @endslot
            <div class="table-wrap">
              <table class="table table-sm">
                <thead>
                  <tr><th>Site</th><th class="hidden md:table-cell">Address</th><th>City</th><th class="hidden sm:table-cell">State</th><th></th></tr>
                </thead>
                <tbody>
                  @forelse ($customer->sites as $site)
                    <tr class="hover:bg-base-200/60">
                      <td><a href="{{ $site->path() }}" class="ssi-link font-medium">{{ $site->name }}</a></td>
                      <td class="hidden md:table-cell">{{ $site->address1 }}</td>
                      <td>{{ $site->city }}</td>
                      <td class="hidden sm:table-cell">{{ $site->state->abbreviated }}</td>
                      <td class="text-right">
                        @include('sites.partials.google-map-link', ['latitude' => $site->lat, 'longitude' => $site->lon, 'linkClass' => 'btn btn-xs'])
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="5" class="text-base-content/60">No sites yet.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          @endcomponent
      @if ($workOrders !== null)
        </div>

        <input type="radio" name="customer_tab" value="workorders" class="tab" aria-label="Work Orders ({{ $customer->workOrders()->count() }})" @checked($woTabOpen)>
        <div class="tab-content pt-4">
          <div class="flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
              <span class="text-sm text-base-content/60">Work orders at all of this customer's sites.</span>
              @can('Create Work Order')
                <a href="/workorders/create?customer={{ $customer->id }}" class="btn btn-sm btn-primary">
                  @include('partials.icon', ['name' => 'plus']) New Work Order
                </a>
              @endcan
            </div>
            @include('workorders.partials.filters', [
              'action' => $customer->path(), 'sites' => $customer->sites, 'hidden' => ['tab' => 'workorders'],
            ])
            <div id="customer-workorders" data-live-region class="flex flex-col gap-4">
              @include('workorders.partials.table')
            </div>
          </div>
        </div>
      </div>
      @endif
    </div>
  </div>
</main>

@can('Edit Customer', $customer)
  @include('partials.tw.modals.edit_customer')
@endcan
@can('Delete Customer', $customer)
  @component('ui.confirm-delete', ['id' => 'deleteCustomerModal', 'action' => '/customers/' . $customer->id])
    You can't delete a customer that still has sites.
  @endcomponent
@endcan
@can('Create Site')
  @include('partials.tw.modals.add_site')
@endcan
@endsection

@if ($workOrders !== null)
@push('scripts')
  <script src="/js/live-filter.js?v=1"></script>
  <script>
    // Keep the open tab in the address bar (?tab=workorders), so Back and shared links return to it.
    document.querySelectorAll('#customer-tabs > input[name="customer_tab"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        var url = new URL(location.href);
        if (radio.value === 'workorders') { url.searchParams.set('tab', 'workorders'); }
        else { url = new URL(location.pathname, location.href); }
        history.replaceState(history.state, '', url.pathname + url.search + url.hash);
      });
    });
  </script>
@endpush
@endif
