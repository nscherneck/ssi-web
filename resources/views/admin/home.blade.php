@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Admin')

{{-- Admin shell. Admin pages extend this and fill 'admin-title' and 'admin-content';
     this page on its own is the Admin Dashboard. --}}
@php
  $adminLinks = [
    'People' => [
      ['Users', '/admin/users'],
      ['Roles', '/admin/roles'],
      ['Permissions', '/admin/permissions'],
    ],
    'Setup' => [
      ['Branch Offices', '/admin/branchoffices'],
      ['Job Categories', '/admin/jobcategories'],
      ['Job Document Categories', '/admin/jobdocumentcategories'],
      ['Job Statuses', '/admin/jobstatuses'],
      ['Design Statuses', '/admin/designstatuses'],
      ['Fire Permit Statuses', '/admin/firepermitstatuses'],
      ['Electrical Permit Statuses', '/admin/electricalpermitstatuses'],
      ['System Types', '/admin/systemtypes'],
    ],
  ];
  $current = '/' . trim(request()->path(), '/');
@endphp

@section('content')
<main class="page">
  @include('partials.tw.flash')

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[13rem_minmax(0,1fr)]">
    <nav aria-label="Admin" class="lg:sticky lg:top-20">
      <a href="/admin" class="mb-2 flex items-center gap-2 text-sm font-semibold {{ $current === '/admin' ? 'text-primary' : '' }}">
        @include('partials.icon', ['name' => 'shield']) Admin
      </a>
      <div class="-mx-4 flex gap-1 overflow-x-auto px-4 pb-1 lg:mx-0 lg:flex-col lg:gap-4 lg:overflow-visible lg:px-0">
        @foreach ($adminLinks as $group => $links)
          <div class="contents lg:block">
            <div class="hidden px-3 pb-1 text-xs font-semibold uppercase tracking-wider text-base-content/50 lg:block">{{ $group }}</div>
            @foreach ($links as $link)
              @php $active = strpos($current, $link[1]) === 0; @endphp
              <a href="{{ $link[1] }}"
                 class="block whitespace-nowrap rounded-field px-3 py-1.5 text-sm {{ $active ? 'bg-primary/10 font-semibold text-primary' : 'hover:bg-base-300/60' }}">{{ $link[0] }}</a>
            @endforeach
          </div>
        @endforeach
      </div>
    </nav>

    <div class="flex min-w-0 flex-col gap-6">
      <h1 class="text-2xl font-semibold tracking-tight">
        @section('admin-title')
          Admin Dashboard
        @show
      </h1>

      @section('admin-content')
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
          <button type="button" data-toggle="modal" data-target="#addCustomerModal"
                  class="flex items-center gap-3 rounded-box border border-base-300 bg-base-100 px-4 py-3 text-left shadow-xs hover:border-primary/50">
            <span class="grid h-10 w-10 place-items-center rounded-lg bg-info/10 text-info">@include('partials.icon', ['name' => 'customer'])</span>
            <span class="font-medium">New Customer</span>
          </button>
          @can('Edit Manufacturer')
          <button type="button" data-toggle="modal" data-target="#addManufacturerModal"
                  class="flex items-center gap-3 rounded-box border border-base-300 bg-base-100 px-4 py-3 text-left shadow-xs hover:border-primary/50">
            <span class="grid h-10 w-10 place-items-center rounded-lg bg-info/10 text-info">@include('partials.icon', ['name' => 'manufacturer'])</span>
            <span class="font-medium">New Manufacturer</span>
          </button>
          @endcan
          @foreach ($adminLinks as $group => $links)
            @foreach ($links as $link)
              <a href="{{ $link[1] }}" class="flex items-center gap-3 rounded-box border border-base-300 bg-base-100 px-4 py-3 shadow-xs hover:border-primary/50">
                <span class="grid h-10 w-10 place-items-center rounded-lg bg-base-200 text-base-content/70">@include('partials.icon', ['name' => 'shield'])</span>
                <span class="font-medium">{{ $link[0] }}</span>
              </a>
            @endforeach
          @endforeach
        </div>
        {{-- Blade still runs this default block when a child page replaces it, and only the
             dashboard's controller passes $states, so guard the dialogs that need it. --}}
        @if (isset($states))
          @include('partials.tw.modals.add_customer')
          @include('partials.tw.modals.add_manufacturer')
        @endif
      @show
    </div>
  </div>
</main>
@endsection
