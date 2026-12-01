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

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
    <div class="flex min-w-0 flex-col gap-6">
      @component('ui.card', ['title' => 'Site Info', 'icon' => 'tag'])
        <address class="text-sm not-italic leading-relaxed">
          {{ $site->address1 }}<br>
          @if ($site->address2) {{ $site->address2 }}<br> @endif
          @if ($site->address3) {{ $site->address3 }}<br> @endif
          {{ $site->city }}, {{ $site->state->state }} {{ $site->zip }}
        </address>
        <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 border-t border-base-300 pt-3 text-sm">
          <dt class="text-base-content/60">Servicing office</dt><dd>{{ $site->branchOffice->name }}</dd>
          @if ($site->phone) <dt class="text-base-content/60">Phone</dt><dd>{{ $site->phone }}</dd> @endif
        </dl>
        <div class="mt-3 border-t border-base-300 pt-3">@include('partials.tw.meta', ['model' => $site])</div>
      @endcomponent

      @component('ui.card', ['title' => 'Travel', 'icon' => 'car', 'flush' => true])
        <div class="table-wrap">
          <table class="table table-sm">
            <thead><tr><th>Branch office</th><th>Distance</th><th>Drive time</th></tr></thead>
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
      @endcomponent

      @include('partials.tw.notes', ['model' => $site])
    </div>

    <div class="flex min-w-0 flex-col gap-6">
      <script> var myLatLng = {lat: {{ $site->lat }}, lng: {{ $site->lon }}}; </script>
      @include('partials.sites_map')

      @component('ui.card', ['title' => 'Systems', 'icon' => 'system', 'count' => $site->systems()->count(), 'flush' => true])
        @slot('actions')
          @can('Create System')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addSystemModal">
              @include('partials.icon', ['name' => 'plus']) Add System
            </button>
          @endcan
        @endslot
        <div class="table-wrap">
          <table class="table table-sm">
            <thead>
              <tr>
                <th>Name</th><th class="hidden sm:table-cell">Type</th><th class="text-center">Active</th>
                <th class="hidden text-center md:table-cell">Components</th><th>Last test</th>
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
      @endcomponent

      @if ($contacts !== null)
        @component('ui.card', ['title' => 'Contacts', 'icon' => 'contact', 'count' => $contacts->count(), 'id' => 'contacts'])
          @include('contacts.partials.linked', ['contacts' => $contacts, 'linkTarget' => $site])
        @endcomponent
      @endif
    </div>
  </div>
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
