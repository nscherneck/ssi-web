@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Work Order ' . $workOrder->number)

@section('content')
@php
  $woCustomer = $workOrder->customer;
  $woSite = $workOrder->site;
  $woCrumbs = ['Work Orders' => '/workorders'];
  if ($woCustomer) { $woCrumbs[$woCustomer->name] = $woCustomer->path() . '?tab=workorders'; }
  $woCrumbs[$workOrder->number] = null;
  $woYesNo = function ($on) { return $on ? 'Yes' : 'No'; };
@endphp
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Work Order ' . $workOrder->number,
    'subtitle' => $workOrder->category . ' · ' . ($woSite ? $woSite->name : 'site deleted'),
    'icon' => 'clipboard',
    'crumbs' => $woCrumbs,
  ])
    <span class="badge {{ \App\WorkOrder::statusBadge($workOrder->status) }}">{{ $workOrder->status }}</span>
    @include('partials.tw.pin-button', ['item' => $workOrder, 'type' => 'workorder'])
    @can('Edit Work Order')
      <details class="dropdown dropdown-end">
        <summary class="btn btn-sm">Set Status @include('partials.icon', ['name' => 'caret', 'iconSize' => 14])</summary>
        <ul class="menu dropdown-content z-30 mt-1 w-40 rounded-box border border-base-300 bg-base-100 p-1.5 shadow-lg">
          @foreach (\App\WorkOrder::STATUSES as $woStatus)
            @if ($woStatus !== $workOrder->status)
              <li>
                <form method="POST" action="{{ $workOrder->path() }}/status" class="p-0">
                  {{ csrf_field() }}
                  {{ method_field('PUT') }}
                  <input type="hidden" name="status" value="{{ $woStatus }}">
                  <button type="submit" class="w-full px-3 py-1.5 text-left">{{ $woStatus }}</button>
                </form>
              </li>
            @endif
          @endforeach
        </ul>
      </details>
      <a href="{{ $workOrder->path() }}/edit" class="btn btn-sm">@include('partials.icon', ['name' => 'edit']) Edit</a>
    @endcan
    @can('Delete Work Order')
      <button type="button" class="btn btn-sm text-error" data-toggle="modal" data-target="#deleteWorkOrderModal">
        @include('partials.icon', ['name' => 'trash']) Delete
      </button>
    @endcan
  @endcomponent

  {{-- Settings-style panel like the System page: a menu on the left and the open section on the
       right. Old #photos / #files links still open those sections. --}}
  @php
    $woFilled = function ($field) use ($workOrder) { return trim((string) $workOrder->$field) !== ''; };
    $woTabs = [
      'details' => ['Details', 'tag', null, 'Customer, site, system, category and billing.'],
      'scope' => ['Scope', 'notes', null, 'What the customer asked for.'],
      'diagnosis' => ['Diagnosis', 'search', null, 'What was found.'],
      'work' => ['Work Performed', 'check-circle', null, 'What was done.'],
      'contacts' => ['Contacts', 'contact', $contacts ? $contacts->count() : 0, 'People to call or email about this work order.'],
      'files' => ['Files', 'folder', $documents->count(), 'Reports, quotes and other files.'],
      'photos' => ['Photos', 'camera', $photos->count(), 'Photos taken on this job.'],
      'history' => ['History', 'calendar', $history->count(), 'When it was created and each status change.'],
    ];
    if ($contacts === null) { unset($woTabs['contacts']); }
    $openTab = isset($woTabs[request('tab')]) ? request('tab') : 'details';
    $woRows = [
      ['ID', '<span class="num font-semibold text-base-content">' . e($workOrder->number) . '</span>'],
      ['Customer', $woCustomer ? '<a href="' . e($woCustomer->path()) . '" class="ssi-link">' . e($woCustomer->name) . '</a>' : ''],
      ['Site', $woSite
        ? '<a href="' . e($woSite->path()) . '" class="ssi-link">' . e($woSite->name) . '</a><div class="text-xs text-base-content/60">'
          . e($woSite->address1) . ', ' . e($woSite->city) . '</div>'
        : ''],
      ['System', $workOrder->system
        ? '<a href="' . e($workOrder->system->path()) . '" class="ssi-link">' . e($workOrder->system->name) . '</a>'
        : '<span class="text-base-content/50">None</span>'],
      ['Category', e($workOrder->category)],
      ['Status', '<span class="badge badge-soft badge-sm ' . \App\WorkOrder::statusBadge($workOrder->status) . '">' . e($workOrder->status) . '</span>'],
      ['Customer Order (PO)', $woFilled('customer_order') ? e($workOrder->customer_order) : '<span class="text-base-content/50">None</span>'],
      ['Warranty', $woYesNo($workOrder->warranty)],
      ['Billed', $woYesNo($workOrder->billed)],
      ['Paid', $woYesNo($workOrder->paid)],
    ];
  @endphp
  <section class="grid min-w-0 grid-cols-1 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs md:grid-cols-[15rem_minmax(0,1fr)]">
    @include('partials.tw.sections.nav', ['sectionTabs' => $woTabs, 'sectionsPath' => $workOrder->path()])

    <div class="min-w-0 p-4 sm:p-6">
      <div id="panel-details" role="tabpanel" aria-labelledby="tab-details" @if ($openTab !== 'details') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $woTabs['details']])
        <dl class="divide-y divide-base-300">
          @foreach ($woRows as $row)
            <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[11rem_1fr] sm:gap-4">
              <dt class="text-sm font-medium">{{ $row[0] }}</dt>
              <dd class="text-sm text-base-content/70">{!! $row[1] !!}</dd>
            </div>
          @endforeach
          <div class="py-3">@include('partials.tw.meta', ['model' => $workOrder])</div>
        </dl>
      </div>

      @foreach (['scope' => 'scope', 'diagnosis' => 'diagnosis', 'work' => 'work_performed'] as $woTabKey => $woField)
        <div id="panel-{{ $woTabKey }}" role="tabpanel" aria-labelledby="tab-{{ $woTabKey }}" @if ($openTab !== $woTabKey) hidden @endif>
          @component('partials.tw.sections.heading', ['tab' => $woTabs[$woTabKey]])
            @can('Edit Work Order')
              <a href="{{ $workOrder->path() }}/edit" class="btn btn-sm">@include('partials.icon', ['name' => 'edit']) Edit</a>
            @endcan
          @endcomponent
          @if ($woFilled($woField))
            <div class="whitespace-pre-line text-sm leading-relaxed">{{ $workOrder->$woField }}</div>
          @else
            <p class="text-sm text-base-content/60">Nothing yet.</p>
          @endif
        </div>
      @endforeach

      @if ($contacts !== null)
        <div id="panel-contacts" role="tabpanel" aria-labelledby="tab-contacts" @if ($openTab !== 'contacts') hidden @endif>
          @include('partials.tw.sections.heading', ['tab' => $woTabs['contacts']])
          @include('contacts.partials.linked', ['contacts' => $contacts, 'linkTarget' => $workOrder, 'plain' => true])
        </div>
      @endif

      <div id="panel-files" role="tabpanel" aria-labelledby="tab-files" @if ($openTab !== 'files') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $woTabs['files']])
          @can('Edit Work Order')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addWorkOrderDocumentModal">
              @include('partials.icon', ['name' => 'plus']) Add File
            </button>
          @endcan
        @endcomponent
        @if ($documents->count())
          <ul class="overflow-hidden rounded-box border border-base-300">
            @foreach ($documents as $document)
              <li class="flex items-center gap-3 border-t border-base-300 px-4 py-2.5 first:border-t-0">
                <span class="text-base-content/50">@include('partials.icon', ['name' => 'file'])</span>
                <div class="min-w-0 flex-1">
                  <a href="/workorders/documents/{{ $document->id }}" target="_blank" class="ssi-link block truncate font-medium">{{ $document->fullDocumentName }}</a>
                  @if ($document->description)
                    <div class="text-xs text-base-content/60">{{ $document->description }}</div>
                  @endif
                </div>
                @can('Edit Work Order')
                  <button type="button" class="btn btn-ghost btn-xs btn-square" data-toggle="modal" data-target="#editDocument{{ $document->id }}" aria-label="Edit description">
                    @include('partials.icon', ['name' => 'edit', 'iconSize' => 14])
                  </button>
                  <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#deleteDocument{{ $document->id }}" aria-label="Delete file">
                    @include('partials.icon', ['name' => 'trash', 'iconSize' => 14])
                  </button>
                @endcan
              </li>
            @endforeach
          </ul>
        @else
          <p class="text-sm text-base-content/60">No files yet.</p>
        @endif
      </div>

      <div id="panel-photos" role="tabpanel" aria-labelledby="tab-photos" @if ($openTab !== 'photos') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $woTabs['photos']])
          @can('Edit Work Order')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addWorkOrderPhotoModal">
              @include('partials.icon', ['name' => 'plus']) Add Photo
            </button>
          @endcan
        @endcomponent
        @if ($photos->count())
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
            @foreach ($photos as $photo)
              <div class="flex flex-col gap-1">
                <a href="{{ $photo->url() }}" target="_blank" rel="noopener" class="group block aspect-[4/3] overflow-hidden rounded-lg border border-base-300 bg-base-200">
                  <img src="{{ $photo->thumbnailUrl() }}" alt="{{ $photo->caption }}" loading="lazy"
                       class="h-full w-full object-cover transition-transform group-hover:scale-[1.03]">
                </a>
                <div class="flex items-start gap-1">
                  <span class="line-clamp-2 flex-1 text-xs">{{ $photo->caption }}</span>
                  @can('Edit Work Order')
                    <button type="button" class="btn btn-ghost btn-xs btn-square" data-toggle="modal" data-target="#editPhoto{{ $photo->id }}" aria-label="Edit caption">
                      @include('partials.icon', ['name' => 'edit', 'iconSize' => 12])
                    </button>
                    <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#deletePhoto{{ $photo->id }}" aria-label="Delete photo">
                      @include('partials.icon', ['name' => 'trash', 'iconSize' => 12])
                    </button>
                  @endcan
                </div>
              </div>
            @endforeach
          </div>
        @else
          <p class="text-sm text-base-content/60">No photos yet.</p>
        @endif
      </div>

      <div id="panel-history" role="tabpanel" aria-labelledby="tab-history" @if ($openTab !== 'history') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $woTabs['history']])
        <ul class="divide-y divide-base-300">
          @forelse ($history as $event)
            @php
              $woNew = data_get($event->properties, 'attributes.status');
              $woOldStatus = data_get($event->properties, 'old.status');
            @endphp
            <li class="py-2.5 text-sm">
              <strong class="font-semibold">{{ $event->causer ? $event->causer->first_name : 'Someone' }}</strong>
              @if ($event->description === 'created')
                created it{{ $woNew ? ' as ' . $woNew : '' }}
              @elseif ($woOldStatus !== null || $woNew !== null)
                changed the status{{ $woOldStatus ? ' from ' . $woOldStatus : '' }} to {{ $woNew }}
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

@can('Edit Work Order')
  @include('partials.tw.modals.upload', [
    'id' => 'addWorkOrderPhotoModal', 'title' => 'Add a Photo', 'action' => $workOrder->path() . '/photos',
    'fileName' => 'image', 'accept' => 'image/*', 'textName' => 'caption', 'textLabel' => 'Caption',
  ])
  @include('partials.tw.modals.upload', [
    'id' => 'addWorkOrderDocumentModal', 'title' => 'Add a File', 'action' => $workOrder->path() . '/documents',
    'fileName' => 'document', 'accept' => '', 'textName' => 'description', 'textLabel' => 'Description',
  ])
  @foreach ($documents as $document)
    @include('partials.tw.modals.edit_text', [
      'id' => 'editDocument' . $document->id, 'title' => 'Edit File Description',
      'action' => '/workorders/documents/' . $document->id, 'name' => 'description', 'label' => 'Description',
      'value' => $document->description,
    ])
    @component('ui.confirm-delete', ['id' => 'deleteDocument' . $document->id, 'action' => '/workorders/documents/' . $document->id])
      This deletes {{ $document->fullDocumentName }}.
    @endcomponent
  @endforeach
  @foreach ($photos as $photo)
    @include('partials.tw.modals.edit_text', [
      'id' => 'editPhoto' . $photo->id, 'title' => 'Edit Caption',
      'action' => '/workorders/photos/' . $photo->id, 'name' => 'caption', 'label' => 'Caption',
      'value' => $photo->caption,
    ])
    @component('ui.confirm-delete', ['id' => 'deletePhoto' . $photo->id, 'action' => '/workorders/photos/' . $photo->id])
      This deletes the photo.
    @endcomponent
  @endforeach
@endcan
@can('Delete Work Order')
  @component('ui.confirm-delete', ['id' => 'deleteWorkOrderModal', 'action' => $workOrder->path()])
    This deletes work order {{ $workOrder->number }}. Delete its photos and files first.
  @endcomponent
@endcan
@endsection

@push('scripts')
  @include('partials.tw.sections.script')
@endpush
