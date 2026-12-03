@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Contacts')

@section('content')
@php
  $filtering = count(array_filter(request()->only(['q', 'link'])));
  $ciLinks = ['contractor' => 'Contractors', 'customer' => 'Customers', 'site' => 'Sites', 'workorder' => 'Work Orders'];
@endphp
<main class="page">
  @include('partials.tw.flash')

  <div id="contacts-header" data-live-region>
  @component('ui.page-header', [
    'title' => 'Contacts',
    'subtitle' => ($filtering ? number_format($contacts->total()) . ' of ' : '') . number_format($total) . ' ' . \Illuminate\Support\Str::plural('contact', $total),
    'icon' => 'contact',
  ])
    @can('Create Contact')
      <a href="/contacts/create" class="btn btn-sm btn-primary">@include('partials.icon', ['name' => 'plus']) New Contact</a>
    @endcan
  @endcomponent
  </div>

  <form id="contacts-filters" action="/contacts" method="GET" data-live-filter
        class="grid grid-cols-1 gap-3 rounded-box border border-base-300 bg-base-100 p-4 shadow-xs sm:grid-cols-3 sm:items-end">
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Search</span>
      <input type="search" name="q" value="{{ request('q') }}" placeholder="ID, name, city, phone, email..." class="input input-sm w-full" autocomplete="off">
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Belongs To</span>
      <select name="link" class="select select-sm w-full">
        <option value="">Anything</option>
        @foreach ($ciLinks as $ciKey => $ciLabel)
          <option value="{{ $ciKey }}" @selected(request('link') === $ciKey)>{{ $ciLabel }}</option>
        @endforeach
        <option value="none" @selected(request('link') === 'none')>Nothing yet</option>
      </select>
    </label>
    <div class="flex gap-2">
      <input type="hidden" name="sort" value="{{ $sort }}">
      <input type="hidden" name="dir" value="{{ $dir }}">
      <noscript><button type="submit" class="btn btn-sm btn-primary">Filter</button></noscript>
      <a href="/contacts" class="btn btn-sm btn-ghost" data-live-clear>Clear Filters</a>
    </div>
  </form>

  <div id="contacts-results" data-live-region class="flex flex-col gap-6">
    @component('ui.card', ['flush' => true])
      @if ($contacts->count())
        <div class="table-wrap">
          <table class="table table-sm">
            <thead>
              <tr>
                @include('partials.tw.sort-th', ['sortKey' => 'number', 'sortLabel' => 'ID', 'sortFirst' => 'asc'])
                @include('partials.tw.sort-th', ['sortKey' => 'name', 'sortLabel' => 'Name', 'sortFirst' => 'asc'])
                <th class="hidden md:table-cell">Phone</th>
                @include('partials.tw.sort-th', ['sortKey' => 'email', 'sortLabel' => 'Email', 'sortFirst' => 'asc', 'sortClass' => 'hidden lg:table-cell'])
                @include('partials.tw.sort-th', ['sortKey' => 'location', 'sortLabel' => 'Location', 'sortFirst' => 'asc', 'sortClass' => 'hidden sm:table-cell'])
                <th class="hidden sm:table-cell">Belongs To</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($contacts as $contact)
                @php
                  $ciCounts = array_filter([
                    'Contractor' => $contact->contractors_count, 'Customer' => $contact->customers_count,
                    'Site' => $contact->sites_count, 'Work Order' => $contact->work_orders_count,
                  ]);
                @endphp
                <tr class="hover:bg-base-200/60">
                  <td class="num whitespace-nowrap"><a href="{{ $contact->path() }}" class="ssi-link">{{ $contact->number }}</a></td>
                  <td class="min-w-40"><a href="{{ $contact->path() }}" class="ssi-link font-semibold">{{ $contact->sort_name }}</a>@if ($contact->title)<div class="text-xs text-base-content/60">{{ $contact->title }}</div>@endif</td>
                  <td class="hidden whitespace-nowrap md:table-cell">{{ $contact->mobile_phone ?: $contact->office_phone }}</td>
                  <td class="hidden lg:table-cell">
                    @if ($contact->email1)<a href="mailto:{{ $contact->email1 }}" class="ssi-link">{{ $contact->email1 }}</a>@endif
                  </td>
                  <td class="hidden whitespace-nowrap text-base-content/70 sm:table-cell">{{ $contact->location() }}</td>
                  <td class="hidden sm:table-cell">
                    <div class="flex flex-wrap gap-1">
                      @foreach ($ciCounts as $ciLabel => $ciCount)
                        <span class="badge badge-ghost badge-sm whitespace-nowrap">{{ $ciCount }} {{ \Illuminate\Support\Str::plural($ciLabel, $ciCount) }}</span>
                      @endforeach
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <p class="p-4 text-sm text-base-content/60">{{ $filtering ? 'No contacts match these filters.' : 'No contacts yet.' }}</p>
      @endif
    @endcomponent
    @include('partials.tw.pager', ['paginator' => $contacts])
  </div>
</main>
@endsection

@push('scripts')
  <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
@endpush
