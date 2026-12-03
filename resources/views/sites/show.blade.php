@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Site Record')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => $site->name,
    'subtitle' => $site->customer->name,
    'icon' => 'site',
    'crumbs' => ['Customers' => '/customers', $site->customer->name => $site->customer->path(), $site->name => null],
  ])
    @include('sites.partials.google-map-link', ['latitude' => $site->lat, 'longitude' => $site->lon, 'linkClass' => 'btn btn-sm btn-primary'])
    @include('partials.tw.pin-button', ['item' => $site, 'type' => 'site'])
    @can('Create Work Order')
      <a href="/workorders/create?site={{ $site->id }}" class="btn btn-sm">@include('partials.icon', ['name' => 'clipboard']) New Work Order</a>
    @endcan
    @include('partials.tw.edit-delete-buttons', [
      'editPermission' => 'Edit Site', 'editTarget' => 'updateSiteModal',
      'deletePermission' => 'Delete Site', 'deleteTarget' => 'deleteSiteModal',
    ])
  @endcomponent

  {{-- Map of the site, full width. --}}
  <script> var myLatLng = {lat: {{ $site->lat }}, lng: {{ $site->lon }}}; </script>
  @include('partials.sites_map')

  {{-- One full-width panel, like the Customer page: a menu on the left (two columns above the
       section on phones) and the open section on the right. Each menu item is a real link
       (?tab=...); partials.tw.sections.script switches sections in place. Work order filters
       in the URL open the Work Orders section. --}}
  @php
    $siteTabs = [
      'info' => ['Site Info', 'tag', null, 'Address, servicing office and phone numbers.'],
      'notes' => ['Notes', 'notes', null, 'Anything worth knowing about this site.'],
      'systems' => ['Systems', 'system', $site->systems->count(), 'Systems installed at this site.'],
    ];
    if ($workOrders !== null) {
      $siteTabs['workorders'] = ['Work Orders', 'clipboard', $site->workOrders()->count(), 'Work orders at this site.'];
    }
    if ($jobs !== null) {
      $siteTabs['jobs'] = ['Jobs', 'job', $jobs->count(), 'Contractor jobs at this site.'];
    }
    if ($contacts !== null) {
      $siteTabs['contacts'] = ['Contacts', 'contact', $contacts->count(), 'People to call or email about this site.'];
    }
    $siteTabs['travel'] = ['Travel', 'car', null, 'Distance and drive time from each branch office.'];

    $openTab = request('tab');
    if (! request()->has('tab') && $workOrders !== null && count(array_filter(request()->only(['q', 'status', 'category', 'warranty', 'billed', 'paid', 'sort', 'dir'])))) {
      $openTab = 'workorders';
    }
    if (! isset($siteTabs[$openTab])) { $openTab = 'info'; }
  @endphp
  <section id="site-tabs" class="grid grid-cols-1 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs md:grid-cols-[15rem_minmax(0,1fr)]">
    @include('partials.tw.sections.nav', ['sectionTabs' => $siteTabs, 'sectionsPath' => $site->path()])

    <div class="min-w-0 p-4 sm:p-6">
      {{-- Site Info --}}
      <div id="panel-info" role="tabpanel" aria-labelledby="tab-info" @if ($openTab !== 'info') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $siteTabs['info']])
        @php
          $infoRows = [
            ['Customer', $site->customer->name],
            ['Address', trim(implode("\n", array_filter([$site->address1, $site->address2, $site->address3,
              $site->city . ', ' . $site->state->state . ' ' . $site->zip])))],
            ['Servicing Office', optional($site->branchOffice)->name],
            ['Phone', $site->phone],
            ['Fax', $site->fax],
          ];
        @endphp
        <dl class="divide-y divide-base-300">
          @foreach ($infoRows as $row)
            <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
              <dt class="text-sm font-medium">{{ $row[0] }}</dt>
              <dd class="break-words text-sm text-base-content/70">
                @if ($row[1] === null || $row[1] === '')
                  <span class="text-base-content/40">None</span>
                @elseif ($row[0] === 'Customer')
                  <a href="{{ $site->customer->path() }}" class="ssi-link">{{ $row[1] }}</a>
                @elseif ($row[0] === 'Phone')
                  <a href="tel:{{ preg_replace('/[^0-9+]/', '', $row[1]) }}" class="ssi-link">{{ $row[1] }}</a>
                @else
                  {!! nl2br(e($row[1])) !!}
                @endif
              </dd>
            </div>
          @endforeach
          <div class="py-3">@include('partials.tw.meta', ['model' => $site])</div>
        </dl>
      </div>

      {{-- Notes --}}
      <div id="panel-notes" role="tabpanel" aria-labelledby="tab-notes" @if ($openTab !== 'notes') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $siteTabs['notes']])
          @can('Edit Site')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#updateSiteModal">
              @include('partials.icon', ['name' => 'edit']) Edit Notes
            </button>
          @endcan
        @endcomponent
        @if ($site->notes)
          <div class="text-sm leading-relaxed">{!! nl2br(e($site->notes)) !!}</div>
        @else
          <p class="text-sm text-base-content/60">No notes yet.</p>
        @endif
      </div>

      {{-- Systems --}}
      <div id="panel-systems" role="tabpanel" aria-labelledby="tab-systems" @if ($openTab !== 'systems') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $siteTabs['systems']])
          @can('Create System')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addSystemModal">
              @include('partials.icon', ['name' => 'plus']) Add System
            </button>
          @endcan
        @endcomponent
        <div class="table-wrap">
          <table class="table table-sm">
            <thead>
              <tr>
                <th>Name</th><th class="hidden sm:table-cell">Type</th><th class="text-center">Active</th>
                <th class="hidden text-center md:table-cell">Components</th><th>Last Test</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($site->systems as $system)
                <tr class="hover:bg-base-200/60">
                  <td><a href="{{ $system->path() }}" class="ssi-link font-medium">{{ $system->name }}</a></td>
                  <td class="hidden sm:table-cell">{{ $system->systemType->type }}</td>
                  <td class="text-center">
                    @if ($system->is_active)
                      <span class="text-success" title="Active">@include('partials.icon', ['name' => 'check-circle'])</span>
                    @else
                      <span class="text-base-content/40" title="Inactive">@include('partials.icon', ['name' => 'x-circle'])</span>
                    @endif
                  </td>
                  <td class="num hidden text-center md:table-cell">{{ $system->components->sum('pivot.quantity') }}</td>
                  <td class="whitespace-nowrap">{{ $system->getMostRecentTest() }}</td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-base-content/60">No systems yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      {{-- Work Orders: filters on top, table below --}}
      @if ($workOrders !== null)
        <div id="panel-workorders" role="tabpanel" aria-labelledby="tab-workorders" @if ($openTab !== 'workorders') hidden @endif>
          @component('partials.tw.sections.heading', ['tab' => $siteTabs['workorders']])
            @can('Create Work Order')
              <a href="/workorders/create?site={{ $site->id }}" class="btn btn-sm btn-primary">
                @include('partials.icon', ['name' => 'plus']) New Work Order
              </a>
            @endcan
          @endcomponent
          <div class="flex flex-col gap-4">
            @include('workorders.partials.filters', [
              'action' => $site->path(), 'hidden' => ['tab' => 'workorders'], 'plain' => true,
            ])
            <div id="site-workorders" data-live-region class="flex flex-col gap-4">
              @include('workorders.partials.table', ['plain' => true])
            </div>
          </div>
        </div>
      @endif

      {{-- Jobs: newest first; the Jobs page has filters and sorting --}}
      @if ($jobs !== null)
        <div id="panel-jobs" role="tabpanel" aria-labelledby="tab-jobs" @if ($openTab !== 'jobs') hidden @endif>
          @component('partials.tw.sections.heading', ['tab' => $siteTabs['jobs']])
            @if ($jobs->count())
              <a href="/jobs?customer={{ $site->customer_id }}&amp;site={{ $site->id }}&amp;status=any" class="btn btn-sm btn-ghost">Filter on the Jobs Page</a>
            @endif
            @can('Create Job')
              <a href="/jobs/create?site={{ $site->id }}" class="btn btn-sm btn-primary">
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
          @include('partials.tw.sections.heading', ['tab' => $siteTabs['contacts']])
          @include('contacts.partials.linked', ['contacts' => $contacts, 'linkTarget' => $site, 'plain' => true])
        </div>
      @endif

      {{-- Travel: Google Distance Matrix per branch office (cached a day in Site::travelCalculator) --}}
      <div id="panel-travel" role="tabpanel" aria-labelledby="tab-travel" @if ($openTab !== 'travel') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $siteTabs['travel']])
        <div class="table-wrap">
          <table class="table table-sm">
            <thead><tr><th>Branch Office</th><th>Distance</th><th>Drive Time</th></tr></thead>
            <tbody>
              @foreach ($branchOffices as $branchOffice)
                <tr>
                  <td>{{ $branchOffice->name }}</td>
                  <td class="num">
                    @php $distance = $site->travelCalculator($branchOffice->latitude, $branchOffice->longitude, 'distance'); @endphp
                    {{ $distance }}@if (is_numeric(str_replace(',', '', $distance))) mi @endif
                  </td>
                  <td class="num">{{ $site->travelCalculator($branchOffice->latitude, $branchOffice->longitude, 'duration') }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</main>

@can('Edit Site')
  @include('partials.tw.modals.edit_site')
@endcan
@can('Delete Site')
  @component('ui.confirm-delete', ['id' => 'deleteSiteModal', 'action' => '/sites/' . $site->id])
    You can't delete a site that still has systems.
  @endcomponent
@endcan
@can('Create System')
  @include('partials.tw.modals.add_system')
@endcan
@endsection

@push('scripts')
  @if ($workOrders !== null)
    <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
  @endif
  @include('partials.tw.sections.script', ['keepQueryFor' => 'workorders'])
@endpush
