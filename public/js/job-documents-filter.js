/*
 * Documents tab on a job page: List / Thumbnails switch and instant filter (no reload).
 *
 * View switch: buttons [data-doc-view="list|thumbnails"] show the matching
 * [data-doc-view-panel]. The choice is remembered in this browser (localStorage).
 *
 * Filter (shown with 2+ documents):
 *   <select data-doc-filter-category>  value '' = all, 'none' = no category, else category id
 *   <input type="search" data-doc-filter-search>
 *   [data-doc-filter-list] > [data-doc-category="3 or empty"]   one list per view
 *   [data-doc-filter-empty]   shown when nothing matches
 *   [data-doc-filter-count]   "N of M" while a filter is on
 * The search matches every typed word (case-insensitive) against each document's text:
 * file name, type, category, description and who added / edited it. Escape clears the box.
 */
(function () {
    'use strict';

    // ---- List / Thumbnails ----
    var KEY = 'ssi.jobDocumentsView';
    var viewButtons = Array.prototype.slice.call(document.querySelectorAll('[data-doc-view]'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-doc-view-panel]'));

    function showView(view) {
        if (!panels.some(function (p) { return p.getAttribute('data-doc-view-panel') === view; })) { view = 'list'; }
        panels.forEach(function (p) { p.hidden = p.getAttribute('data-doc-view-panel') !== view; });
        viewButtons.forEach(function (b) {
            var on = b.getAttribute('data-doc-view') === view;
            b.classList.toggle('btn-active', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    var saved = null;
    try { saved = window.localStorage.getItem(KEY); } catch (e) { /* storage blocked */ }
    if (panels.length) { showView(saved || 'list'); }
    viewButtons.forEach(function (b) {
        b.addEventListener('click', function () {
            var view = b.getAttribute('data-doc-view');
            showView(view);
            try { window.localStorage.setItem(KEY, view); } catch (e) { /* storage blocked */ }
        });
    });

    // ---- Filter ----
    var search = document.querySelector('[data-doc-filter-search]');
    var category = document.querySelector('[data-doc-filter-category]');
    var lists = Array.prototype.slice.call(document.querySelectorAll('[data-doc-filter-list]'));
    if (!search || !category || !lists.length) { return; }

    var empty = document.querySelector('[data-doc-filter-empty]');
    var count = document.querySelector('[data-doc-filter-count]');

    function norm(s) {
        return (s || '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    var groups = lists.map(function (list) {
        var items = Array.prototype.slice.call(list.querySelectorAll('[data-doc-category]'));
        return { items: items, texts: items.map(function (li) { return norm(li.textContent); }) };
    });

    function apply() {
        var words = norm(search.value).split(' ').filter(Boolean);
        var cat = category.value;
        var shown = 0;
        groups.forEach(function (g, gi) {
            g.items.forEach(function (li, i) {
                var docCat = li.getAttribute('data-doc-category');
                var catHit = cat === '' || (cat === 'none' ? docCat === '' : docCat === cat);
                var hit = catHit && words.every(function (w) { return g.texts[i].indexOf(w) !== -1; });
                li.hidden = !hit;
                if (hit && gi === 0) { shown++; }
            });
        });
        if (empty) { empty.hidden = shown > 0; }
        if (count) {
            count.hidden = !(words.length > 0 || cat !== '');
            count.textContent = shown + ' of ' + groups[0].items.length;
        }
    }

    search.addEventListener('input', apply);
    category.addEventListener('change', apply);
    search.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && search.value !== '') { search.value = ''; apply(); }
    });
    apply();
})();
