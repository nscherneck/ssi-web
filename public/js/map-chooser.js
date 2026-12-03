/*
 * Map app chooser for "Directions" links.
 *
 * Web pages can't make iOS show its own "open with" prompt for a location, so this shows a
 * small chooser instead: Apple Maps, Google Maps or Waze. The app picked last is listed
 * first (remembered in localStorage on this device). Links marked with class
 * "js-map-chooser" and data-lat / data-lon attributes (or a data-address, for places with no
 * coordinates, such as contractors) get the chooser; without JavaScript they still open
 * Google Maps.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'ssi.mapApp';

    // Each url() gets a destination: { lat, lon } (already URL-encoded) or { address } (encoded).
    var APPS = [
        { id: 'apple', label: 'Apple Maps', url: function (d) {
            return 'https://maps.apple.com/?daddr=' + (d.address || d.lat + ',' + d.lon);
        } },
        { id: 'google', label: 'Google Maps', url: function (d) {
            return 'https://www.google.com/maps/dir/?api=1&destination=' + (d.address || d.lat + ',' + d.lon);
        } },
        { id: 'waze', label: 'Waze', url: function (d) {
            return d.address
                ? 'https://waze.com/ul?q=' + d.address + '&navigate=yes'
                : 'https://waze.com/ul?ll=' + d.lat + ',' + d.lon + '&navigate=yes';
        } }
    ];

    var isMobile = /iPhone|iPad|iPod|Android/i.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1); // iPadOS

    function getLast() {
        try { return window.localStorage.getItem(STORAGE_KEY); } catch (e) { return null; }
    }

    function setLast(id) {
        try { window.localStorage.setItem(STORAGE_KEY, id); } catch (e) { /* ignore */ }
    }

    function orderedApps() {
        var last = getLast();
        var list = APPS.slice();
        list.sort(function (a, b) {
            return (b.id === last) - (a.id === last);
        });
        return list;
    }

    var dialog = null;

    function close() {
        if (dialog) {
            if (dialog.open && dialog.close) { dialog.close(); }
            if (dialog.parentNode) { dialog.parentNode.removeChild(dialog); }
            dialog = null;
        }
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text) { node.textContent = text; }
        return node;
    }

    function icon(paths, size) {
        var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('width', size || 16);
        svg.setAttribute('height', size || 16);
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        svg.innerHTML = paths;
        return svg;
    }

    var ICON_CLOSE = '<path d="M6 6l12 12M18 6 6 18"/>';
    var ICON_DIRECTIONS = '<path d="M12 2 22 12 12 22 2 12z"/><path d="M9 14v-3h5"/><path d="m12 8.5 2.5 2.5L12 13.5"/>';
    var ICON_EXTERNAL = '<path d="M14 4h6v6"/><path d="M20 4 11 13"/><path d="M18 14v6H4V6h6"/>';

    // Same look as the site's other dialogs (resources/views/ui/modal.blade.php):
    // a daisyUI <dialog class="modal">, bottom sheet on phones, centred on wider screens.
    function open(dest) {
        close();
        var last = getLast();

        dialog = el('dialog', 'modal modal-bottom sm:modal-middle');
        dialog.setAttribute('aria-label', 'Get directions');

        var box = el('div', 'modal-box sm:max-w-sm');
        box.style.paddingBottom = 'calc(1.5rem + env(safe-area-inset-bottom, 0px))';

        var head = el('div', 'mb-1 flex items-center justify-between gap-3');
        var title = el('h3', 'flex items-center gap-2 text-lg font-semibold');
        var titleIcon = el('span', 'text-info');
        titleIcon.appendChild(icon(ICON_DIRECTIONS, 20));
        title.appendChild(titleIcon);
        title.appendChild(document.createTextNode('Get Directions'));
        var x = el('button', 'btn btn-ghost btn-sm btn-square');
        x.type = 'button';
        x.setAttribute('aria-label', 'Close');
        x.appendChild(icon(ICON_CLOSE));
        x.addEventListener('click', close);
        head.appendChild(title);
        head.appendChild(x);
        box.appendChild(head);
        box.appendChild(el('p', 'mb-4 text-sm text-base-content/60', 'Open the route in your maps app.'));

        var list = el('div', 'flex flex-col gap-2');
        orderedApps().forEach(function (app) {
            var isLast = app.id === last;
            var a = el('a', 'btn justify-between ' + (isLast ? 'btn-primary' : ''));
            a.href = app.url(dest);
            // On phones, open in place so iOS/Android hand off to the app without leaving a
            // blank tab behind. On desktop, open a new tab like the old link did.
            if (!isMobile) {
                a.target = '_blank';
                a.rel = 'noopener';
            }
            a.appendChild(el('span', '', app.label));
            var right = el('span', 'flex items-center gap-2 text-xs font-normal opacity-80');
            if (isLast) { right.appendChild(document.createTextNode('Last Used')); }
            right.appendChild(icon(ICON_EXTERNAL, 14));
            a.appendChild(right);
            a.addEventListener('click', function () {
                setLast(app.id);
                setTimeout(close, 0);
            });
            list.appendChild(a);
        });
        box.appendChild(list);

        var actions = el('div', 'mt-4 flex justify-end');
        var cancel = el('button', 'btn', 'Cancel');
        cancel.type = 'button';
        cancel.addEventListener('click', close);
        actions.appendChild(cancel);
        box.appendChild(actions);

        dialog.appendChild(box);

        // Clicking outside the box closes it, as on the other dialogs.
        var backdrop = el('form', 'modal-backdrop');
        backdrop.method = 'dialog';
        var backdropButton = el('button', '', 'close');
        backdrop.appendChild(backdropButton);
        dialog.appendChild(backdrop);

        dialog.addEventListener('close', function () { setTimeout(close, 0); });
        document.body.appendChild(dialog);
        dialog.showModal(); // Esc closes it too
    }

    document.addEventListener('click', function (e) {
        var target = e.target;
        while (target && target !== document) {
            if (target.classList && target.classList.contains('js-map-chooser')) {
                var lat = (target.getAttribute('data-lat') || '').trim();
                var lon = (target.getAttribute('data-lon') || '').trim();
                var address = (target.getAttribute('data-address') || '').trim();
                if ((!lat || !lon) && !address) { return; } // fall back to the plain link
                // Let ctrl/cmd-click and middle-click behave like a normal link.
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) { return; }
                e.preventDefault();
                open(lat && lon
                    ? { lat: encodeURIComponent(lat), lon: encodeURIComponent(lon) }
                    : { address: encodeURIComponent(address) });
                return;
            }
            target = target.parentNode;
        }
    });
})();
