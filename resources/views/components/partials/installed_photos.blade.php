{{--
  Photos of the systems this component is installed in (system photos, not
  the component's own uploads). Needs: $installedPhotos (paginator), $component.
--}}
@component('ui.card', ['id' => 'installed-photos', 'title' => 'Photos where installed', 'icon' => 'camera', 'count' => $installedPhotos->total()])
  <p class="mb-3 text-xs text-base-content/60">
    System photos from every system this {{ $component->model }} is attached to, newest first.
  </p>

  <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
    @foreach ($installedPhotos as $installedPhoto)
      @php
        $photoSystem = $installedPhoto->photoable;
        $photoSite = $photoSystem ? $photoSystem->site : null;
        $photoCustomer = $photoSite ? $photoSite->customer : null;
      @endphp
      <figure class="flex min-w-0 flex-col gap-1">
        <a href="{{ $installedPhoto->pathToSystemPhoto() }}" class="group block aspect-[4/3] overflow-hidden rounded-lg border border-base-300 bg-base-200"
           title="{{ $installedPhoto->caption }}">
          <img src="{{ $installedPhoto->thumbnailUrl() }}" alt="{{ $installedPhoto->caption ?: ($photoSystem ? $photoSystem->name : 'System photo') }}" loading="lazy"
               class="h-full w-full object-cover transition-transform group-hover:scale-[1.03]">
        </a>
        <figcaption class="min-w-0 text-xs leading-snug">
          @if ($photoSystem)
            <a href="{{ $photoSystem->path() }}" class="ssi-link block truncate font-medium">{{ $photoSystem->name }}</a>
          @endif
          <span class="block truncate text-base-content/60">
            {{ $photoCustomer ? $photoCustomer->name : '' }}{{ $photoCustomer && $photoSite ? ' › ' : '' }}{{ $photoSite ? $photoSite->name : '' }}
          </span>
        </figcaption>
      </figure>
    @endforeach
  </div>

  @if ($installedPhotos->lastPage() > 1)
    <nav class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm" aria-label="Photo pages">
      <span class="text-base-content/60">
        {{ $installedPhotos->firstItem() }}–{{ $installedPhotos->lastItem() }} of {{ number_format($installedPhotos->total()) }}
      </span>
      <div class="join">
        <a href="{{ $installedPhotos->previousPageUrl() ?: '#' }}" class="btn btn-sm join-item {{ $installedPhotos->onFirstPage() ? 'btn-disabled' : '' }}">Previous</a>
        <span class="btn btn-sm join-item pointer-events-none">Page {{ $installedPhotos->currentPage() }} of {{ $installedPhotos->lastPage() }}</span>
        <a href="{{ $installedPhotos->nextPageUrl() ?: '#' }}" class="btn btn-sm join-item {{ $installedPhotos->hasMorePages() ? '' : 'btn-disabled' }}">Next</a>
      </div>
    </nav>
  @endif
@endcomponent
