/*
 * Live filters for server-rendered, sortable tables (ITM, Systems, Sites, Customers, Work Orders, Jobs).
 *
 * The page has one <form data-live-filter> (a normal GET form, so it still works without JS)
 * and one or more [data-live-region] elements with ids. When a filter changes, this fetches
 * the same page with the new query string, swaps in the regions from the response, and puts
 * the query in the address bar, so the URL can be shared or bookmarked and Back works.
 *
 *   - selects and dates reload at once, text and number fields after a short pause
 *   - a[data-live-link] (sort headers, Previous/Next) load in place and add a history entry
 *   - a[data-live-clear] empties the filters (or sets them back to their data-default) but keeps the sort
 *   - empty fields are left out of the URL, and so are hidden fields still at data-default
 *   - multi-selects (partials.tw.multi-select): all ticked sends nothing (or name=any), none
 *     ticked waits for a pick
 *   - after new results are swapped in, document gets a live-filter:loaded event (the /sites map listens)
 */
(function () {
    'use strict';

    var form = document.querySelector('form[data-live-filter]');
    if (!form || !window.fetch || !window.URLSearchParams || !window.history.pushState) { return; }

    var timer = null;
    var seq = 0;
    var current = location.pathname + location.search;

    function regions() {
        return document.querySelectorAll('[data-live-region]');
    }

    function busy(on) {
        Array.prototype.forEach.call(regions(), function (el) {
            el.style.transition = 'opacity 120ms';
            el.style.opacity = on ? '0.55' : '';
            if (on) { el.setAttribute('aria-busy', 'true'); } else { el.removeAttribute('aria-busy'); }
        });
    }

    // Multi-select filters (partials.tw.multi-select): the value checkboxes of one box.
    function multiValues(box) {
        return box.querySelectorAll('input[type=checkbox]:not([data-multi-select-all])');
    }
    function multiFull(box) {
        var boxes = multiValues(box);
        return Array.prototype.every.call(boxes, function (c) { return c.checked; });
    }

    function urlFromForm() {
        var p = new URLSearchParams();
        var fullSent = [];
        Array.prototype.forEach.call(form.elements, function (field) {
            if (!field.name || field.disabled) { return; }
            // A multi-select with every option ticked means no filter: send nothing, or
            // its data-all-value (name=any) when the filter has a default of its own.
            var box = field.type === 'checkbox' && field.closest ? field.closest('[data-multi-select]') : null;
            if (box && multiFull(box)) {
                if (box.hasAttribute('data-all-value') && fullSent.indexOf(box) === -1) {
                    p.append(box.getAttribute('data-name'), box.getAttribute('data-all-value'));
                }
                fullSent.push(box);
                return;
            }
            if ((field.type === 'checkbox' || field.type === 'radio') && !field.checked) { return; }
            var value = (field.value || '').trim();
            if (value === '' || value === field.getAttribute('data-default')) { return; }
            p.append(field.name, value);
        });
        var qs = p.toString();
        return form.getAttribute('action').split('?')[0] + (qs ? '?' + qs : '');
    }

    // Put the form back in step with a URL (after Back/Forward, or a sort link).
    // All values of a field from a URL. For list fields (name[]) this also reads the
    // name[0]=..&name[1]=.. form that server-built sort and page links use.
    function allValues(p, name) {
        if (name.slice(-2) !== '[]') { return p.getAll(name); }
        var base = name.slice(0, -2), out = [];
        p.forEach(function (v, k) {
            if (k === name || k === base || new RegExp('^' + base.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\[\\d*\\]$').test(k)) { out.push(v); }
        });
        return out;
    }

    function syncForm(url) {
        var p = new URL(url, location.href).searchParams;
        Array.prototype.forEach.call(form.elements, function (field) {
            if (!field.name || field.type === 'submit' || field.type === 'button') { return; }
            var value = p.get(field.name);
            if (value === null) { value = field.getAttribute('data-default') || ''; }
            if (field.type === 'checkbox' || field.type === 'radio') {
                field.checked = allValues(p, field.name).indexOf(field.value) !== -1;
            } else {
                field.value = value;
            }
        });
    }

    // history: 'push' adds an entry, 'replace' swaps the current one, null leaves it.
    function load(url, history) {
        if (url === current && history !== null) { return; }
        var id = ++seq;
        clearTimeout(timer);
        busy(true);
        fetch(url, {
            credentials: 'same-origin',
            headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (r) {
                // A redirect elsewhere (signed out, say) or an error: let the browser show it.
                if (!r.ok || new URL(r.url).pathname !== new URL(url, location.href).pathname) {
                    throw new Error('reload');
                }
                return r.text();
            })
            .then(function (html) {
                if (id !== seq) { return; }
                var doc = new DOMParser().parseFromString(html, 'text/html');
                Array.prototype.forEach.call(regions(), function (el) {
                    var fresh = doc.getElementById(el.id);
                    if (fresh) { el.innerHTML = fresh.innerHTML; }
                });
                current = url;
                document.dispatchEvent(new CustomEvent('live-filter:loaded', { detail: { url: url } }));
                if (history === 'push') { window.history.pushState({ liveFilter: true }, '', url); }
                if (history === 'replace') { window.history.replaceState({ liveFilter: true }, '', url); }
                busy(false);
            })
            .catch(function () {
                if (id === seq) { window.location.href = url; }
            });
    }

    function refresh() {
        // A multi-select with nothing ticked waits for a pick (Clear Filters still works).
        var waiting = Array.prototype.some.call(form.querySelectorAll('[data-multi-select]'), function (box) {
            return multiValues(box).length && !Array.prototype.some.call(multiValues(box), function (c) { return c.checked; });
        });
        if (waiting) { return; }
        // Filters change in place (no history entry per keystroke); paging starts over.
        load(urlFromForm(), 'replace');
    }

    function later() {
        clearTimeout(timer);
        timer = setTimeout(refresh, 350);
    }

    function isTyped(field) {
        return field.tagName === 'INPUT' && /^(text|search|number)$/.test(field.type);
    }

    form.addEventListener('input', function (e) { if (isTyped(e.target)) { later(); } });
    form.addEventListener('change', refresh); // typed fields too, on blur (a no-op if already loaded)
    form.addEventListener('submit', function (e) { e.preventDefault(); refresh(); });

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        var a = e.target.closest ? e.target.closest('a[data-live-link], a[data-live-clear]') : null;
        if (!a) { return; }
        e.preventDefault();
        if (a.hasAttribute('data-live-clear')) {
            Array.prototype.forEach.call(form.elements, function (field) {
                if (!field.name || field.type === 'hidden' || field.type === 'submit') { return; }
                if (field.type === 'checkbox' || field.type === 'radio') { field.checked = false; } else { field.value = field.getAttribute('data-default') || ''; }
            });
            load(urlFromForm(), 'push');
            return;
        }
        var url = new URL(a.href, location.href);
        syncForm(url.href);
        load(url.pathname + url.search, 'push');
    });

    window.addEventListener('popstate', function () {
        var url = location.pathname + location.search;
        syncForm(location.href);
        load(url, null);
    });
})();
