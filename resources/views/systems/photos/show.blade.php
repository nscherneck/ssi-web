@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | System Photo')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Photo',
    'subtitle' => $system->name,
    'icon' => 'camera',
    'crumbs' => [
      'Customers' => '/customers',
      $system->site->customer->name => $system->site->customer->path(),
      $system->site->name => $system->site->path(),
      $system->name => $system->path(),
      'Photo' => null,
    ],
  ])
    @can('Edit System')
      @if ($system->photos()->count() > 1)
        @if (optional($system->primaryPhoto())->id === $photo->id)
          <span class="badge badge-warning gap-1 self-center">@include('partials.icon', ['name' => 'star-fill', 'iconSize' => 12]) Primary photo</span>
        @else
          <form action="/systems/photos/{{ $photo->id }}/primary" method="POST" class="inline">
            {{ csrf_field() }} {{ method_field('PUT') }}
            <button type="submit" class="btn btn-sm" title="Show this photo at the top of the system page">@include('partials.icon', ['name' => 'star']) Make Primary</button>
          </form>
        @endif
      @endif
    <form action="/systems/photos/{{ $photo->id }}/rotateleft" method="POST" class="inline">
      {{ csrf_field() }} {{ method_field('PUT') }}
      <button type="submit" class="btn btn-sm btn-square" title="Rotate left" aria-label="Rotate left">@include('partials.icon', ['name' => 'rotate-left'])</button>
    </form>
    <form action="/systems/photos/{{ $photo->id }}/rotateright" method="POST" class="inline">
      {{ csrf_field() }} {{ method_field('PUT') }}
      <button type="submit" class="btn btn-sm btn-square" title="Rotate right" aria-label="Rotate right">@include('partials.icon', ['name' => 'rotate-right'])</button>
    </form>
    <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#updateSystemPhotoModal">
      @include('partials.icon', ['name' => 'edit']) Caption
    </button>
    <button type="button" class="btn btn-sm text-error" data-toggle="modal" data-target="#deleteSystemPhotoModal">
      @include('partials.icon', ['name' => 'trash']) Delete
    </button>
    @endcan
  @endcomponent

  <figure class="overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs">
    <div class="relative bg-base-200 p-3">
      <img src="{{ config('constants.PHOTO.url') }}{{ $photo->file_name }}.{{ $photo->ext }}"
           alt="{{ $photo->caption ?: $system->name }}"
           class="mx-auto block max-h-[80vh] w-auto max-w-full rounded-lg object-contain">
      @include('partials.tw.photo-nav')
    </div>
    <figcaption class="flex flex-col gap-2 border-t border-base-300 px-4 py-3">
      @if ($photo->caption)
        <p class="text-sm">{{ $photo->caption }}</p>
      @endif
      <p class="text-xs text-base-content/60">
        @if ($photoNav['total'] > 1)Photo {{ $photoNav['position'] }} of {{ $photoNav['total'] }} &middot;@endif Added {{ $photo->formatted_created_at }} by {{ $photo->addedBy->full_name }} &middot; {{ $photo->getFilesize() }}
      </p>
    </figcaption>
  </figure>
</main>

@can('Edit System')
@include('partials.tw.modals.edit_text', [
  'id' => 'updateSystemPhotoModal', 'title' => 'Edit Caption', 'action' => '/systems/photos/' . $photo->id,
  'name' => 'caption', 'label' => 'Caption', 'value' => $photo->caption,
])
@component('ui.confirm-delete', ['id' => 'deleteSystemPhotoModal', 'action' => '/systems/photos/' . $photo->id])
  This permanently deletes the photo.
@endcomponent
@endcan
@endsection
