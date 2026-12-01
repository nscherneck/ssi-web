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

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
    <div class="flex min-w-0 flex-col gap-6">
      @component('ui.card', ['title' => 'Details', 'icon' => 'tag'])
        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
          <dt class="text-base-content/60">ID</dt><dd class="num font-semibold">{{ $workOrder->number }}</dd>
          <dt class="text-base-content/60">Customer</dt>
          <dd>@if ($woCustomer)<a href="{{ $woCustomer->path() }}" class="ssi-link">{{ $woCustomer->name }}</a>@endif</dd>
          <dt class="text-base-content/60">Site</dt>
          <dd>
            @if ($woSite)
              <a href="{{ $woSite->path() }}" class="ssi-link">{{ $woSite->name }}</a>
              <div class="text-xs text-base-content/60">{{ $woSite->address1 }}, {{ $woSite->city }}</div>
            @endif
          </dd>
          <dt class="text-base-content/60">System</dt>
          <dd>
            @if ($workOrder->system)
              <a href="{{ $workOrder->system->path() }}" class="ssi-link">{{ $workOrder->system->name }}</a>
            @else
              <span class="text-base-content/50">None</span>
            @endif
          </dd>
          <dt class="text-base-content/60">Category</dt><dd>{{ $workOrder->category }}</dd>
          <dt class="text-base-content/60">Status</dt>
          <dd><span class="badge badge-soft badge-sm {{ \App\WorkOrder::statusBadge($workOrder->status) }}">{{ $workOrder->status }}</span></dd>
          <dt class="text-base-content/60">Customer order</dt>
          <dd>{!! $workOrder->customer_order !== null && $workOrder->customer_order !== '' ? e($workOrder->customer_order) : '<span class="text-base-content/50">None</span>' !!}</dd>
        </dl>
        <div class="mt-3 flex flex-wrap gap-2 border-t border-base-300 pt-3">
          @foreach (['warranty' => 'Warranty', 'billed' => 'Billed', 'paid' => 'Paid'] as $woFlag => $woFlagLabel)
            <span class="badge {{ $workOrder->$woFlag ? 'badge-success' : 'badge-ghost' }} gap-1">
              @include('partials.icon', ['name' => $workOrder->$woFlag ? 'check-circle' : 'x-circle', 'iconSize' => 12])
              {{ $woFlagLabel }}: {{ $woYesNo($workOrder->$woFlag) }}
            </span>
          @endforeach
        </div>
        <div class="mt-3 border-t border-base-300 pt-3">@include('partials.tw.meta', ['model' => $workOrder])</div>
      @endcomponent

      @component('ui.card', ['title' => 'History', 'icon' => 'calendar', 'count' => $history->count(), 'flush' => true])
        <ul>
          @forelse ($history as $event)
            @php
              $woNew = data_get($event->properties, 'attributes.status');
              $woOldStatus = data_get($event->properties, 'old.status');
            @endphp
            <li class="border-t border-base-300 px-4 py-2.5 text-sm first:border-t-0">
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
            <li class="px-4 py-2.5 text-sm text-base-content/60">No history yet.</li>
          @endforelse
        </ul>
      @endcomponent
    </div>

    <div class="flex min-w-0 flex-col gap-6">
      @foreach ([['scope', 'Scope', 'notes'], ['diagnosis', 'Diagnosis', 'search'], ['work_performed', 'Work Performed', 'check-circle']] as $woText)
        @component('ui.card', ['title' => $woText[1], 'icon' => $woText[2]])
          @if (trim((string) $workOrder->{$woText[0]}) !== '')
            <div class="whitespace-pre-line text-sm leading-relaxed">{{ $workOrder->{$woText[0]} }}</div>
          @else
            <p class="text-sm text-base-content/60">Nothing yet.</p>
          @endif
        @endcomponent
      @endforeach

      @component('ui.card', ['id' => 'files', 'title' => 'Files', 'icon' => 'folder', 'count' => $documents->count(), 'flush' => true])
        @slot('actions')
          @can('Edit Work Order')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addWorkOrderDocumentModal">
              @include('partials.icon', ['name' => 'plus']) Add File
            </button>
          @endcan
        @endslot
        @if ($documents->count())
          <ul>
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
          <p class="p-4 text-sm text-base-content/60">No files yet.</p>
        @endif
      @endcomponent

      @component('ui.card', ['id' => 'photos', 'title' => 'Photos', 'icon' => 'camera', 'count' => $photos->count()])
        @slot('actions')
          @can('Edit Work Order')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addWorkOrderPhotoModal">
              @include('partials.icon', ['name' => 'plus']) Add Photo
            </button>
          @endcan
        @endslot
        @if ($photos->count())
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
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
      @endcomponent
    </div>
  </div>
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
