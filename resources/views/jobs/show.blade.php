@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Job ' . $job->job_number)

@section('content')
@php
  $jbCustomer = $job->customer;
  $jbSite = $job->site;
  $jbCrumbs = ['Jobs' => '/jobs'];
  if ($jbCustomer) { $jbCrumbs[$jbCustomer->name] = $jbCustomer->path() . '?tab=jobs'; }
  $jbCrumbs[$job->job_number] = null;
  $jbNone = '<span class="text-base-content/50">None</span>';
  $jbTabs = [
    'details' => ['Details', 'tag', null, 'Customer, site, scope, contractor, categories, design and permits.'],
    'documents' => ['Documents', 'folder', $documents->count(), 'Bids, permits, submittals and other job files.'],
    'history' => ['History', 'calendar', $history->count(), 'When it was created and each status change.'],
  ];
  // Document filter choices: only categories used on this job, plus "No category" when needed.
  $jdUsed = $documents->pluck('category')->filter()->unique('id')->sortBy('name');
  $jdHasUncategorized = $documents->contains(function ($d) { return ! $d->category; });
  $bdDate = function ($at) { return $at->copy()->setTimezone('America/Los_Angeles')->format('M j, Y g:i a'); };
  $jbTab = request('tab') === 'bids' ? 'documents' : request('tab'); // old Bid Documents links
  $openTab = isset($jbTabs[$jbTab]) ? $jbTab : 'details';
  $jbRows = [
    ['Job Number', '<span class="font-semibold text-base-content">' . e($job->job_number) . '</span>'],
    ['Customer', $jbCustomer ? '<a href="' . e($jbCustomer->path()) . '" class="ssi-link">' . e($jbCustomer->name) . '</a>' : ''],
    ['Site', $jbSite
      ? '<a href="' . e($jbSite->path()) . '" class="ssi-link">' . e($jbSite->name) . '</a><div class="text-xs text-base-content/60">'
        . e($jbSite->address1) . ', ' . e($jbSite->city) . '</div>'
      : ''],
    ['System', $job->system ? '<a href="' . e($job->system->path()) . '" class="ssi-link">' . e($job->system->name) . '</a>' : $jbNone],
    ['Scope', trim((string) $job->scope) !== ''
      ? '<div class="whitespace-normal text-base-content">' . view('partials.tw.markdown', ['text' => $job->scope])->render() . '</div>'
      : $jbNone],
    ['Contractor', $job->contractor ? '<a href="' . e($job->contractor->path()) . '" class="ssi-link">' . e($job->contractor->name) . '</a>' : $jbNone],
    ['Categories', $job->categories->count()
      ? $job->categories->map(function ($c) { return '<span class="badge badge-ghost badge-sm mr-1">' . e($c->name) . '</span>'; })->implode('')
      : $jbNone],
    ['Status', '<span class="badge badge-soft badge-sm ' . \App\Job::statusBadge($job->status) . '">' . e($job->status) . '</span>'],
    ['Design Work', $job->design_work ? 'Yes' : 'No'],
  ];
  $jbTrackingBadge = function ($status) use ($jbNone) {
      return $status ? '<span class="badge badge-soft badge-sm ' . $status->badgeClass() . '">' . e($status->name) . '</span>' : '<span class="text-base-content/50">Not set</span>';
  };
  if ($job->design_work) { $jbRows[] = ['Design Status', $jbTrackingBadge($job->designStatus)]; }
  $jbRows[] = ['Fire Permit Status', $jbTrackingBadge($job->firePermitStatus)];
  $jbRows[] = ['Electrical Permit Status', $jbTrackingBadge($job->electricalPermitStatus)];
@endphp
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Job ' . $job->job_number,
    'subtitle' => trim(($job->contractor ? $job->contractor->name : 'No contractor') . ' · ' . ($jbSite ? $jbSite->name : 'site deleted')),
    'icon' => 'job',
    'crumbs' => $jbCrumbs,
  ])
    <span class="badge {{ \App\Job::statusBadge($job->status) }}">{{ $job->status }}</span>
    @include('partials.tw.pin-button', ['item' => $job, 'type' => 'job'])
    @can('Edit Job')
      <details class="dropdown dropdown-end">
        <summary class="btn btn-sm">Set Status @include('partials.icon', ['name' => 'caret', 'iconSize' => 14])</summary>
        <ul class="menu dropdown-content z-30 mt-1 w-40 rounded-box border border-base-300 bg-base-100 p-1.5 shadow-lg">
          @foreach (\App\JobStatus::names() as $jbStatus)
            @if ($jbStatus !== $job->status)
              <li>
                <form method="POST" action="{{ $job->path() }}/status" class="p-0">
                  {{ csrf_field() }}
                  {{ method_field('PUT') }}
                  <input type="hidden" name="status" value="{{ $jbStatus }}">
                  <button type="submit" class="w-full px-3 py-1.5 text-left">{{ $jbStatus }}</button>
                </form>
              </li>
            @endif
          @endforeach
        </ul>
      </details>
      <a href="{{ $job->path() }}/edit" class="btn btn-sm">@include('partials.icon', ['name' => 'edit']) Edit</a>
    @endcan
    @can('Delete Job')
      <button type="button" class="btn btn-sm text-error" data-toggle="modal" data-target="#deleteJobModal">
        @include('partials.icon', ['name' => 'trash']) Delete
      </button>
    @endcan
  @endcomponent

  <section class="grid min-w-0 grid-cols-1 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs md:grid-cols-[15rem_minmax(0,1fr)]">
    @include('partials.tw.sections.nav', ['sectionTabs' => $jbTabs, 'sectionsPath' => $job->path()])

    <div class="min-w-0 p-4 sm:p-6">
      <div id="panel-details" role="tabpanel" aria-labelledby="tab-details" @if ($openTab !== 'details') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $jbTabs['details']])
        @include('partials.tw.contact-details', ['detailRows' => $jbRows, 'detailModel' => $job])
      </div>

      <div id="panel-documents" role="tabpanel" aria-labelledby="tab-documents" @if ($openTab !== 'documents') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $jbTabs['documents']])
          @can('Edit Job')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addJobDocumentModal">
              @include('partials.icon', ['name' => 'plus']) Add Document
            </button>
          @endcan
        @endcomponent
        @if ($documents->count())
          {{-- Filter (2+ documents) and List / Thumbnails switch: public/js/job-documents-filter.js. --}}
          <div class="mb-3 flex flex-wrap items-center gap-2">
            @if ($documents->count() > 1)
              <label class="input input-sm w-full sm:max-w-xs">
                @include('partials.icon', ['name' => 'search', 'iconClass' => 'opacity-50'])
                <input type="search" data-doc-filter-search placeholder="Search name, description or person" aria-label="Search Documents" autocomplete="off">
              </label>
              <select data-doc-filter-category class="select select-sm w-full sm:w-48" aria-label="Category">
                <option value="">All categories</option>
                @foreach ($jdUsed as $jdCategory)
                  <option value="{{ $jdCategory->id }}">{{ $jdCategory->name }}</option>
                @endforeach
                @if ($jdHasUncategorized)
                  <option value="none">No category</option>
                @endif
              </select>
              <span class="text-xs text-base-content/60" data-doc-filter-count hidden></span>
            @endif
            <div class="join ml-auto" role="group" aria-label="View">
              <button type="button" class="btn btn-sm join-item btn-active" data-doc-view="list" aria-pressed="true" title="List">
                @include('partials.icon', ['name' => 'view-list']) <span class="hidden sm:inline">List</span>
              </button>
              <button type="button" class="btn btn-sm join-item" data-doc-view="thumbnails" aria-pressed="false" title="Thumbnails">
                @include('partials.icon', ['name' => 'view-thumbnails']) <span class="hidden sm:inline">Thumbnails</span>
              </button>
            </div>
          </div>

          {{-- List view --}}
          <ul class="divide-y divide-base-300" data-doc-filter-list data-doc-view-panel="list">
            @foreach ($documents as $document)
              @php $jdType = $document->fileType(); @endphp
              <li class="flex items-start gap-3 py-2.5" data-doc-category="{{ $document->category ? $document->category->id : '' }}">
                <span class="mt-0.5 {{ $jdType['color'] }}" title="{{ $jdType['label'] }}">@include('partials.icon', ['name' => $jdType['icon'], 'iconSize' => 18])</span>
                <div class="min-w-0 flex-1">
                  <a href="{{ $document->path() }}" target="_blank" class="ssi-link block truncate font-medium">{{ $document->fullDocumentName }}</a>
                  @if ($document->category || $document->description)
                    <div class="text-sm">
                      @if ($document->category)
                        <span class="badge badge-ghost badge-sm mr-1">{{ $document->category->name }}</span>
                      @endif
                      {{ $document->description }}
                    </div>
                  @endif
                  <div class="mt-0.5 text-xs text-base-content/60">
                    Added by {{ $document->addedBy ? $document->addedBy->full_name : 'unknown' }} · {{ $bdDate($document->created_at) }}
                    @if ($document->updated_by)
                      <span class="block sm:inline"><span class="hidden sm:inline">·</span> Edited by {{ $document->updatedBy ? $document->updatedBy->full_name : 'unknown' }} · {{ $bdDate($document->updated_at) }}</span>
                    @endif
                  </div>
                </div>
                @can('Edit Job')
                  <button type="button" class="btn btn-ghost btn-xs btn-square" data-toggle="modal" data-target="#editJobDocument{{ $document->id }}" aria-label="Edit document">
                    @include('partials.icon', ['name' => 'edit', 'iconSize' => 14])
                  </button>
                  <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#deleteJobDocument{{ $document->id }}" aria-label="Delete document">
                    @include('partials.icon', ['name' => 'trash', 'iconSize' => 14])
                  </button>
                @endcan
              </li>
            @endforeach
          </ul>

          {{-- Thumbnails view: a big icon for the file type, like a file explorer. --}}
          <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-6" data-doc-filter-list data-doc-view-panel="thumbnails" hidden>
            @foreach ($documents as $document)
              @php $jdType = $document->fileType(); @endphp
              <li class="group relative flex flex-col items-center rounded-box border border-base-300 p-3 text-center hover:bg-base-200/60" data-doc-category="{{ $document->category ? $document->category->id : '' }}"
                  title="{{ $document->fullDocumentName }}{{ $document->description ? ' – ' . $document->description : '' }}">
                <a href="{{ $document->path() }}" target="_blank" class="flex w-full flex-col items-center gap-1.5">
                  <span class="{{ $jdType['color'] }} pt-2">@include('partials.icon', ['name' => $jdType['icon'], 'iconSize' => 56])</span>
                  <span class="text-[0.65rem] font-semibold uppercase tracking-wider text-base-content/50">{{ $jdType['label'] }}</span>
                  <span class="ssi-link line-clamp-2 w-full break-words text-sm font-medium">{{ $document->fullDocumentName }}</span>
                </a>
                @if ($document->category)
                  <span class="badge badge-ghost badge-sm mt-1">{{ $document->category->name }}</span>
                @endif
                @if ($document->description)
                  <span class="mt-1 line-clamp-2 w-full text-xs text-base-content/60">{{ $document->description }}</span>
                @endif
                @can('Edit Job')
                  <div class="absolute right-1 top-1 flex">
                    <button type="button" class="btn btn-ghost btn-xs btn-square" data-toggle="modal" data-target="#editJobDocument{{ $document->id }}" aria-label="Edit document">
                      @include('partials.icon', ['name' => 'edit', 'iconSize' => 12])
                    </button>
                    <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#deleteJobDocument{{ $document->id }}" aria-label="Delete document">
                      @include('partials.icon', ['name' => 'trash', 'iconSize' => 12])
                    </button>
                  </div>
                @endcan
              </li>
            @endforeach
          </ul>
          <p class="py-2.5 text-sm text-base-content/60" data-doc-filter-empty hidden>No documents match.</p>
        @else
          <p class="text-sm text-base-content/60">No documents yet.</p>
        @endif
      </div>

      <div id="panel-history" role="tabpanel" aria-labelledby="tab-history" @if ($openTab !== 'history') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $jbTabs['history']])
        <ul class="divide-y divide-base-300">
          @forelse ($history as $event)
            @php
              $jbNew = data_get($event->properties, 'attributes.status');
              $jbOldStatus = data_get($event->properties, 'old.status');
            @endphp
            <li class="py-2.5 text-sm">
              <strong class="font-semibold">{{ $event->causer ? $event->causer->first_name : 'Someone' }}</strong>
              @if ($event->description === 'created')
                created it{{ $jbNew ? ' as ' . $jbNew : '' }}
              @elseif ($jbOldStatus !== null || $jbNew !== null)
                changed the status{{ $jbOldStatus ? ' from ' . $jbOldStatus : '' }} to {{ $jbNew }}
              @else
                {{ $event->description }} it
              @endif
              <div class="text-xs text-base-content/60">{{ $event->created_at->setTimezone('America/Los_Angeles')->format('M j, Y g:i a') }}</div>
            </li>
          @empty
            <li class="py-2.5 text-sm text-base-content/60">No history yet.</li>
          @endforelse
        </ul>
      </div>
    </div>
  </section>
</main>

@can('Edit Job')
  @include('jobs.partials.document-dialog', [
    'id' => 'addJobDocumentModal', 'title' => 'Add a Document', 'action' => $job->path() . '/documents',
    'categories' => $documentCategories, 'document' => null,
  ])
  @foreach ($documents as $document)
    @include('jobs.partials.document-dialog', [
      'id' => 'editJobDocument' . $document->id, 'title' => 'Edit Document',
      'action' => $document->path(), 'categories' => $documentCategories, 'document' => $document,
    ])
    @component('ui.confirm-delete', ['id' => 'deleteJobDocument' . $document->id, 'action' => $document->path()])
      This deletes {{ $document->fullDocumentName }}.
    @endcomponent
  @endforeach
@endcan

@can('Delete Job')
  @component('ui.confirm-delete', ['id' => 'deleteJobModal', 'action' => $job->path()])
    This deletes job {{ $job->job_number }}. Delete its documents first.
  @endcomponent
@endcan
@endsection

@push('scripts')
  @if ($documents->count())
    <script src="{{ versioned_asset('js/job-documents-filter.js') }}"></script>
  @endif
  @include('partials.tw.sections.script')
@endpush
