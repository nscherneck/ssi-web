@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Customer Record')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('components.tw.page-header', [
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
      @component('components.tw.card', ['title' => 'Customer Info', 'icon' => 'tag'])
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

      @component('components.tw.card', ['title' => 'Sites', 'icon' => 'site', 'count' => $customer->sites_count, 'flush' => true])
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
    </div>
  </div>
</main>

@can('Edit Customer', $customer)
  @include('partials.tw.modals.edit_customer')
@endcan
@can('Delete Customer', $customer)
  @component('components.tw.confirm-delete', ['id' => 'deleteCustomerModal', 'action' => '/customers/' . $customer->id])
    You can't delete a customer that still has sites.
  @endcomponent
@endcan
@can('Create Site')
  @include('partials.tw.modals.add_site')
@endcan
@endsection
