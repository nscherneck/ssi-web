<!-- COMPONENT PHOTOS PANEL -->
<div id="photos" class="panel panel-default">
  <div class="panel-heading">
    @include('partials.icons.photo-icon') Photos ({{ $photos->count() }})
  </div>
  <div class="panel-body text-center">

    @foreach ($photos as $photo)
      <div id="system-photo">
        <a href="{{ $photo->pathToComponentPhoto() }}">
          <img src="{{ $photo->thumbnailUrl() }}" alt="{{ $photo->caption ?: $component->model }}">
        </a>
        <br>
        <p>
          <small>
            {{ $photo->caption }}
          </small>
        </p>
      </div>
    @endforeach

  </div>

  <div class="panel-footer text-left">
    @can('Edit Component')
      <button
        type="button"
        class="btn btn-default btn-xs"
        data-toggle="modal"
        data-target="#addComponentPhotoModal">
        @include('partials.icons.add-icon')
      </button>
    @endcan
    @cannot('Edit Component')
      <button type="button" class="btn btn-default btn-xs" disabled>
        @include('partials.icons.add-icon')
      </button>
    @endcannot
  </div>
</div> <!-- ./panel -->
