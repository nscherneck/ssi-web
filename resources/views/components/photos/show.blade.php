@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Component Photo')

@section('content')
@php $maker = $component->manufacturer; @endphp
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Photo',
    'subtitle' => ($maker ? $maker->name . ' ' : '') . $component->model,
    'icon' => 'camera',
    'crumbs' => ['Manufacturers' => '/manufacturers']
      + ($maker ? [$maker->name => $maker->path()] : [])
      + [$component->model => $component->path(), 'Photo' => null],
  ])
    @can('Edit Component')
      <form action="/components/photos/{{ $photo->id }}/rotateleft" method="POST" class="inline">
        {{ csrf_field() }} {{ method_field('PUT') }}
        <button type="submit" class="btn btn-sm btn-square" title="Rotate left" aria-label="Rotate left">@include('partials.icon', ['name' => 'rotate-left'])</button>
      </form>
      <form action="/components/photos/{{ $photo->id }}/rotateright" method="POST" class="inline">
        {{ csrf_field() }} {{ method_field('PUT') }}
        <button type="submit" class="btn btn-sm btn-square" title="Rotate right" aria-label="Rotate right">@include('partials.icon', ['name' => 'rotate-right'])</button>
      </form>
      <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#updateComponentPhotoModal">
        @include('partials.icon', ['name' => 'edit']) Caption
      </button>
      <button type="button" class="btn btn-sm text-error" data-toggle="modal" data-target="#deleteComponentPhotoModal">
        @include('partials.icon', ['name' => 'trash']) Delete
      </button>
    @endcan
  @endcomponent

  <figure class="overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs">
    <div class="relative bg-base-200 p-3">
      <img src="{{ $photo->url() }}" alt="{{ $photo->caption ?: $component->model }}"
           class="mx-auto block max-h-[80vh] w-auto max-w-full rounded-lg object-contain">
      @include('partials.tw.photo-nav')
    </div>
    <figcaption class="flex flex-col gap-2 border-t border-base-300 px-4 py-3">
      @if ($photo->caption)
        <p class="text-sm">{{ $photo->caption }}</p>
      @endif
      <p class="text-xs text-base-content/60">
        @if ($photoNav['total'] > 1)Photo {{ $photoNav['position'] }} of {{ $photoNav['total'] }} &middot;@endif Added {{ $photo->formatted_created_at }}@if ($photo->addedBy) by {{ $photo->addedBy->full_name }}@endif &middot; {{ $photo->getFilesize() }}
      </p>
    </figcaption>
  </figure>
</main>

@can('Edit Component')
  @include('partials.tw.modals.edit_text', [
    'id' => 'updateComponentPhotoModal', 'title' => 'Edit Caption', 'action' => '/components/photos/' . $photo->id,
    'name' => 'caption', 'label' => 'Caption', 'value' => $photo->caption,
  ])
  @component('ui.confirm-delete', ['id' => 'deleteComponentPhotoModal', 'action' => '/components/photos/' . $photo->id])
    This permanently deletes the photo.
  @endcomponent
@endcan
@endsection
