/*
 * Instant filter for the Documents tab on a job page (no reload).
 *
 *   <select data-doc-filter-category>  value '' = all, 'none' = no category, else category id
 *   <input type="search" data-doc-filter-search>
 *   <ul data-doc-filter-list> <li data-doc-category="3 or empty"> ... </li> </ul>
 *   <p data-doc-filter-empty hidden>       shown when nothing matches
 *   <span data-doc-filter-count>           "N of M" while a filter is on
 *
 * The search matches every typed word (case-insensitive) against each document's text:
 * file name, category, description and who added / edited it. Escape clears the box.
 */
(function () {
    'use strict';

    var list = document.querySelector('[data-doc-filter-list]');
    var search = document.querySelector('[data-doc-filter-search]');
    var category = document.querySelector('[data-doc-filter-category]');
    if (!list || !search || !category) { return; }

    var empty = document.querySelector('[data-doc-filter-empty]');
    var count = document.querySelector('[data-doc-filter-count]');
    var items = Array.prototype.slice.call(list.querySelectorAll('[data-doc-category]'));

    function norm(s) {
        return (s || '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    var texts = items.map(function (li) { return norm(li.textContent); });

    function apply() {
        var words = norm(search.value).split(' ').filter(Boolean);
        var cat = category.value;
        var shown = 0;
        items.forEach(function (li, i) {
            var docCat = li.getAttribute('data-doc-category');
            var catHit = cat === '' || (cat === 'none' ? docCat === '' : docCat === cat);
            var hit = catHit && words.every(function (w) { return texts[i].indexOf(w) !== -1; });
            li.hidden = !hit;
            if (hit) { shown++; }
        });
        if (empty) { empty.hidden = shown > 0; }
        if (count) {
            var filtering = words.length > 0 || cat !== '';
            count.hidden = !filtering;
            count.textContent = shown + ' of ' + items.length;
        }
    }

    search.addEventListener('input', apply);
    category.addEventListener('change', apply);
    search.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && search.value !== '') { search.value = ''; apply(); }
    });
    apply();
})();
