/*
 * Map app chooser for "Directions" links.
 *
 * Web pages can't make iOS show its own "open with" prompt for a location, so this shows a
 * small chooser instead: Apple Maps, Google Maps or Waze. The app picked last is listed
 * first (remembered in localStorage on this device). Links marked with class
 * "js-map-chooser" and data-lat / data-lon attributes get the chooser; without JavaScript
 * they still open Google Maps.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'ssi.mapApp';

    var APPS = [
        { id: 'apple', label: 'Apple Maps', url: function (lat, lon) {
            return 'https://maps.apple.com/?daddr=' + lat + ',' + lon;
        } },
        { id: 'google', label: 'Google Maps', url: function (lat, lon) {
            return 'https://www.google.com/maps/dir/?api=1&destination=' + lat + ',' + lon;
        } },
        { id: 'waze', label: 'Waze', url: function (lat, lon) {
            return 'https://waze.com/ul?ll=' + lat + ',' + lon + '&navigate=yes';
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

    var overlay = null;

    function close() {
        if (overlay) {
            overlay.parentNode.removeChild(overlay);
            overlay = null;
            document.removeEventListener('keydown', onKey);
        }
    }

    function onKey(e) {
        if (e.key === 'Escape' || e.keyCode === 27) { close(); }
    }

    function el(tag, style, text) {
        var node = document.createElement(tag);
        if (style) { node.style.cssText = style; }
        if (text) { node.textContent = text; }
        return node;
    }

    function open(lat, lon) {
        close();
        var last = getLast();

        overlay = el('div',
            'position:fixed;top:0;right:0;bottom:0;left:0;z-index:10000;' +
            'background:rgba(0,0,0,0.45);display:flex;align-items:flex-end;justify-content:center;');
        if (!isMobile) { overlay.style.alignItems = 'center'; }
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) { close(); }
        });

        var sheet = el('div',
            'background:#fff;width:100%;max-width:360px;margin:12px;border-radius:12px;' +
            'padding:12px;box-shadow:0 6px 24px rgba(0,0,0,0.25);font-size:16px;');
        sheet.setAttribute('role', 'dialog');
        sheet.setAttribute('aria-label', 'Open directions in');

        sheet.appendChild(el('div',
            'text-align:center;color:#777;font-size:13px;padding:4px 0 10px;', 'Open directions in'));

        orderedApps().forEach(function (app) {
            var a = el('a',
                'display:block;text-align:center;padding:14px;margin-bottom:8px;border-radius:8px;' +
                'background:#f2f2f2;color:#0a63c9;text-decoration:none;font-weight:600;', app.label);
            a.href = app.url(lat, lon);
            // On phones, open in place so iOS/Android hand off to the app without leaving a
            // blank tab behind. On desktop, open a new tab like the old link did.
            if (!isMobile) {
                a.target = '_blank';
                a.rel = 'noopener';
            }
            if (app.id === last) {
                a.appendChild(el('span', 'display:block;font-weight:400;font-size:12px;color:#888;', 'Last used'));
            }
            a.addEventListener('click', function () {
                setLast(app.id);
                setTimeout(close, 0);
            });
            sheet.appendChild(a);
        });

        var cancel = el('button',
            'display:block;width:100%;padding:12px;border:0;border-radius:8px;background:#fff;' +
            'color:#333;font-size:16px;', 'Cancel');
        cancel.type = 'button';
        cancel.addEventListener('click', close);
        sheet.appendChild(cancel);

        overlay.appendChild(sheet);
        document.body.appendChild(overlay);
        document.addEventListener('keydown', onKey);
    }

    document.addEventListener('click', function (e) {
        var target = e.target;
        while (target && target !== document) {
            if (target.classList && target.classList.contains('js-map-chooser')) {
                var lat = (target.getAttribute('data-lat') || '').trim();
                var lon = (target.getAttribute('data-lon') || '').trim();
                if (!lat || !lon) { return; } // fall back to the plain link
                // Let ctrl/cmd-click and middle-click behave like a normal link.
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) { return; }
                e.preventDefault();
                open(encodeURIComponent(lat), encodeURIComponent(lon));
                return;
            }
            target = target.parentNode;
        }
    });
})();
