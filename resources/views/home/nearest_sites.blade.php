{{-- Five sites nearest the user's current location. Filled in by public/js/nearest-sites.js
     from route('sites.nearest'). If location is already allowed for this site it loads by
     itself; otherwise the user taps the button (so the browser doesn't prompt on every visit). --}}
<section id="nearest-sites" data-url="{{ route('sites.nearest') }}" aria-labelledby="h-nearest">
  <h2 id="h-nearest" class="section-title">
    Nearest Sites
    <button type="button" class="aside ssi-link js-nearest-refresh inline-flex items-center gap-1" hidden>
      @include('partials.icon', ['name' => 'refresh', 'iconSize' => 13]) refresh
    </button>
  </h2>

  <div class="js-nearest-prompt">
    <button type="button" class="btn border-base-300 bg-base-100 js-nearest-find">
      @include('partials.icon', ['name' => 'site', 'iconClass' => 'text-info'])
      Find Sites Near Me
    </button>
  </div>

  <div class="js-nearest-status text-sm" hidden></div>

  <div class="js-nearest-list overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs" hidden></div>

  {{-- Icons cloned into each row by the script. --}}
  <template class="js-nearest-icon">@include('partials.icon', ['name' => 'site'])</template>
  <template class="js-nearest-dir-icon">@include('partials.icon', ['name' => 'directions', 'iconSize' => 15])</template>

  <p class="js-nearest-footnote mt-2 text-xs text-base-content/60" hidden></p>
</section>
@push('scripts')
  <script src="{{ versioned_asset('js/nearest-sites.js') }}"></script>
@endpush
