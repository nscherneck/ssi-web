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
    </div>
  </div>

  {{-- Vertical tabs, full width: the tab list on the left (a row across the top on phones),
       the open tab's content on the right. Each tab is a real link (?tab=...), so it works
       without JavaScript; the script below switches tabs in place. The Work Orders tab opens
       on load when the URL has ?tab=workorders or any work order filter. --}}
  @php
    $customerTabs = ['sites' => ['Sites', 'site', $customer->sites_count]];
    if ($workOrders !== null) {
      $customerTabs['workorders'] = ['Work Orders', 'clipboard', $customer->workOrders()->count()];
    }
    $openTab = $workOrders !== null && (request('tab') === 'workorders'
      || count(array_filter(request()->only(['q', 'status', 'category', 'site', 'warranty', 'billed', 'paid', 'sort', 'dir']))))
      ? 'workorders' : 'sites';
  @endphp
  <div id="customer-tabs" class="grid grid-cols-1 items-start gap-6 md:grid-cols-[13rem_minmax(0,1fr)]">
    <nav role="tablist" aria-orientation="vertical" aria-label="Customer records"
         class="flex gap-1 overflow-x-auto rounded-box border border-base-300 bg-base-100 p-1.5 shadow-xs md:sticky md:top-20 md:flex-col">
      @foreach ($customerTabs as $tabKey => $tab)
        <a href="{{ $customer->path() }}{{ $tabKey === 'sites' ? '' : '?tab=' . $tabKey }}" role="tab" data-tab="{{ $tabKey }}"
           id="tab-{{ $tabKey }}" aria-controls="panel-{{ $tabKey }}" aria-selected="{{ $openTab === $tabKey ? 'true' : 'false' }}"
           class="group flex flex-1 items-center gap-2.5 whitespace-nowrap rounded-field px-3 py-2.5 text-sm font-medium text-base-content/70 hover:bg-base-200 hover:text-base-content aria-selected:bg-primary/10 aria-selected:text-primary md:flex-none">
          @include('partials.icon', ['name' => $tab[1]])
          <span>{{ $tab[0] }}</span>
          <span class="num ml-auto inline-flex min-w-6 items-center justify-center rounded-full bg-base-200 px-2 py-0.5 text-xs font-semibold text-base-content/70 group-aria-selected:bg-primary group-aria-selected:text-primary-content">{{ $tab[2] }}</span>
        </a>
      @endforeach
    </nav>

    <div class="min-w-0">
      <section id="panel-sites" role="tabpanel" aria-labelledby="tab-sites" @if ($openTab !== 'sites') hidden @endif>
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
      </section>

      @if ($workOrders !== null)
        <section id="panel-workorders" role="tabpanel" aria-labelledby="tab-workorders" class="flex flex-col gap-4" @if ($openTab !== 'workorders') hidden @endif>
          <div class="flex flex-wrap items-center justify-between gap-2">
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
        </section>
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

@push('scripts')
  @if ($workOrders !== null)
    <script src="/js/live-filter.js?v=1"></script>
  @endif
  <script>
    // Switch customer tabs in place and keep the open tab in the address bar
    // (?tab=workorders), so Back, refresh and shared links return to it.
    (function () {
      var tabs = document.querySelectorAll('#customer-tabs [role="tab"]');
      function open(tab, push) {
        tabs.forEach(function (t) {
          var on = t === tab;
          t.setAttribute('aria-selected', on ? 'true' : 'false');
          document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
        });
        if (push) {
          var url = tab.getAttribute('data-tab') === 'sites'
            ? location.pathname
            : location.pathname + (location.search.indexOf('tab=') !== -1 ? location.search : '?tab=' + tab.getAttribute('data-tab'));
          history.replaceState(history.state, '', url);
        }
      }
      tabs.forEach(function (tab) {
        tab.addEventListener('click', function (e) {
          if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) { return; }
          e.preventDefault();
          open(tab, true);
        });
        tab.addEventListener('keydown', function (e) {
          var list = Array.prototype.slice.call(tabs), i = list.indexOf(tab);
          var next = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
          if (!next) { return; }
          e.preventDefault();
          var target = list[(i + next + list.length) % list.length];
          target.focus();
          open(target, true);
        });
      });
    })();
  </script>
@endpush
