{{--
  Filter that takes several values: a dropdown of checkboxes sent as name[]=a&name[]=b.
  The first box, "All", has no name so it is never sent: it shows ticked when nothing else is,
  ticking it unticks the rest, and ticking anything else unticks it. Nothing sent means all.
  Works with public/js/live-filter.js (each tick reloads the results).
  Needs: $msName (e.g. 'status'), $msLabel, $msOptions ([value => label]); optional $msAny (default "All").
  The ticked values come from the query string (a single ?status=Open counts too).
--}}
@php
  $msPicked = array_map('strval', (array) request($msName, []));
  $msAny = $msAny ?? 'All';
  $msPickedLabels = [];
  foreach ($msOptions as $msValue => $msText) {
      if (in_array((string) $msValue, $msPicked, true)) { $msPickedLabels[] = $msText; }
  }
@endphp
<div class="flex flex-col gap-1">
  <span class="text-sm font-medium" id="ms-label-{{ $msName }}">{{ $msLabel }}</span>
  <details class="dropdown w-full" data-multi-select data-any="{{ $msAny }}">
    <summary class="select select-sm w-full cursor-pointer list-none" aria-labelledby="ms-label-{{ $msName }}">
      <span class="truncate" data-multi-select-text>{{ count($msPickedLabels) ? implode(', ', $msPickedLabels) : $msAny }}</span>
    </summary>
    <div class="dropdown-content z-30 mt-1 max-h-72 w-full min-w-48 overflow-y-auto rounded-box border border-base-300 bg-base-100 p-1.5 shadow-lg">
      <label class="flex cursor-pointer items-center gap-2 rounded-field border-b border-base-200 px-2 py-1.5 text-sm font-medium hover:bg-base-200">
        <input type="checkbox" value="" class="checkbox checkbox-xs" data-multi-select-all @checked(!count($msPickedLabels))>
        <span>All</span>
      </label>
      @forelse ($msOptions as $msValue => $msText)
        <label class="flex cursor-pointer items-center gap-2 rounded-field px-2 py-1.5 text-sm hover:bg-base-200">
          <input type="checkbox" name="{{ $msName }}[]" value="{{ $msValue }}" class="checkbox checkbox-xs"
                 @checked(in_array((string) $msValue, $msPicked, true))>
          <span>{{ $msText }}</span>
        </label>
      @empty
        <p class="px-2 py-1.5 text-sm text-base-content/60">None set up yet.</p>
      @endforelse
    </div>
  </details>
</div>

@once
  @push('scripts')
    <script>
      // Multi-select filters: keep the All box in step, show the ticked choices in the
      // closed box, close on outside click.
      (function () {
        function values(box) { return box.querySelectorAll('input[type=checkbox]:not([data-multi-select-all])'); }
        function refresh() {
          document.querySelectorAll('[data-multi-select]').forEach(function (box) {
            var picked = Array.prototype.filter.call(values(box), function (c) { return c.checked; })
              .map(function (c) { return c.parentNode.textContent.trim(); });
            var all = box.querySelector('[data-multi-select-all]');
            if (all) { all.checked = !picked.length; }
            box.querySelector('[data-multi-select-text]').textContent = picked.length ? picked.join(', ') : box.getAttribute('data-any');
          });
        }
        // Capture phase, so the other boxes are unticked before live-filter reads the form.
        document.addEventListener('change', function (e) {
          var box = e.target.closest && e.target.closest('[data-multi-select]');
          if (!box) { return; }
          if (e.target.hasAttribute('data-multi-select-all')) {
            Array.prototype.forEach.call(values(box), function (c) { c.checked = false; });
          }
          refresh();
        }, true);
        document.addEventListener('live-filter:loaded', refresh);
        document.addEventListener('click', function (e) {
          document.querySelectorAll('[data-multi-select][open]').forEach(function (box) {
            if (!box.contains(e.target)) { box.removeAttribute('open'); }
          });
        });
      })();
    </script>
  @endpush
@endonce
