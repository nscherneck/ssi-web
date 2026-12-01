{{-- Photo thumbnails of a System, with Make Primary. Needs $photos and $primaryPhoto. --}}
@if ($photos->count())
  <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
    @foreach ($photos as $photo)
      @php $isPrimary = $photos->count() > 1 && $primaryPhoto && $photo->id === $primaryPhoto->id; @endphp
      <div class="flex flex-col gap-1">
        <a href="{{ $photo->pathToSystemPhoto() }}" class="group relative block aspect-[4/3] overflow-hidden rounded-lg border bg-base-200 {{ $isPrimary ? 'border-warning ring-2 ring-warning/40' : 'border-base-300' }}">
          <img src="{{ config('constants.PHOTO.thumbnail-url') }}{{ $photo->file_name }}.{{ $photo->ext }}"
               alt="{{ $photo->caption }}" loading="lazy"
               class="h-full w-full object-cover transition-transform group-hover:scale-[1.03]">
          @if ($isPrimary)
            <span class="badge badge-warning badge-sm absolute left-1.5 top-1.5 gap-1">
              @include('partials.icon', ['name' => 'star-fill', 'iconSize' => 11]) Primary
            </span>
          @endif
        </a>
        @if ($photo->caption)
          <span class="line-clamp-2 text-xs">{{ $photo->caption }}</span>
        @endif
        {{-- No file size here: that is a storage request per photo on every page load. --}}
        <span class="flex items-center justify-end gap-2 text-xs text-base-content/50">
          @if ($photos->count() > 1 && ! $isPrimary)
            @can('Edit System')
              <form method="POST" action="/systems/photos/{{ $photo->id }}/primary">
                {{ csrf_field() }}
                {{ method_field('PUT') }}
                <button type="submit" class="btn btn-ghost btn-xs gap-1 px-1.5 text-base-content/60"
                        title="Show this photo at the top of the page">
                  @include('partials.icon', ['name' => 'star', 'iconSize' => 12]) Make Primary
                </button>
              </form>
            @endcan
          @endif
        </span>
      </div>
    @endforeach
  </div>
@else
  <p class="text-sm text-base-content/60">No photos yet.</p>
@endif
