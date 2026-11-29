@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Manufacturers')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Manufacturers',
    'subtitle' => $manufacturers->count() . ' manufacturers',
    'icon' => 'manufacturer',
  ])
    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addManufacturerModal">
      @include('partials.icon', ['name' => 'plus']) New Manufacturer
    </button>
  @endcomponent

  <label class="input w-full sm:max-w-sm">
    @include('partials.icon', ['name' => 'search'])
    <input type="search" id="manufacturer-filter" placeholder="Filter manufacturers" autocomplete="off">
  </label>

  <div id="manufacturer-list" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($manufacturers as $manufacturer)
      @php $count = $manufacturer->components->count(); @endphp
      <a href="/manufacturer/{{ $manufacturer->id }}" data-name="{{ strtolower($manufacturer->name) }}"
         class="flex items-center gap-3 rounded-box border border-base-300 bg-base-100 px-4 py-3 shadow-xs transition hover:border-primary/50 hover:shadow-sm">
        <span class="grid h-10 w-10 flex-none place-items-center rounded-lg bg-info/10 text-info">
          @include('partials.icon', ['name' => 'manufacturer'])
        </span>
        <span class="min-w-0 flex-1 truncate font-medium">{{ $manufacturer->name }}</span>
        <span class="text-right leading-tight">
          <span class="num block text-lg font-semibold">{{ $count }}</span>
          <span class="block text-xs text-base-content/60">{{ $manufacturer->pluralized_component }}</span>
        </span>
      </a>
    @endforeach
  </div>
  <p id="manufacturer-empty" class="hidden text-sm text-base-content/60">No manufacturers match.</p>
</main>

@include('partials.tw.modals.add_manufacturer')
@endsection

@push('scripts')
<script>
(function () {
  var box = document.getElementById('manufacturer-filter');
  var cards = document.querySelectorAll('#manufacturer-list > a');
  var empty = document.getElementById('manufacturer-empty');
  box.addEventListener('input', function () {
    var q = box.value.trim().toLowerCase(), shown = 0;
    cards.forEach(function (c) {
      var match = !q || c.getAttribute('data-name').indexOf(q) !== -1;
      c.classList.toggle('hidden', !match);
      if (match) shown++;
    });
    empty.classList.toggle('hidden', shown > 0);
  });
})();
</script>
@endpush
