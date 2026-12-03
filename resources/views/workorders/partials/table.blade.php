{{-- Sortable work order table. Needs $workOrders (paginator), $sort, $dir.
     Optional $showCustomer (true on the all Work Orders page), $plain (no card or border, for tabbed panels). Sorting links come from
     partials.tw.sort-th, so they keep the current filters. The last column is a Directions button to the
     work order's site (coordinates when the site has them, else its address). --}}
@php
  // [sort key, label, first-click direction, th class]
  $woColumns = [['number', 'ID', 'desc', '']];
  if (!empty($showCustomer)) { $woColumns[] = ['customer', 'Customer', 'asc', '']; }
  $woColumns = array_merge($woColumns, [
      ['site', 'Site', 'asc', ''],
      ['system', 'System', 'asc', 'hidden md:table-cell'],
      ['category', 'Category', 'asc', 'hidden sm:table-cell'],
      ['status', 'Status', 'asc', ''],
  ]);
@endphp
@if (!empty($plain))
<div>
@else
@component('ui.card', ['flush' => true])
@endif
  @if ($workOrders->count())
    <div class="table-wrap">
      <table class="table table-sm">
        <thead>
          <tr>
            @foreach ($woColumns as $woCol)
              @include('partials.tw.sort-th', ['sortKey' => $woCol[0], 'sortLabel' => $woCol[1], 'sortFirst' => $woCol[2], 'sortClass' => $woCol[3]])
            @endforeach
            <th class="hidden lg:table-cell">Scope</th>
            <th><span class="sr-only">Directions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($workOrders as $wo)
            <tr class="hover:bg-base-200/60">
              <td class="whitespace-nowrap"><a href="{{ $wo->path() }}" class="ssi-link num font-semibold">{{ $wo->number }}</a></td>
              @if (!empty($showCustomer))
                <td class="min-w-32">
                  @if ($wo->customer)<a href="{{ $wo->customer->path() }}" class="ssi-link">{{ $wo->customer->name }}</a>@endif
                </td>
              @endif
              <td class="min-w-32">
                @if ($wo->site)<a href="{{ $wo->site->path() }}" class="ssi-link">{{ $wo->site->name }}</a>@endif
              </td>
              <td class="hidden min-w-32 md:table-cell">
                @if ($wo->system)<a href="{{ $wo->system->path() }}" class="ssi-link">{{ $wo->system->name }}</a>@endif
              </td>
              <td class="hidden whitespace-nowrap sm:table-cell">{{ $wo->category }}</td>
              <td><span class="badge badge-soft badge-sm whitespace-nowrap {{ \App\WorkOrder::statusBadge($wo->status) }}">{{ $wo->status }}</span></td>
              <td class="hidden max-w-80 text-base-content/70 lg:table-cell" title="{{ $wo->shortScope(500) }}">{{ $wo->shortScope(70) }}</td>
              <td class="text-right">
                @if ($wo->site)
                  @include('partials.tw.directions-link', [
                    'lat' => $wo->site->lat, 'lon' => $wo->site->lon,
                    'address' => trim(implode(', ', array_filter([$wo->site->address1, $wo->site->city, optional($wo->site->state)->abbreviated])) . ' ' . $wo->site->zip),
                    'linkClass' => 'btn btn-xs whitespace-nowrap',
                  ])
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <p class="p-4 text-sm text-base-content/60">
      {{ count(array_filter(request()->only(['q', 'status', 'category', 'site', 'customer', 'warranty', 'billed', 'paid']))) ? 'No work orders match these filters.' : 'No work orders yet.' }}
    </p>
  @endif
@if (!empty($plain))
</div>
@else
@endcomponent
@endif

@include('partials.tw.pager', ['paginator' => $workOrders])
