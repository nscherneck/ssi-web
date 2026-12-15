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
    if ($jobs !== null) {
      $customerTabs['jobs'] = ['Jobs', 'job', $jobs->count(), "Contractor jobs at this customer's sites."];
    }
    if ($contacts !== null) {
      $customerTabs['contacts'] = ['Contacts', 'contact', $contacts->count(), 'People to call or email about this customer.'];
    }
    $customerTabs['sites'] = ['Sites', 'site', $customer->sites_count, 'Locations where this customer has systems.'];

    $openTab = request('tab');
    if (! request()->has('tab') && $workOrders !== null && count(array_filter(request()->only(['q', 'status', 'category', 'site', 'warranty', 'billed', 'paid', 'sort', 'dir'])))) {
      $openTab = 'workorders';
    }
    if (! isset($customerTabs[$openTab])) { $openTab = 'info'; }
  @endphp
  <section id="customer-tabs" class="grid grid-cols-1 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs md:grid-cols-[15rem_minmax(0,1fr)]">
    @include('partials.tw.sections.nav', ['sectionTabs' => $customerTabs, 'sectionsPath' => $customer->path()])

    <div class="min-w-0 p-4 sm:p-6">
      {{-- General Info --}}
      <div id="panel-info" role="tabpanel" aria-labelledby="tab-info" @if ($openTab !== 'info') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $customerTabs['info']])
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
        @component('partials.tw.sections.heading', ['tab' => $customerTabs['notes']])
          @can('Edit Customer', $customer)
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#updateCustomerModal">
              @include('partials.icon', ['name' => 'edit']) Edit Notes
            </button>
          @endcan
        @endcomponent
        @if ($customer->notes)
          @include('partials.tw.markdown', ['text' => $customer->notes])
        @else
          <p class="text-sm text-base-content/60">No notes yet.</p>
        @endif
      </div>

      {{-- Work Orders: filters on top, table below --}}
      @if ($workOrders !== null)
        <div id="panel-workorders" role="tabpanel" aria-labelledby="tab-workorders" @if ($openTab !== 'workorders') hidden @endif>
          @component('partials.tw.sections.heading', ['tab' => $customerTabs['workorders']])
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

      {{-- Jobs: newest first; the Jobs page has filters and sorting --}}
      @if ($jobs !== null)
        <div id="panel-jobs" role="tabpanel" aria-labelledby="tab-jobs" @if ($openTab !== 'jobs') hidden @endif>
          @component('partials.tw.sections.heading', ['tab' => $customerTabs['jobs']])
            @if ($jobs->count())
              <a href="/jobs?customer={{ $customer->id }}&amp;status=any" class="btn btn-sm btn-ghost">Filter on the Jobs Page</a>
            @endif
            @can('Create Job')
              <a href="/jobs/create?customer={{ $customer->id }}" class="btn btn-sm btn-primary">
                @include('partials.icon', ['name' => 'plus']) New Job
              </a>
            @endcan
          @endcomponent
          @include('jobs.partials.table', ['jobs' => $jobs, 'plain' => true])
        </div>
      @endif

      {{-- Contacts --}}
      @if ($contacts !== null)
        <div id="panel-contacts" role="tabpanel" aria-labelledby="tab-contacts" @if ($openTab !== 'contacts') hidden @endif>
          @include('partials.tw.sections.heading', ['tab' => $customerTabs['contacts']])
          @include('contacts.partials.linked', ['contacts' => $contacts, 'linkTarget' => $customer, 'plain' => true])
        </div>
      @endif

      {{-- Sites --}}
      <div id="panel-sites" role="tabpanel" aria-labelledby="tab-sites" @if ($openTab !== 'sites') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $customerTabs['sites']])
          @can('Create Site')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addSiteModal">
              @include('partials.icon', ['name' => 'plus']) Add Site
            </button>
          @endcan
        @endcomponent
        @if ($customer->sites->count() > 5)
          {{-- Instant search over the rows below (public/js/table-search.js). --}}
          <label class="input input-sm w-full sm:max-w-sm mb-3">
            @include('partials.icon', ['name' => 'search', 'iconClass' => 'opacity-50'])
            <input type="search" data-table-search="#customer-sites-rows" placeholder="Search by name, address or city" aria-label="Search Sites" autocomplete="off">
          </label>
        @endif
        <div class="table-wrap">
          <table class="table table-sm">
            <thead>
              <tr><th>Site</th><th class="hidden md:table-cell">Address</th><th>City</th><th class="hidden sm:table-cell">State</th><th></th></tr>
            </thead>
            <tbody id="customer-sites-rows">
              @forelse ($customer->sites as $site)
                <tr class="hover:bg-base-200/60">
                  <td><a href="{{ $site->path() }}" class="ssi-link font-medium">{{ $site->name }}</a></td>
                  <td class="hidden md:table-cell">{{ $site->address1 }}</td>
                  <td>{{ $site->city }}</td>
                  <td class="hidden sm:table-cell">{{ $site->state->abbreviated }}</td>
                  <td class="text-right" data-table-search-skip>
                    @include('sites.partials.google-map-link', ['latitude' => $site->lat, 'longitude' => $site->lon, 'linkClass' => 'btn btn-xs'])
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-base-content/60">No sites yet.</td></tr>
              @endforelse
              @if ($customer->sites->count() > 5)
                <tr data-table-search-empty hidden><td colspan="5" class="text-base-content/60">No sites match.</td></tr>
              @endif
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
    <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
  @endif
  @if ($customer->sites->count() > 5)
    <script src="{{ versioned_asset('js/table-search.js') }}"></script>
  @endif
  @include('partials.tw.sections.script', ['keepQueryFor' => 'workorders'])
@endpush
