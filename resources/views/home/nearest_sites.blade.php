{{-- Five sites nearest the user's current location. Filled in by public/js/nearest-sites.js
     from route('sites.nearest'). If location is already allowed for this site it loads by
     itself; otherwise the user taps the button (so the browser doesn't prompt on every visit). --}}
<div id="nearest-sites" data-url="{{ route('sites.nearest') }}" style="margin-bottom: 10px;">
  <h5>
    Nearest Sites
    <small>
      <button type="button" class="btn btn-link btn-xs js-nearest-refresh" style="padding: 0 4px; display: none;">refresh</button>
    </small>
  </h5>

  <div class="js-nearest-prompt">
    <button type="button" class="btn btn-default btn-sm js-nearest-find">
      @include('partials.icon', ['name' => 'site', 'iconClass' => 'text-info'])
      Find sites near me
    </button>
  </div>

  <div class="js-nearest-status text-muted small" style="display: none; margin-bottom: 10px;"></div>

  <div class="list-group js-nearest-list" style="display: none; margin-bottom: 6px;"></div>

  {{-- Site icon, cloned into each row by the script. --}}
  <template class="js-nearest-icon">@include('partials.icon', ['name' => 'site', 'iconClass' => 'text-info'])</template>

  <div class="js-nearest-footnote text-muted small" style="display: none; margin-bottom: 10px;"></div>
</div>
<script src="/js/nearest-sites.js?v=2"></script>
