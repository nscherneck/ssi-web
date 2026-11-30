@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Sites Lookup')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Sites',
    'subtitle' => $sites->count() . ' ' . \Illuminate\Support\Str::plural('site', $sites->count()),
    'icon' => 'site',
  ])
  @endcomponent

  @include('partials.sites_index_map')

  <label class="input w-full sm:max-w-sm">
    @include('partials.icon', ['name' => 'search', 'iconClass' => 'opacity-50'])
    <input type="search" id="site-filter" placeholder="Filter by customer, site or city" autocomplete="off">
  </label>

  @component('ui.card', ['flush' => true])
    <div class="table-wrap">
      <table class="table table-sm">
        <thead>
          <tr>
            <th>Customer</th><th>Site</th><th class="hidden md:table-cell">Address</th><th>City</th>
            <th>State</th><th class="hidden sm:table-cell">Zip</th><th class="text-center">Systems</th>
          </tr>
        </thead>
        <tbody id="site-rows">
          @foreach ($sites as $site)
            <tr class="hover:bg-base-200/60" data-index="{{ $loop->index }}"
                data-search="{{ strtolower($site->customer->name . ' ' . $site->name . ' ' . $site->city) }}">
              <td><a href="{{ $site->customer->path() }}" class="ssi-link">{{ $site->customer->name }}</a></td>
              <td><a href="{{ $site->path() }}" class="ssi-link font-medium">{{ $site->name }}</a></td>
              <td class="hidden md:table-cell">{{ $site->address1 }}</td>
              <td>{{ $site->city }}</td>
              <td>{{ $site->state->abbreviated }}</td>
              <td class="hidden sm:table-cell">{{ $site->zip }}</td>
              <td class="num text-center">{{ $site->systems_count }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endcomponent
</main>
@endsection

@push('scripts')
<script>
  (function () {
    var input = document.getElementById('site-filter');
    var rows = document.querySelectorAll('#site-rows > tr');
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      for (var i = 0; i < rows.length; i++) {
        rows[i].hidden = q && rows[i].getAttribute('data-search').indexOf(q) === -1;
      }
      // The map (partials.sites_index_map) shows only the matching sites and fits to them.
      document.dispatchEvent(new CustomEvent('sites:filtered'));
    });
  })();
</script>
@endpush
