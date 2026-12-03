{{--
  Filter that takes several values: a dropdown of checkboxes sent as name[]=a&name[]=b.
  Nothing ticked means "any". Works with public/js/live-filter.js (each tick reloads the results).
  Needs: $msName (e.g. 'status'), $msLabel, $msAny ("Any status"), $msOptions ([value => label]).
  The ticked values come from the query string (a single ?status=Open counts too).
--}}
@php
  $msPicked = array_map('strval', (array) request($msName, []));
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
      // Multi-select filters: show the ticked choices in the closed box, close on outside click.
      (function () {
        function refresh() {
          document.querySelectorAll('[data-multi-select]').forEach(function (box) {
            var picked = Array.prototype.filter.call(box.querySelectorAll('input[type=checkbox]'), function (c) { return c.checked; })
              .map(function (c) { return c.parentNode.textContent.trim(); });
            box.querySelector('[data-multi-select-text]').textContent = picked.length ? picked.join(', ') : box.getAttribute('data-any');
          });
        }
        document.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('[data-multi-select]')) { refresh(); } });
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
