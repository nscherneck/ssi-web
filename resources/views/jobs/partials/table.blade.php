{{-- Job table. Needs $jobs (paginator or collection). Optional: $showCustomer, $showContractor (default
     true), $plain (bordered table, no card), $sortable (sort links from partials.tw.sort-th; needs
     $sort and $dir), $emptyText. --}}
@php
  $jbShowContractor = $showContractor ?? true;
  // [sort key, label, first-click direction, th class]
  $jbColumns = [['job_number', 'Job Number', 'asc', '']];
  if (!empty($showCustomer)) { $jbColumns[] = ['customer', 'Customer', 'asc', '']; }
  $jbColumns[] = ['site', 'Site', 'asc', ''];
  if ($jbShowContractor) { $jbColumns[] = ['contractor', 'Contractor', 'asc', 'hidden md:table-cell']; }
  $jbColumns[] = [null, 'Categories', null, 'hidden lg:table-cell'];
  $jbColumns[] = ['status', 'Status', 'asc', ''];
@endphp
@if (!empty($plain))
<div class="overflow-hidden rounded-box border border-base-300">
@else
@component('ui.card', ['flush' => true])
@endif
  @if (count($jobs))
    <div class="table-wrap">
      <table class="table table-sm">
        <thead>
          <tr>
            @foreach ($jbColumns as $jbCol)
              @if (!empty($sortable) && $jbCol[0])
                @include('partials.tw.sort-th', ['sortKey' => $jbCol[0], 'sortLabel' => $jbCol[1], 'sortFirst' => $jbCol[2], 'sortClass' => $jbCol[3]])
              @else
                <th class="{{ $jbCol[3] }}">{{ $jbCol[1] }}</th>
              @endif
            @endforeach
            <th class="hidden xl:table-cell">Scope</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($jobs as $jb)
            <tr class="hover:bg-base-200/60">
              <td class="whitespace-nowrap"><a href="{{ $jb->path() }}" class="ssi-link font-semibold">{{ $jb->job_number }}</a></td>
              @if (!empty($showCustomer))
                <td class="min-w-32">
                  @if ($jb->customer)<a href="{{ $jb->customer->path() }}" class="ssi-link">{{ $jb->customer->name }}</a>@endif
                </td>
              @endif
              <td class="min-w-32">
                @if ($jb->site)<a href="{{ $jb->site->path() }}" class="ssi-link">{{ $jb->site->name }}</a>@endif
              </td>
              @if ($jbShowContractor)
                <td class="hidden min-w-32 md:table-cell">
                  @if ($jb->contractor)<a href="{{ $jb->contractor->path() }}" class="ssi-link">{{ $jb->contractor->name }}</a>@endif
                </td>
              @endif
              <td class="hidden lg:table-cell">
                <div class="flex flex-wrap gap-1">
                  @foreach ($jb->categories as $jbCategory)
                    <span class="badge badge-ghost badge-sm whitespace-nowrap">{{ $jbCategory->name }}</span>
                  @endforeach
                </div>
              </td>
              <td><span class="badge badge-soft badge-sm whitespace-nowrap {{ \App\Job::statusBadge($jb->status) }}">{{ $jb->status }}</span></td>
              <td class="hidden max-w-72 text-base-content/70 xl:table-cell" title="{{ $jb->shortScope(500) }}">{{ $jb->shortScope(60) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <p class="p-4 text-sm text-base-content/60">{{ $emptyText ?? 'No jobs yet.' }}</p>
  @endif
@if (!empty($plain))
</div>
@else
@endcomponent
@endif

@if ($jobs instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
  @include('partials.tw.pager', ['paginator' => $jobs])
@endif
