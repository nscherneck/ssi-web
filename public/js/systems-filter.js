/*
 * Systems lookup filter (resources/views/systems/index.blade.php). Replaces the old Vue
 * SystemsFilter component and sends the same query to GET /api/systems:
 * name, branch_office[], customer[], type[], panel[], active[], ssi_test_account[],
 * ssi_install[], components[min,max], test_range[min,max], next_test[min,max].
 */
(function () {
    'use strict';

    var form = document.getElementById('systems-filter');
    if (!form) { return; }
    var rows = document.getElementById('systems-rows');
    var count = document.getElementById('systems-count');
    var status = document.getElementById('systems-status');
    var initial = JSON.parse(document.getElementById('systems-data').textContent || '[]');
    var timer = null;
    var requestId = 0;

    // On phones start with the filter folded away.
    if (window.matchMedia && !window.matchMedia('(min-width: 1024px)').matches) {
        document.getElementById('systems-filter-box').removeAttribute('open');
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined && text !== null) { node.textContent = text; }
        return node;
    }

    function link(href, text, className) {
        var a = el('a', className || 'ssi-link', text);
        a.href = href;
        return a;
    }

    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August',
        'September', 'October', 'November', 'December'];
    function monthYear(date) {
        if (!date) { return ''; }
        var m = /^(\d{4})-(\d{2})/.exec(date);
        return m ? MONTHS[parseInt(m[2], 10) - 1] + ' ' + m[1] : date;
    }

    function render(systems) {
        rows.innerHTML = '';
        systems.forEach(function (s) {
            var tr = el('tr', 'hover:bg-base-200/60');
            var td = el('td');
            var trail = el('div', 'trail');
            if (s.site && s.site.customer) { trail.appendChild(link(s.site.customer.path, s.site.customer.name)); }
            if (s.site) { trail.appendChild(link(s.site.path, s.site.name)); }
            trail.appendChild(link(s.path, s.name, 'ssi-link font-semibold'));
            td.appendChild(trail);
            tr.appendChild(td);
            tr.appendChild(el('td', 'hidden sm:table-cell', s.system_type ? s.system_type.type : ''));
            tr.appendChild(el('td', 'whitespace-nowrap', monthYear(s.next_test_date)));
            tr.appendChild(el('td', 'num hidden text-center md:table-cell', s.componentsQuantity));
            rows.appendChild(tr);
        });
        count.textContent = systems.length;
        status.hidden = systems.length > 0;
        status.textContent = systems.length ? '' : 'No systems match these filters.';
    }

    function values(name) {
        var out = [];
        var fields = form.elements[name];
        if (!fields) { return out; }
        if (fields.options) {
            for (var i = 0; i < fields.options.length; i++) {
                if (fields.options[i].selected) { out.push(fields.options[i].value); }
            }
            return out;
        }
        if (fields.length === undefined) { fields = [fields]; }
        for (var j = 0; j < fields.length; j++) {
            if (fields[j].checked) { out.push(fields[j].value); }
        }
        return out;
    }

    function params() {
        var p = new URLSearchParams();
        var name = form.elements.name.value.trim();
        if (name) { p.append('name', name); }
        ['branch_office', 'customer', 'type', 'panel'].forEach(function (key) {
            values(key).forEach(function (v) { p.append(key + '[]', v); });
        });
        // Checkbox pairs: both unticked means "match nothing" (3), as before.
        ['active', 'ssi_test_account', 'ssi_install'].forEach(function (key) {
            var v = values(key);
            if (!v.length) { v = ['3']; }
            v.forEach(function (x) { p.append(key + '[]', x); });
        });
        [['components', 'components_min', 'components_max'],
         ['test_range', 'test_range_min', 'test_range_max'],
         ['next_test', 'next_test_min', 'next_test_max']].forEach(function (r) {
            var min = form.elements[r[1]].value, max = form.elements[r[2]].value;
            if (min && max) { p.append(r[0] + '[]', min); p.append(r[0] + '[]', max); }
        });
        return p;
    }

    function submit() {
        var id = ++requestId;
        status.hidden = false;
        status.textContent = 'Loading…';
        fetch('/api/systems?' + params().toString(), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
            .then(function (data) { if (id === requestId) { render(data); } })
            .catch(function () {
                if (id === requestId) { status.hidden = false; status.textContent = 'Could not load systems. Try again.'; }
            });
    }

    function later() {
        clearTimeout(timer);
        timer = setTimeout(submit, 300);
    }

    form.addEventListener('input', function (e) { if (e.target.name === 'name') { later(); } });
    form.addEventListener('change', function (e) { if (e.target.name !== 'name') { later(); } });
    form.addEventListener('reset', function () {
        clearTimeout(timer);
        requestId++;
        setTimeout(function () { render(initial); }, 0);
    });

    render(initial);
})();
