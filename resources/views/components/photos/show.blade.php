@extends('layout')

@section('title', 'SSI-Extranet | Component Photo')

@section('content')

@include('partials.nav')

<div class="container-fluid">

  @include('partials.flash')

  <br>
  <ol class="breadcrumb small">
    <li><a href="/manufacturers">Manufacturers</a></li>
    @if ($component->manufacturer)
      <li><a href="{{ $component->manufacturer->path() }}">{{ $component->manufacturer->name }}</a></li>
    @endif
    <li><a href="{{ $component->path() }}">{{ $component->model }}</a></li>
    <li>Photo</li>
  </ol>

  <div class="text-center">

    <img
      src="{{ $photo->url() }}"
      alt="{{ $photo->caption ?: $component->model }}"
      width="100%"
      height="auto"
    >

    <hr>

    <!-- BEGIN CONTROL BUTTONS -->
    @can('Edit Component')
      <form action="/components/photos/{{ $photo->id }}/rotateleft" method="post" style="display: inline">
        {{ csrf_field() }}
        <input type="hidden" name="_method" value="put">
        <button type="submit" class="btn btn-default btn-xs" title="Rotate left">
          @include('partials.icons.rotate-left-icon')
        </button>
      </form>

      <button type="button" class="btn btn-default btn-xs" data-toggle="modal" data-target="#updateComponentPhotoModal" title="Edit caption">
        @include('partials.icons.edit-icon')
      </button>
      <button type="button" class="btn btn-default btn-xs" data-toggle="modal" data-target="#deleteComponentPhotoModal" title="Delete">
        @include('partials.icons.delete-icon')
      </button>

      <form action="/components/photos/{{ $photo->id }}/rotateright" method="post" style="display: inline">
        {{ csrf_field() }}
        <input type="hidden" name="_method" value="put">
        <button type="submit" class="btn btn-default btn-xs" title="Rotate right">
          @include('partials.icons.rotate-right-icon')
        </button>
      </form>

      <hr>
    @endcan

    <!-- BEGIN PHOTO META -->
    <p><small>{{ $photo->caption }}</small><br>
    <small><strong>Added By: </strong>{{ $photo->addedBy ? $photo->addedBy->full_name : '' }}<br>
    <strong>Added: </strong>{{ $photo->formatted_created_at }}<br>
    <strong>File Size: </strong>{{ $photo->getFilesize() }}<br></small></p>

  </div>
</div> <!-- END CONTAINER -->

@can('Edit Component')
  @include('partials.modals.edit_component_photo')
  @include('partials.modals.delete_component_photo')
@endcan

@stop
