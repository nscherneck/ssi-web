@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Component')

@section('content')
@php $maker = $component->manufacturer; @endphp
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => ($maker ? $maker->name . ' ' : '') . $component->model,
    'subtitle' => $component->componentCategory->name,
    'icon' => 'component',
    'crumbs' => ['Manufacturers' => '/manufacturers']
      + ($maker ? [$maker->name => $maker->path()] : [])
      + [$component->model => null],
  ])
    @include('partials.tw.pin-button', ['item' => $component, 'type' => 'component'])
    @include('partials.tw.edit-delete-buttons', [
      'editPermission' => 'Edit Component', 'editTarget' => 'updateComponentModal',
      'deletePermission' => 'Delete Component', 'deleteTarget' => 'deleteComponentModal',
    ])
  @endcomponent

  @if ($component->discontinued === 1)
    <div role="alert" class="alert alert-error alert-soft">
      @include('partials.icon', ['name' => 'warning'])
      <span class="font-semibold">This part is obsolete / discontinued.</span>
    </div>
  @endif

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
    <div class="flex min-w-0 flex-col gap-6">
      @component('ui.card', ['title' => 'Description', 'icon' => 'notes'])
        <div class="text-sm leading-relaxed">{!! nl2br(e($component->description)) !!}</div>
      @endcomponent

      @component('ui.card', ['id' => 'notes', 'title' => 'Notes', 'icon' => 'notes'])
        @slot('actions')
          @can('Edit Component')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#updateComponentModal">
              @include('partials.icon', ['name' => 'edit']) Edit
            </button>
          @endcan
        @endslot
        @if ($component->notes)
          <div class="text-sm leading-relaxed">{!! nl2br(e($component->notes)) !!}</div>
        @else
          <p class="text-sm text-base-content/60">No notes yet.</p>
        @endif
      @endcomponent

      @component('ui.card', ['id' => 'photos', 'title' => 'Photos', 'icon' => 'camera', 'count' => $photos->count()])
        @slot('actions')
          @can('Edit Component')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addComponentPhotoModal">
              @include('partials.icon', ['name' => 'plus']) Add Photo
            </button>
          @endcan
        @endslot
        @if ($photos->count())
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($photos as $photo)
              <a href="{{ $photo->pathToComponentPhoto() }}" class="group flex flex-col gap-1">
                <span class="block aspect-[4/3] overflow-hidden rounded-lg border border-base-300 bg-base-200">
                  <img src="{{ $photo->thumbnailUrl() }}" alt="{{ $photo->caption ?: $component->model }}" loading="lazy"
                       class="h-full w-full object-cover transition-transform group-hover:scale-[1.03]">
                </span>
                @if ($photo->caption)
                  <span class="line-clamp-2 text-xs">{{ $photo->caption }}</span>
                @endif
              </a>
            @endforeach
          </div>
        @else
          <p class="text-sm text-base-content/60">No photos yet.</p>
        @endif
      @endcomponent
    </div>

    <div class="flex min-w-0 flex-col gap-6">
      @can('View Component Document')
        @component('ui.card', ['id' => 'documents', 'title' => 'Documents', 'icon' => 'folder', 'count' => $documents->count(), 'flush' => true])
          @slot('actions')
            @can('Create Component Document')
              <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addComponentDocumentModal">
                @include('partials.icon', ['name' => 'plus']) Add Document
              </button>
            @endcan
          @endslot
          @if ($documents->count())
            <ul>
              @foreach ($documents as $document)
                <li class="flex items-center gap-3 border-t border-base-300 px-4 py-2.5 first:border-t-0">
                  <span class="text-base-content/50">@include('partials.icon', ['name' => 'file'])</span>
                  <a href="/components/document/{{ $document->id }}" target="_blank" class="ssi-link min-w-0 flex-1 truncate font-medium">{{ $document->file_name }}.{{ $document->ext }}</a>
                  @can('Delete Component Document')
                    <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#delete{{ $document->id }}ComponentDocumentModal" aria-label="Delete document">
                      @include('partials.icon', ['name' => 'trash', 'iconSize' => 14])
                    </button>
                  @endcan
                </li>
              @endforeach
            </ul>
          @else
            <p class="p-4 text-sm text-base-content/60">No documents yet.</p>
          @endif
        @endcomponent
      @endcan

      @if ($component->systems->count() > 0)
        @component('ui.card', ['title' => "Where it's installed", 'icon' => 'system', 'count' => $component->systems->count(), 'flush' => true])
          <ul>
            @foreach ($component->systems as $system)
              <li class="border-t border-base-300 px-4 py-2.5 first:border-t-0">
                <a href="{{ $system->path() }}" class="ssi-link font-medium">{{ $system->name }}</a>
                <div class="trail text-xs text-base-content/60">
                  <a href="{{ $system->site->customer->path() }}" class="ssi-link">{{ $system->site->customer->name }}</a>
                  <a href="{{ $system->site->path() }}" class="ssi-link">{{ $system->site->name }}</a>
                </div>
              </li>
            @endforeach
          </ul>
        @endcomponent
      @endif

      @component('ui.card')
        @include('partials.tw.meta', ['model' => $component])
      @endcomponent
    </div>
  </div>

  @if ($installedPhotos->total() > 0)
    @include('components.partials.installed_photos')
  @endif
</main>

@can('Edit Component')
  @include('partials.tw.modals.edit_component')
  @include('partials.tw.modals.upload', [
    'id' => 'addComponentPhotoModal', 'title' => 'Add a Photo', 'action' => '/components/' . $component->id . '/photos',
    'fileName' => 'image', 'accept' => 'image/*', 'textName' => 'caption', 'textLabel' => 'Caption',
  ])
@endcan
@can('Delete Component')
  @component('ui.confirm-delete', ['id' => 'deleteComponentModal', 'action' => '/components/' . $component->id])
    Deleting this component removes it from every system it's attached to.
  @endcomponent
@endcan
@can('Create Component Document')
  @component('ui.modal', ['id' => 'addComponentDocumentModal', 'title' => 'Add Document'])
    <form action="/component/{{ $component->id }}/document" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3">
      {{ csrf_field() }}
      <input type="file" name="document" class="file-input w-full" required>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="btn" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Upload</button>
      </div>
    </form>
  @endcomponent
@endcan
@can('Delete Component Document')
  @foreach ($documents as $document)
    @component('ui.confirm-delete', ['id' => 'delete' . $document->id . 'ComponentDocumentModal', 'action' => '/components/document/' . $document->id])
      This deletes {{ $document->file_name }}.{{ $document->ext }}.
    @endcomponent
  @endforeach
@endcan
@endsection
