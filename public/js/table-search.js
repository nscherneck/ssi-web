/*
 * Instant search over a table that is already on the page (no reload).
 *
 *   <input type="search" data-table-search="#some-tbody">
 *
 * Each <tr> in the target is shown or hidden by whether its text contains every word typed
 * (case-insensitive). Cells marked data-table-search-skip (buttons) are not searched. A row with data-table-search-empty is shown only when nothing matches.
 * Escape clears the box.
 */
(function () {
    'use strict';

    function norm(s) {
        return (s || '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    Array.prototype.forEach.call(document.querySelectorAll('input[data-table-search]'), function (input) {
        var body = document.querySelector(input.getAttribute('data-table-search'));
        if (!body) { return; }
        var rows = Array.prototype.filter.call(body.rows, function (r) { return !r.hasAttribute('data-table-search-empty'); });
        var empty = body.querySelector('[data-table-search-empty]');
        var texts = rows.map(function (r) {
            return norm(Array.prototype.filter.call(r.cells, function (c) { return !c.hasAttribute('data-table-search-skip'); })
                .map(function (c) { return c.textContent; }).join(' '));
        });

        function apply() {
            var words = norm(input.value).split(' ').filter(Boolean);
            var shown = 0;
            rows.forEach(function (row, i) {
                var hit = words.every(function (w) { return texts[i].indexOf(w) !== -1; });
                row.hidden = !hit;
                if (hit) { shown++; }
            });
            if (empty) { empty.hidden = shown > 0; }
        }

        input.addEventListener('input', apply);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && input.value !== '') { input.value = ''; apply(); }
        });
        apply();
    });
})();
