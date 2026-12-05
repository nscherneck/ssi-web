/*
 * "Nearby Sites" panel on the activity page (resources/views/home/nearest_sites.blade.php).
 *
 * Gets the browser's location (needs HTTPS), asks the server for the five closest sites
 * (straight-line distance) and lists them with a Directions link that uses
 * public/js/map-chooser.js. Rows use Tailwind/daisyUI classes (this file is in
 * resources/assets/tailwind/app.css @source). If the user has already allowed location for this site it
 * loads straight away; otherwise it waits for the "Find Sites Near Me" button.
 */
(function () {
    'use strict';

    var root = document.getElementById('nearest-sites');
    if (!root) { return; }

    var url = root.getAttribute('data-url');
    var prompt = root.querySelector('.js-nearest-prompt');
    var findBtn = root.querySelector('.js-nearest-find');
    var refreshBtn = root.querySelector('.js-nearest-refresh');
    var status = root.querySelector('.js-nearest-status');
    var list = root.querySelector('.js-nearest-list');
    var footnote = root.querySelector('.js-nearest-footnote');
    var iconTemplate = root.querySelector('.js-nearest-icon');
    var dirIconTemplate = root.querySelector('.js-nearest-dir-icon');
    var busy = false;

    function cloneIcon(template) {
        if (!template || !template.content) { return null; }
        var svg = template.content.querySelector('svg');
        return svg ? svg.cloneNode(true) : null;
    }

    function show(node, on) { node.hidden = !on; }

    function setStatus(text, isError) {
        status.textContent = text || '';
        status.className = 'js-nearest-status text-sm ' + (isError ? 'text-error' : 'text-base-content/60');
        show(status, !!text);
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text) { node.textContent = text; }
        return node;
    }

    function formatDistance(miles) {
        if (miles < 0.1) { return 'under 0.1 mi'; }
        return (miles < 10 ? miles.toFixed(1) : Math.round(miles)) + ' mi';
    }

    function render(data) {
        list.innerHTML = '';
        var sites = data.sites || [];

        if (!sites.length) {
            setStatus('No sites with map coordinates were found.');
            show(list, false);
        } else {
            setStatus('');
            sites.forEach(function (site, i) {
                var row = el('div', 'flex items-center gap-3 py-3' + (i ? ' border-t border-base-300/60' : ' pt-0'));

                var badge = el('span', 'grid h-9 w-9 flex-none place-items-center rounded-full bg-info/10 text-info');
                var icon = cloneIcon(iconTemplate);
                if (icon) { badge.appendChild(icon); }
                row.appendChild(badge);

                var text = el('div', 'min-w-0 flex-1');
                var name = el('a', 'block truncate font-semibold', site.name);
                name.href = site.path;
                text.appendChild(name);
                var sub = el('div', 'truncate text-xs text-base-content/60');
                if (site.customer) {
                    var c = el('a', 'hover:underline', site.customer);
                    c.href = site.customer_path;
                    sub.appendChild(c);
                }
                var place = [site.city, site.state].filter(Boolean).join(', ');
                if (place) { sub.appendChild(document.createTextNode((site.customer ? ' · ' : '') + place)); }
                text.appendChild(sub);
                row.appendChild(text);

                var dist = formatDistance(site.distance);
                row.appendChild(el('div', 'num hidden flex-none text-sm font-medium sm:block', dist));

                // Directions: opens the Apple / Google / Waze chooser (public/js/map-chooser.js).
                var dir = el('a', 'btn btn-sm flex-none js-map-chooser' + (i === 0 ? ' btn-primary' : ''));
                dir.href = 'https://www.google.com/maps/dir/?api=1&destination=' +
                    encodeURIComponent(site.lat) + ',' + encodeURIComponent(site.lon);
                dir.target = '_blank';
                dir.rel = 'noopener';
                dir.setAttribute('data-lat', site.lat);
                dir.setAttribute('data-lon', site.lon);
                dir.setAttribute('aria-label', 'Directions to ' + site.name);
                var dirIcon = cloneIcon(dirIconTemplate);
                if (dirIcon) { dir.appendChild(dirIcon); }
                dir.appendChild(el('span', 'num sm:hidden', dist));
                dir.appendChild(el('span', 'hidden sm:inline', 'Directions'));
                row.appendChild(dir);

                list.appendChild(row);
            });
            show(list, true);
        }

        var missing = data.missing_coordinates || 0;
        footnote.textContent = 'Straight-line distance from where you are now.' +
            (missing ? ' ' + missing + ' ' + (missing === 1 ? 'site has' : 'sites have') +
                ' no coordinates and ' + (missing === 1 ? 'is' : 'are') + ' not included.' : '');
        show(footnote, true);
        show(prompt, false);
        show(refreshBtn, true);
    }

    function fail(text) {
        busy = false;
        setStatus(text, true);
        show(prompt, true);
        show(refreshBtn, false);
    }

    function fetchSites(position) {
        var q = '?lat=' + encodeURIComponent(position.coords.latitude) +
            '&lon=' + encodeURIComponent(position.coords.longitude);
        var xhr = new XMLHttpRequest();
        xhr.open('GET', url + q);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.onload = function () {
            busy = false;
            if (xhr.status !== 200) { return fail('Could not load nearby sites (error ' + xhr.status + ').'); }
            try { render(JSON.parse(xhr.responseText)); } catch (e) { fail('Could not read the nearby sites list.'); }
        };
        xhr.onerror = function () { fail('Could not reach the server to load nearby sites.'); };
        xhr.send();
    }

    function locate() {
        if (busy) { return; }
        if (!('geolocation' in navigator)) {
            return fail('This browser does not share its location, so nearby sites cannot be shown.');
        }
        if (window.isSecureContext === false) {
            return fail('Location only works over https. Open this page with https:// to see nearby sites.');
        }
        busy = true;
        show(prompt, false);
        setStatus('Finding your location…');
        navigator.geolocation.getCurrentPosition(function (position) {
            setStatus('Looking up nearby sites…');
            fetchSites(position);
        }, function (err) {
            if (err.code === 1) {
                fail('Location access is blocked for this site. Allow location for ssi-extranet.com in your ' +
                    'browser or phone settings (on iPhone: Settings > Privacy & Security > Location Services > ' +
                    'Safari Websites), then try again.');
            } else if (err.code === 3) {
                fail('Finding your location took too long. Try again.');
            } else {
                fail('Your location is not available right now. Try again.');
            }
        }, { enableHighAccuracy: false, timeout: 15000, maximumAge: 120000 });
    }

    findBtn.addEventListener('click', locate);
    refreshBtn.addEventListener('click', locate);

    // Load by itself only if location is already allowed (no prompt on page load).
    if (navigator.permissions && navigator.permissions.query) {
        navigator.permissions.query({ name: 'geolocation' }).then(function (result) {
            if (result.state === 'granted') { locate(); }
        }, function () { /* not supported: wait for the button */ });
    }
})();
