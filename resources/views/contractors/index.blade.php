@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Contractors')

@section('content')
@php
  // [sort key, label, first-click direction, th class]
  $columns = [
      ['number', 'ID', 'asc', ''],
      ['name', 'Contractor', 'asc', ''],
      ['location', 'Location', 'asc', 'hidden sm:table-cell'],
  ];
  $filtering = count(array_filter(request()->only(['q', 'state'])));
@endphp
<main class="page">
  @include('partials.tw.flash')

  <div id="contractors-header" data-live-region>
  @component('ui.page-header', [
    'title' => 'Contractors',
    'subtitle' => ($filtering ? number_format($contractors->total()) . ' of ' : '') . number_format($total) . ' ' . \Illuminate\Support\Str::plural('contractor', $total),
    'icon' => 'contractor',
  ])
    @can('Create Contractor')
      <a href="/contractors/create" class="btn btn-sm btn-primary">@include('partials.icon', ['name' => 'plus']) New Contractor</a>
    @endcan
  @endcomponent
  </div>

  <form id="contractors-filters" action="/contractors" method="GET" data-live-filter
        class="grid grid-cols-1 gap-3 rounded-box border border-base-300 bg-base-100 p-4 shadow-xs sm:grid-cols-3 sm:items-end">
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Search</span>
      <input type="search" name="q" value="{{ request('q') }}" placeholder="ID, name, city, phone, email..." class="input input-sm w-full" autocomplete="off">
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">State</span>
      <select name="state" class="select select-sm w-full">
        <option value="">Any state</option>
        @foreach ($states as $ctState)
          <option value="{{ $ctState->id }}" @selected((string) request('state') === (string) $ctState->id)>{{ $ctState->state }}</option>
        @endforeach
      </select>
    </label>
    <div class="flex gap-2">
      <input type="hidden" name="sort" value="{{ $sort }}" data-default="name">
      <input type="hidden" name="dir" value="{{ $dir }}" data-default="asc">
      <noscript><button type="submit" class="btn btn-sm btn-primary">Filter</button></noscript>
      <a href="/contractors" class="btn btn-sm btn-ghost" data-live-clear>Clear Filters</a>
    </div>
  </form>

  <div id="contractors-results" data-live-region class="flex flex-col gap-6">
    @component('ui.card', ['flush' => true])
      @if ($contractors->count())
        <div class="table-wrap">
          <table class="table table-sm">
            <thead>
              <tr>
                @foreach ($columns as $col)
                  @include('partials.tw.sort-th', ['sortKey' => $col[0], 'sortLabel' => $col[1], 'sortFirst' => $col[2], 'sortClass' => $col[3]])
                @endforeach
                <th class="hidden md:table-cell">Phone</th>
                <th class="hidden lg:table-cell">Email</th>
                @include('partials.tw.sort-th', ['sortKey' => 'contacts', 'sortLabel' => 'Contacts', 'sortFirst' => 'desc', 'sortClass' => 'text-right'])
                @include('partials.tw.sort-th', ['sortKey' => 'jobs', 'sortLabel' => 'Jobs', 'sortFirst' => 'desc', 'sortClass' => 'text-right'])
              </tr>
            </thead>
            <tbody>
              @foreach ($contractors as $contractor)
                <tr class="hover:bg-base-200/60">
                  <td class="num whitespace-nowrap"><a href="{{ $contractor->path() }}" class="ssi-link">{{ $contractor->number }}</a></td>
                  <td class="min-w-48"><a href="{{ $contractor->path() }}" class="ssi-link font-semibold">{{ $contractor->name }}</a></td>
                  <td class="hidden whitespace-nowrap text-base-content/70 sm:table-cell">{{ $contractor->location() }}</td>
                  <td class="hidden whitespace-nowrap md:table-cell">{{ $contractor->phone }}</td>
                  <td class="hidden lg:table-cell">
                    @if ($contractor->email)<a href="mailto:{{ $contractor->email }}" class="ssi-link">{{ $contractor->email }}</a>@endif
                  </td>
                  <td class="num pr-7 text-right">{{ $contractor->contacts_count }}</td>
                  <td class="num pr-7 text-right">{{ $contractor->jobs_count }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <p class="p-4 text-sm text-base-content/60">{{ $filtering ? 'No contractors match these filters.' : 'No contractors yet.' }}</p>
      @endif
    @endcomponent
    @include('partials.tw.pager', ['paginator' => $contractors])
  </div>
</main>
@endsection

@push('scripts')
  <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
@endpush
