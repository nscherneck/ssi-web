@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Systems Lookup')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('components.tw.page-header', ['title' => 'Systems', 'icon' => 'system'])
    <span class="text-sm text-base-content/60"><span id="systems-count" class="num">{{ count($systems) }}</span> shown</span>
  @endcomponent

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
    {{-- Filters. Sent to GET /api/systems as the old Vue filter did (public/js/systems-filter.js). --}}
    <details class="group rounded-box border border-base-300 bg-base-100 shadow-xs lg:sticky lg:top-20" open id="systems-filter-box">
      <summary class="flex cursor-pointer list-none items-center gap-2 px-4 py-3 font-semibold lg:pointer-events-none">
        @include('partials.icon', ['name' => 'search']) Filter
        <span class="ml-auto text-base-content/50 group-open:rotate-180 lg:hidden">@include('partials.icon', ['name' => 'caret'])</span>
      </summary>
      <form id="systems-filter" class="flex flex-col gap-3 border-t border-base-300 p-4" onsubmit="return false">
        @include('partials.tw.field', ['label' => 'Name', 'name' => 'name', 'placeholder' => 'Server Room Novec'])

        <fieldset class="flex flex-col gap-1">
          <legend class="text-sm font-medium">Component count</legend>
          <div class="grid grid-cols-2 gap-2">
            <input type="number" name="components_min" placeholder="min" class="input input-sm w-full" min="0">
            <input type="number" name="components_max" placeholder="max" class="input input-sm w-full" min="0">
          </div>
        </fieldset>
        <fieldset class="flex flex-col gap-1">
          <legend class="text-sm font-medium">Tested between</legend>
          <div class="grid grid-cols-2 gap-2">
            <input type="date" name="test_range_min" class="input input-sm w-full">
            <input type="date" name="test_range_max" class="input input-sm w-full">
          </div>
        </fieldset>
        <fieldset class="flex flex-col gap-1">
          <legend class="text-sm font-medium">Next test between</legend>
          <div class="grid grid-cols-2 gap-2">
            <input type="date" name="next_test_min" class="input input-sm w-full">
            <input type="date" name="next_test_max" class="input input-sm w-full">
          </div>
        </fieldset>

        @foreach ([
          ['branch_office', 'Servicing branch office', $branchOffices, 'name', [1, 2]],
          ['customer', 'Customer', $customers, 'name', []],
          ['type', 'System type', $systemTypes, 'type', []],
        ] as $multi)
          <label class="flex flex-col gap-1">
            <span class="text-sm font-medium">{{ $multi[1] }}</span>
            <select name="{{ $multi[0] }}" multiple size="4" class="w-full rounded-field border border-base-300 bg-base-100 p-1 text-sm">
              @foreach ($multi[2] as $option)
                <option value="{{ $option->id }}" @if (in_array($option->id, $multi[4])) selected @endif>{{ $option->{$multi[3]} }}</option>
              @endforeach
            </select>
          </label>
        @endforeach
        <label class="flex flex-col gap-1">
          <span class="text-sm font-medium">Panel model</span>
          <select name="panel" multiple size="4" class="w-full rounded-field border border-base-300 bg-base-100 p-1 text-sm">
            @foreach ($panels as $panel)
              <option value="{{ $panel->id }}">{{ $panel->manufacturer->name }} {{ $panel->description }}</option>
            @endforeach
          </select>
        </label>
        <p class="-mt-1 text-xs text-base-content/50">Ctrl/Cmd-click to pick more than one.</p>

        @foreach ([['active', 'Active', 'Inactive'], ['ssi_test_account', 'Tests by SSI', 'Tests by others'], ['ssi_install', 'Installed by SSI', 'Installed by others']] as $pair)
          <div class="flex flex-wrap gap-x-4 gap-y-1 border-t border-base-300 pt-3 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" class="checkbox checkbox-sm" name="{{ $pair[0] }}" value="1" checked> {{ $pair[1] }}</label>
            <label class="flex items-center gap-2"><input type="checkbox" class="checkbox checkbox-sm" name="{{ $pair[0] }}" value="0" checked> {{ $pair[2] }}</label>
          </div>
        @endforeach

        <button type="reset" class="btn btn-sm">Clear filters</button>
      </form>
    </details>

    @component('components.tw.card', ['flush' => true])
      <div class="table-wrap">
        <table class="table table-sm">
          <thead>
            <tr><th>System</th><th class="hidden sm:table-cell">Type</th><th>Next test</th><th class="hidden text-center md:table-cell">Components</th></tr>
          </thead>
          <tbody id="systems-rows"></tbody>
        </table>
      </div>
      <p id="systems-status" class="p-4 text-sm text-base-content/60" hidden></p>
    @endcomponent
  </div>
</main>

<script type="application/json" id="systems-data">{!! json_encode($systems, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection

@push('scripts')
  <script src="/js/systems-filter.js?v=1"></script>
@endpush
