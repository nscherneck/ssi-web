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
    'details' => ['Details', 'tag', null, 'Customer, site, contractor, categories, design and permits.'],
    'scope' => ['Scope', 'notes', null, 'What the job covers.'],
    'bids' => ['Bid Documents', 'folder', $bidDocuments->count(), 'Bid sets, quotes and other bid files.'],
    'history' => ['History', 'calendar', $history->count(), 'When it was created and each status change.'],
  ];
  $bdDate = function ($at) { return $at->copy()->setTimezone('America/Los_Angeles')->format('M j, Y g:i a'); };
  $openTab = isset($jbTabs[request('tab')]) ? request('tab') : 'details';
  $jbRows = [
    ['Job Number', '<span class="font-semibold text-base-content">' . e($job->job_number) . '</span>'],
    ['Customer', $jbCustomer ? '<a href="' . e($jbCustomer->path()) . '" class="ssi-link">' . e($jbCustomer->name) . '</a>' : ''],
    ['Site', $jbSite
      ? '<a href="' . e($jbSite->path()) . '" class="ssi-link">' . e($jbSite->name) . '</a><div class="text-xs text-base-content/60">'
        . e($jbSite->address1) . ', ' . e($jbSite->city) . '</div>'
      : ''],
    ['System', $job->system ? '<a href="' . e($job->system->path()) . '" class="ssi-link">' . e($job->system->name) . '</a>' : $jbNone],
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

      <div id="panel-scope" role="tabpanel" aria-labelledby="tab-scope" @if ($openTab !== 'scope') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $jbTabs['scope']])
          @can('Edit Job')
            <a href="{{ $job->path() }}/edit" class="btn btn-sm">@include('partials.icon', ['name' => 'edit']) Edit</a>
          @endcan
        @endcomponent
        @if (trim((string) $job->scope) !== '')
          @include('partials.tw.markdown', ['text' => $job->scope])
        @else
          <p class="text-sm text-base-content/60">Nothing yet.</p>
        @endif
      </div>

      <div id="panel-bids" role="tabpanel" aria-labelledby="tab-bids" @if ($openTab !== 'bids') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $jbTabs['bids']])
          @can('Edit Job')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addBidDocumentModal">
              @include('partials.icon', ['name' => 'plus']) Add Bid Document
            </button>
          @endcan
        @endcomponent
        @if ($bidDocuments->count())
          <ul class="divide-y divide-base-300">
            @foreach ($bidDocuments as $bidDocument)
              <li class="flex items-start gap-3 py-2.5">
                <span class="mt-0.5 text-base-content/50">@include('partials.icon', ['name' => 'file'])</span>
                <div class="min-w-0 flex-1">
                  <a href="{{ $bidDocument->path() }}" target="_blank" class="ssi-link block truncate font-medium">{{ $bidDocument->fullDocumentName }}</a>
                  @if ($bidDocument->description)
                    <div class="text-sm">{{ $bidDocument->description }}</div>
                  @endif
                  <div class="mt-0.5 text-xs text-base-content/60">
                    Added by {{ $bidDocument->addedBy ? $bidDocument->addedBy->full_name : 'unknown' }} · {{ $bdDate($bidDocument->created_at) }}
                    @if ($bidDocument->updated_by)
                      <span class="block sm:inline"><span class="hidden sm:inline">·</span> Edited by {{ $bidDocument->updatedBy ? $bidDocument->updatedBy->full_name : 'unknown' }} · {{ $bdDate($bidDocument->updated_at) }}</span>
                    @endif
                  </div>
                </div>
                @can('Edit Job')
                  <button type="button" class="btn btn-ghost btn-xs btn-square" data-toggle="modal" data-target="#editBidDocument{{ $bidDocument->id }}" aria-label="Edit description">
                    @include('partials.icon', ['name' => 'edit', 'iconSize' => 14])
                  </button>
                  <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#deleteBidDocument{{ $bidDocument->id }}" aria-label="Delete bid document">
                    @include('partials.icon', ['name' => 'trash', 'iconSize' => 14])
                  </button>
                @endcan
              </li>
            @endforeach
          </ul>
        @else
          <p class="text-sm text-base-content/60">No bid documents yet.</p>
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
  @include('partials.tw.modals.upload', [
    'id' => 'addBidDocumentModal', 'title' => 'Add a Bid Document', 'action' => $job->path() . '/biddocuments',
    'fileName' => 'document', 'accept' => '', 'textName' => 'description', 'textLabel' => 'Description',
  ])
  @foreach ($bidDocuments as $bidDocument)
    @include('partials.tw.modals.edit_text', [
      'id' => 'editBidDocument' . $bidDocument->id, 'title' => 'Edit Bid Document Description',
      'action' => $bidDocument->path(), 'name' => 'description', 'label' => 'Description',
      'value' => $bidDocument->description,
    ])
    @component('ui.confirm-delete', ['id' => 'deleteBidDocument' . $bidDocument->id, 'action' => $bidDocument->path()])
      This deletes {{ $bidDocument->fullDocumentName }}.
    @endcomponent
  @endforeach
@endcan

@can('Delete Job')
  @component('ui.confirm-delete', ['id' => 'deleteJobModal', 'action' => $job->path()])
    This deletes job {{ $job->job_number }}. Delete its bid documents first.
  @endcomponent
@endcan
@endsection

@push('scripts')
  @include('partials.tw.sections.script')
@endpush
