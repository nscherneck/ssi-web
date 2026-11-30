@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Customers Lookup')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Customers',
    'subtitle' => $customers->count() . ' ' . \Illuminate\Support\Str::plural('customer', $customers->count()),
    'icon' => 'customer',
  ])
    @can('Create Customer')
      <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addCustomerModal">
        @include('partials.icon', ['name' => 'plus']) New Customer
      </button>
    @endcan
  @endcomponent

  <label class="input w-full sm:max-w-sm">
    @include('partials.icon', ['name' => 'search', 'iconClass' => 'opacity-50'])
    <input type="search" id="customer-filter" placeholder="Filter customers" autocomplete="off">
  </label>

  <div id="customer-cards" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    @foreach ($customers as $customer)
      <a href="{{ $customer->path() }}" data-name="{{ strtolower($customer->name) }}"
         class="group flex items-center gap-3 rounded-box border border-base-300 bg-base-100 p-4 shadow-xs transition-colors hover:border-info/60">
        <span class="grid h-10 w-10 flex-none place-items-center rounded-lg bg-info/10 text-info">
          @include('partials.icon', ['name' => 'customer', 'iconSize' => 20])
        </span>
        <span class="min-w-0 flex-1">
          <span class="block truncate font-semibold">{{ $customer->name }}</span>
          <span class="mt-0.5 block text-xs text-base-content/60">
            <span class="num">{{ $customer->sites_count }}</span> {{ \Illuminate\Support\Str::plural('site', $customer->sites_count) }}
            &middot;
            <span class="num">{{ $customer->systems_count }}</span> {{ \Illuminate\Support\Str::plural('system', $customer->systems_count) }}
          </span>
        </span>
        @include('partials.icon', ['name' => 'chevron-right', 'iconClass' => 'text-base-content/40'])
      </a>
    @endforeach
  </div>
  <p id="customer-none" class="text-sm text-base-content/60" hidden>No customers match that filter.</p>
</main>

@can('Create Customer')
  @include('partials.tw.modals.add_customer')
@endcan
@endsection

@push('scripts')
<script>
  (function () {
    var input = document.getElementById('customer-filter');
    var cards = document.querySelectorAll('#customer-cards > a');
    var none = document.getElementById('customer-none');
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase(), shown = 0;
      for (var i = 0; i < cards.length; i++) {
        var match = !q || cards[i].getAttribute('data-name').indexOf(q) !== -1;
        cards[i].hidden = !match;
        if (match) { shown++; }
      }
      none.hidden = shown > 0;
    });
  })();
</script>
@endpush
