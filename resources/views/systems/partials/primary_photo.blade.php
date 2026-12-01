{{-- The System's primary photo (the chosen one, or the newest), on its own to the left of the
     System page's panel. The full gallery is in the panel's Photos section. The column is as
     wide as the photo shown at a fixed height; w-0 min-w-full keeps the caption from widening it. --}}
<section aria-label="Primary photo" class="min-w-0">
  <figure class="overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs">
    <a href="{{ $primaryPhoto->pathToSystemPhoto() }}" title="Open photo" class="block p-3">
      <img src="{{ $primaryPhoto->url() }}"
           alt="{{ $primaryPhoto->caption ?: $system->name }}"
           class="mx-auto block max-h-[420px] w-auto max-w-full rounded-lg object-contain
                  lg:h-[22rem] lg:max-h-none lg:max-w-[min(36rem,34vw)] lg:object-cover">
    </a>
    <figcaption class="flex w-0 min-w-full items-start justify-between gap-3 border-t border-base-300 px-4 py-3 text-xs">
      <span class="min-w-0 text-base-content/70">{{ $primaryPhoto->caption ?: $system->name }}</span>
      @if ($photos->count() > 1)
        <a href="?tab=photos" data-open-tab="photos" class="ssi-link flex-none">All {{ $photos->count() }} photos</a>
      @endif
    </figcaption>
  </figure>
</section>
