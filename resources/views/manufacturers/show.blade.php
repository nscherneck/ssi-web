@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Manufacturer')

@section('content')
@php
  $m = $manufacturer;
  $cityLine = trim(($m->city ? $m->city . ', ' : '') . ($m->state_id && $m->state ? $m->state->abbreviated : '') . ' ' . $m->zip);
@endphp
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => $m->name,
    'subtitle' => $components->count() . ' ' . $m->pluralized_component,
    'icon' => 'manufacturer',
    'crumbs' => ['Manufacturers' => '/manufacturers', $m->name => null],
  ])
    @include('partials.tw.pin-button', ['item' => $m, 'type' => 'manufacturer'])
    <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#updateManufacturerModal"
            @cannot('Edit Manufacturer') disabled @endcannot>
      @include('partials.icon', ['name' => 'edit']) Edit
    </button>
  @endcomponent

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,3fr)]">
    <div class="flex min-w-0 flex-col gap-6">
      @component('ui.card', ['title' => 'Contact', 'icon' => 'tag'])
        @if ($m->address1 || $m->address2 || $cityLine)
          <address class="text-sm not-italic leading-relaxed">
            @if ($m->address1){{ $m->address1 }}<br>@endif
            @if ($m->address2){{ $m->address2 }}<br>@endif
            {{ $cityLine }}
          </address>
        @endif
        <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
          @if ($m->phone)
            <dt class="text-base-content/60">Phone</dt><dd><a href="tel:{{ $m->phone }}" class="ssi-link">{{ $m->phone }}</a></dd>
          @endif
          @if ($m->fax)
            <dt class="text-base-content/60">Fax</dt><dd>{{ $m->fax }}</dd>
          @endif
          @if ($m->web)
            <dt class="text-base-content/60">Website</dt><dd class="min-w-0 truncate"><a href="{{ $m->web }}" target="_blank" rel="noopener" class="ssi-link">{{ $m->abbreviated_web }}</a></dd>
          @endif
          @if ($m->distributor_login)
            <dt class="text-base-content/60">Distributor</dt><dd class="min-w-0 truncate"><a href="{{ $m->distributor_login }}" target="_blank" rel="noopener" class="ssi-link">{{ $m->distributor_login }}</a></dd>
          @endif
          @if ($m->email)
            <dt class="text-base-content/60">Email</dt><dd class="min-w-0 truncate"><a href="mailto:{{ $m->email }}" class="ssi-link">{{ $m->email }}</a></dd>
          @endif
        </dl>
        <div class="mt-3 border-t border-base-300 pt-3">@include('partials.tw.meta', ['model' => $m])</div>
      @endcomponent

      @include('partials.tw.notes', ['model' => $m])
    </div>

    <div class="flex min-w-0 flex-col gap-6">
      @component('ui.card', ['title' => 'Components', 'icon' => 'component', 'count' => $components->count(), 'flush' => true])
        @slot('actions')
          @can('Create Component')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#createComponentModal">
              @include('partials.icon', ['name' => 'plus']) New Component
            </button>
          @endcan
        @endslot
        @if ($components->count())
          <div class="table-wrap">
            <table class="table table-sm">
              <thead>
                <tr>
                  <th><a href="/manufacturer/{{ $m->id }}?sort=model" class="ssi-link">Model</a></th>
                  <th>Description</th>
                  <th><a href="/manufacturer/{{ $m->id }}?sort=component_category_id" class="ssi-link">Category</a></th>
                </tr>
              </thead>
              <tbody>
                @foreach ($components as $component)
                  <tr class="hover:bg-base-200/60">
                    <td class="whitespace-nowrap font-medium">
                      <a href="{{ $component->path() }}" class="ssi-link">{{ $component->model }}</a>
                      @if ($component->discontinued === 1)
                        <span class="badge badge-soft badge-error badge-xs ml-1">Obsolete</span>
                      @endif
                    </td>
                    <td class="min-w-60">{{ $component->formatted_description }}</td>
                    <td class="whitespace-nowrap text-base-content/70">{{ $component->componentCategory->name }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <p class="p-4 text-sm text-base-content/60">No components yet.</p>
        @endif
      @endcomponent
    </div>
  </div>
</main>

@can('Edit Manufacturer')
  @include('partials.tw.modals.edit_manufacturer')
@endcan
@can('Create Component')
  @include('components.create')
@endcan
@endsection
