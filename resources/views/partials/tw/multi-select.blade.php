{{--
  Filter that takes several values: a dropdown of checkboxes sent as name[]=a&name[]=b.
  The first box, "All", ticks or unticks every option, so a user can tick All and then untick
  what they don't want. When every option is ticked nothing is sent (no filter), or, on a
  filter with a default, name=any. While nothing at all is ticked the results wait for a pick.
  Works with public/js/live-filter.js (each change reloads the results).

  Needs: $msName (e.g. 'status'), $msLabel, $msOptions ([value => label]).
  Optional: $msDefault (values ticked when the URL has none, e.g. ['Open'] on /workorders;
  without it, no value in the URL means All).
  The ticked values come from the query string (a single ?status=Open counts too, and
  ?status=any means All).
--}}
@php
  $msDefault = isset($msDefault) ? array_map('strval', (array) $msDefault) : null;
  $msAllValues = array_map('strval', array_keys($msOptions));
  $msRaw = request($msName);
  $msPicked = $msRaw === null || $msRaw === '' || $msRaw === []
      ? ($msDefault ?? $msAllValues)
      : array_map('strval', (array) $msRaw);
  if (in_array('any', $msPicked, true) || ! array_intersect($msPicked, $msAllValues)) { $msPicked = $msAllValues; }
  $msPicked = array_values(array_intersect($msAllValues, $msPicked));
  $msFull = count($msPicked) === count($msAllValues);
  $msPickedLabels = [];
  foreach ($msOptions as $msValue => $msText) {
      if (in_array((string) $msValue, $msPicked, true)) { $msPickedLabels[] = $msText; }
  }
@endphp
<div class="flex flex-col gap-1">
  <span class="text-sm font-medium" id="ms-label-{{ $msName }}">{{ $msLabel }}</span>
  <details class="dropdown w-full" data-multi-select data-name="{{ $msName }}"
           @if ($msDefault !== null) data-all-value="any" data-default="{{ json_encode($msDefault) }}" @endif>
    <summary class="select select-sm w-full cursor-pointer list-none" aria-labelledby="ms-label-{{ $msName }}">
      <span class="truncate" data-multi-select-text>{{ $msFull ? 'All' : implode(', ', $msPickedLabels) }}</span>
    </summary>
    <div class="dropdown-content z-30 mt-1 max-h-72 w-full min-w-48 overflow-y-auto rounded-box border border-base-300 bg-base-100 p-1.5 shadow-lg">
      @if (count($msOptions))
        <label class="flex cursor-pointer items-center gap-2 rounded-field border-b border-base-200 px-2 py-1.5 text-sm font-medium hover:bg-base-200">
          <input type="checkbox" value="" class="checkbox checkbox-xs" data-multi-select-all @checked($msFull)>
          <span>All</span>
        </label>
      @endif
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
      // Multi-select filters: All ticks or unticks every option, the closed box names what is
      // ticked, and after each reload the boxes follow the URL. Close on outside click.
      (function () {
        function values(box) { return box.querySelectorAll('input[type=checkbox]:not([data-multi-select-all])'); }
        function label(box) {
          var boxes = values(box), picked = [];
          Array.prototype.forEach.call(boxes, function (c) { if (c.checked) { picked.push(c.parentNode.textContent.trim()); } });
          var all = box.querySelector('[data-multi-select-all]');
          if (all) { all.checked = boxes.length > 0 && picked.length === boxes.length; }
          box.querySelector('[data-multi-select-text]').textContent =
            picked.length === boxes.length ? 'All' : (picked.length ? picked.join(', ') : 'None picked');
        }
        // Tick the boxes the URL asks for (same rules as the server: none = default or all, any = all).
        function follow(box, url) {
          var name = box.getAttribute('data-name'), p = new URL(url, location.href).searchParams, wanted = [];
          p.forEach(function (v, k) { if (k === name || k === name + '[]' || k.indexOf(name + '[') === 0) { wanted.push(v); } });
          var boxes = values(box), known = Array.prototype.map.call(boxes, function (c) { return c.value; });
          if (!wanted.length && box.hasAttribute('data-default')) { wanted = JSON.parse(box.getAttribute('data-default')); }
          if (!wanted.length || wanted.indexOf('any') !== -1 || !wanted.some(function (v) { return known.indexOf(v) !== -1; })) { wanted = known; }
          Array.prototype.forEach.call(boxes, function (c) { c.checked = wanted.indexOf(c.value) !== -1; });
          label(box);
        }
        // Capture phase, so the boxes are set before live-filter reads the form.
        document.addEventListener('change', function (e) {
          var box = e.target.closest && e.target.closest('[data-multi-select]');
          if (!box) { return; }
          if (e.target.hasAttribute('data-multi-select-all')) {
            var on = e.target.checked;
            Array.prototype.forEach.call(values(box), function (c) { c.checked = on; });
          }
          label(box);
        }, true);
        document.addEventListener('live-filter:loaded', function (e) {
          document.querySelectorAll('[data-multi-select]').forEach(function (box) { follow(box, e.detail && e.detail.url ? e.detail.url : location.href); });
        });
        document.addEventListener('click', function (e) {
          document.querySelectorAll('[data-multi-select][open]').forEach(function (box) {
            if (!box.contains(e.target)) { box.removeAttribute('open'); }
          });
        });
      })();
    </script>
  @endpush
@endonce
