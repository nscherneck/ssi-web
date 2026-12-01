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

  {{-- Map of all the customer's sites, full width. --}}
  @include('partials.customers_map')

  {{-- One full-width panel: a menu on the left (two columns above the section on phones) and the open
       section on the right. Each menu item is a real link (?tab=...), so it works without
       JavaScript; the script below switches sections in place. Work order filters in the
       URL open the Work Orders section. --}}
  @php
    $customerTabs = [
      'info' => ['General Info', 'tag', null, 'Address and contact details.'],
      'notes' => ['Notes', 'notes', null, 'Anything worth knowing about this customer.'],
    ];
    if ($workOrders !== null) {
      $customerTabs['workorders'] = ['Work Orders', 'clipboard', $customer->workOrders()->count(), "Work orders at all of this customer's sites."];
    }
    $customerTabs['sites'] = ['Sites', 'site', $customer->sites_count, 'Locations where this customer has systems.'];

    $openTab = request('tab');
    if ($workOrders !== null && count(array_filter(request()->only(['q', 'status', 'category', 'site', 'warranty', 'billed', 'paid', 'sort', 'dir'])))) {
      $openTab = 'workorders';
    }
    if (! isset($customerTabs[$openTab])) { $openTab = 'info'; }
  @endphp
  <section id="customer-tabs" class="grid grid-cols-1 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs md:grid-cols-[15rem_minmax(0,1fr)]">
    <nav role="tablist" aria-orientation="vertical" aria-label="Customer sections"
         class="grid grid-cols-2 gap-1 border-b border-base-300 p-3 md:flex md:flex-col md:border-b-0 md:border-r">
      @foreach ($customerTabs as $tabKey => $tab)
        <a href="{{ $customer->path() }}{{ $tabKey === 'info' ? '' : '?tab=' . $tabKey }}" role="tab" data-tab="{{ $tabKey }}"
           id="tab-{{ $tabKey }}" aria-controls="panel-{{ $tabKey }}" aria-selected="{{ $openTab === $tabKey ? 'true' : 'false' }}"
           class="flex items-center gap-3 whitespace-nowrap rounded-field px-3 py-2 text-sm text-base-content/70 hover:bg-base-200/60 hover:text-base-content aria-selected:bg-base-200 aria-selected:font-medium aria-selected:text-base-content">
          @include('partials.icon', ['name' => $tab[1]])
          <span class="flex-1">{{ $tab[0] }}</span>
          @if ($tab[2] !== null)
            <span class="num text-xs text-base-content/60">{{ $tab[2] }}</span>
          @endif
        </a>
      @endforeach
    </nav>

    <div class="min-w-0 p-4 sm:p-6">
      {{-- General Info --}}
      <div id="panel-info" role="tabpanel" aria-labelledby="tab-info" @if ($openTab !== 'info') hidden @endif>
        @include('customers.partials.panel_heading', ['tab' => $customerTabs['info']])
        @php
          $infoRows = [
            ['Address', trim(implode("\n", array_filter([$customer->address1, $customer->address2, $customer->address3,
              $customer->city . ', ' . $customer->state->state . ' ' . $customer->zip])))],
            ['Phone', $customer->phone],
            ['Email', $customer->email],
            ['Website', $customer->web],
          ];
        @endphp
        <dl class="divide-y divide-base-300">
          @foreach ($infoRows as $row)
            <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
              <dt class="text-sm font-medium">{{ $row[0] }}</dt>
              <dd class="break-words text-sm text-base-content/70">
                @if ($row[1] === null || $row[1] === '')
                  <span class="text-base-content/40">None</span>
                @elseif ($row[0] === 'Website')
                  <a href="{{ $row[1] }}" target="_blank" rel="noopener" class="ssi-link">{{ $row[1] }}</a>
                @elseif ($row[0] === 'Email')
                  <a href="mailto:{{ $row[1] }}" class="ssi-link">{{ $row[1] }}</a>
                @else
                  {!! nl2br(e($row[1])) !!}
                @endif
              </dd>
            </div>
          @endforeach
          <div class="py-3">@include('partials.tw.meta', ['model' => $customer])</div>
        </dl>
      </div>

      {{-- Notes --}}
      <div id="panel-notes" role="tabpanel" aria-labelledby="tab-notes" @if ($openTab !== 'notes') hidden @endif>
        @component('customers.partials.panel_heading', ['tab' => $customerTabs['notes']])
          @can('Edit Customer', $customer)
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#updateCustomerModal">
              @include('partials.icon', ['name' => 'edit']) Edit Notes
            </button>
          @endcan
        @endcomponent
        @if ($customer->notes)
          <div class="text-sm leading-relaxed">{!! nl2br(e($customer->notes)) !!}</div>
        @else
          <p class="text-sm text-base-content/60">No notes yet.</p>
        @endif
      </div>

      {{-- Work Orders: filters on top, table below --}}
      @if ($workOrders !== null)
        <div id="panel-workorders" role="tabpanel" aria-labelledby="tab-workorders" @if ($openTab !== 'workorders') hidden @endif>
          @component('customers.partials.panel_heading', ['tab' => $customerTabs['workorders']])
            @can('Create Work Order')
              <a href="/workorders/create?customer={{ $customer->id }}" class="btn btn-sm btn-primary">
                @include('partials.icon', ['name' => 'plus']) New Work Order
              </a>
            @endcan
          @endcomponent
          <div class="flex flex-col gap-4">
            @include('workorders.partials.filters', [
              'action' => $customer->path(), 'sites' => $customer->sites, 'hidden' => ['tab' => 'workorders'], 'plain' => true,
            ])
            <div id="customer-workorders" data-live-region class="flex flex-col gap-4">
              @include('workorders.partials.table', ['plain' => true])
            </div>
          </div>
        </div>
      @endif

      {{-- Sites --}}
      <div id="panel-sites" role="tabpanel" aria-labelledby="tab-sites" @if ($openTab !== 'sites') hidden @endif>
        @component('customers.partials.panel_heading', ['tab' => $customerTabs['sites']])
          @can('Create Site')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addSiteModal">
              @include('partials.icon', ['name' => 'plus']) Add Site
            </button>
          @endcan
        @endcomponent
        <div class="table-wrap overflow-hidden rounded-box border border-base-300">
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
      </div>
    </div>
  </section>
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
          var key = tab.getAttribute('data-tab');
          // Work order filters stay in the URL only while that section is open.
          var url = key === 'info' ? location.pathname
            : key === 'workorders' && /[?&]tab=workorders/.test(location.search) ? location.pathname + location.search
            : location.pathname + '?tab=' + key;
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
