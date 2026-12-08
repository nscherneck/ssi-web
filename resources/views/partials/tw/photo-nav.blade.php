{{--
  Previous / Next arrows over a single photo, for moving through the other photos of the same
  System / Component (gallery order, see Photo::neighbours). Include inside the `relative` box
  that holds the image. Needs $photoNav. The left/right arrow keys and a swipe on phones do the same.
--}}
@if ($photoNav['total'] > 1)
  @foreach (['previous' => ['chevron-left', 'left-2 sm:left-4', 'Previous Photo'], 'next' => ['chevron-right', 'right-2 sm:right-4', 'Next Photo']] as $navDir => [$navIcon, $navSide, $navLabel])
    @if ($photoNav[$navDir])
      <a href="{{ $photoNav[$navDir]->pagePath() }}" data-photo-nav="{{ $navDir }}"
         class="btn btn-circle absolute top-1/2 {{ $navSide }} -translate-y-1/2 border-0 bg-base-100/80 shadow-md backdrop-blur-sm hover:bg-base-100"
         title="{{ $navLabel }}" aria-label="{{ $navLabel }}">
        @include('partials.icon', ['name' => $navIcon, 'iconSize' => 20])
      </a>
    @endif
  @endforeach

  @push('scripts')
  <script>
    (function () {
      function go(dir) {
        var link = document.querySelector('[data-photo-nav="' + dir + '"]');
        if (link) window.location.href = link.href;
      }
      document.addEventListener('keydown', function (e) {
        if (e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
        var t = e.target;
        if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) return;
        if (document.querySelector('dialog[open]')) return;
        if (e.key === 'ArrowLeft') go('previous');
        if (e.key === 'ArrowRight') go('next');
      });
      // Swipe left / right on the photo (phones).
      var box = document.querySelector('[data-photo-nav]').parentElement, x0 = null, y0 = null;
      box.addEventListener('touchstart', function (e) {
        if (e.touches.length !== 1) { x0 = null; return; }
        x0 = e.touches[0].clientX; y0 = e.touches[0].clientY;
      }, { passive: true });
      box.addEventListener('touchend', function (e) {
        if (x0 === null) return;
        var dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
        x0 = null;
        if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) go(dx > 0 ? 'previous' : 'next');
      });
    })();
  </script>
  @endpush
@endif
