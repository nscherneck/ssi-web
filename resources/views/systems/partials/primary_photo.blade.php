{{-- The System's photos, to the left of the System page's panel: the primary photo (the chosen
     one, or the newest) large, and every photo as a thumbnail underneath. Clicking a thumbnail
     shows that photo large (without JavaScript it opens the photo's page). The column is as wide
     as the large photo; w-0 min-w-full keeps the caption and thumbnails from widening it. --}}
<section aria-label="Photos" class="min-w-0" id="system-photo-viewer">
  <figure class="overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs">
    <a href="{{ $primaryPhoto->pathToSystemPhoto() }}" title="Open photo" class="block p-3" data-viewer-link>
      <img src="{{ $primaryPhoto->url() }}"
           alt="{{ $primaryPhoto->caption ?: $system->name }}" data-viewer-image
           class="mx-auto block max-h-[420px] w-auto max-w-full rounded-lg object-contain
                  xl:h-[26rem] xl:max-h-none xl:max-w-[min(30rem,34vw)] xl:object-cover">
    </a>
    <figcaption class="flex w-0 min-w-full items-start justify-between gap-3 border-t border-base-300 px-4 py-3 text-xs">
      <span class="min-w-0 text-base-content/70" data-viewer-caption>{{ $primaryPhoto->caption ?: $system->name }}</span>
      @if ($primaryPhoto && $photos->count() > 1)
        <span class="badge badge-warning badge-sm flex-none gap-1" data-viewer-primary>
          @include('partials.icon', ['name' => 'star-fill', 'iconSize' => 10]) Primary
        </span>
      @endif
    </figcaption>
    @if ($photos->count() > 1)
      <div class="w-0 min-w-full border-t border-base-300 p-3">
        <div class="grid grid-cols-4 gap-2 sm:grid-cols-6 xl:grid-cols-4">
          @foreach ($photos as $photo)
            @php $isShown = $photo->id === $primaryPhoto->id; @endphp
            <a href="{{ $photo->pathToSystemPhoto() }}" data-viewer-thumb
               data-full="{{ $photo->url() }}" data-caption="{{ $photo->caption ?: $system->name }}"
               data-primary="{{ $isShown ? '1' : '0' }}" aria-current="{{ $isShown ? 'true' : 'false' }}"
               class="block aspect-square overflow-hidden rounded-md border border-base-300 bg-base-200 opacity-70 hover:opacity-100 aria-[current=true]:opacity-100 aria-[current=true]:ring-2 aria-[current=true]:ring-primary">
              <img src="{{ $photo->thumbnailUrl() }}" alt="{{ $photo->caption }}" loading="lazy" class="h-full w-full object-cover">
            </a>
          @endforeach
        </div>
        <a href="?tab=photos" data-open-tab="photos" class="ssi-link mt-2 inline-block text-xs">Manage photos</a>
      </div>
    @endif
  </figure>
</section>

@if ($photos->count() > 1)
  @push('scripts')
    <script>
      // Show a clicked thumbnail as the large photo. Ctrl/cmd-click still opens its page.
      (function () {
        var viewer = document.getElementById('system-photo-viewer');
        if (!viewer) { return; }
        var image = viewer.querySelector('[data-viewer-image]');
        var link = viewer.querySelector('[data-viewer-link]');
        var caption = viewer.querySelector('[data-viewer-caption]');
        var primary = viewer.querySelector('[data-viewer-primary]');
        var thumbs = viewer.querySelectorAll('[data-viewer-thumb]');
        thumbs.forEach(function (thumb) {
          thumb.addEventListener('click', function (e) {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) { return; }
            e.preventDefault();
            image.src = thumb.getAttribute('data-full');
            image.alt = thumb.getAttribute('data-caption');
            link.href = thumb.getAttribute('href');
            caption.textContent = thumb.getAttribute('data-caption');
            if (primary) { primary.hidden = thumb.getAttribute('data-primary') !== '1'; }
            thumbs.forEach(function (t) { t.setAttribute('aria-current', t === thumb ? 'true' : 'false'); });
          });
        });
      })();
    </script>
  @endpush
@endif
