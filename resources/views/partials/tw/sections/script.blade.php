{{-- Switches the sections of a settings-style panel (partials.tw.sections.nav) in place and keeps
     the open one in the address bar as ?tab=key. Also opens a section from a #hash (#photos,
     or an alias in data-hash-aliases on the nav, e.g. {"tests":"itm"}) and from any link with
     data-open-tab="key". Optional $keepQueryFor: a tab key whose filters stay in the URL. --}}
<script>
  (function () {
    var tabs = Array.prototype.slice.call(document.querySelectorAll('[role="tablist"] [role="tab"][data-tab]'));
    if (!tabs.length) { return; }
    var first = tabs[0].getAttribute('data-tab');
    var keepQueryFor = @json($keepQueryFor ?? null);
    var aliases = @json($hashAliases ?? []);

    function byKey(key) {
      return tabs.filter(function (t) { return t.getAttribute('data-tab') === key; })[0];
    }

    function open(tab, updateUrl) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
      });
      if (updateUrl) {
        var key = tab.getAttribute('data-tab');
        var url = key === first ? location.pathname
          : key === keepQueryFor && new RegExp('[?&]tab=' + key).test(location.search) ? location.pathname + location.search
          : location.pathname + '?tab=' + key;
        history.replaceState(history.state, '', url);
      }
    }

    tabs.forEach(function (tab) {
      tab.addEventListener('click', function (e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) { return; }
        e.preventDefault();
        open(tab, true);
      });
      tab.addEventListener('keydown', function (e) {
        var step = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
        if (!step) { return; }
        e.preventDefault();
        var target = tabs[(tabs.indexOf(tab) + step + tabs.length) % tabs.length];
        target.focus();
        open(target, true);
      });
    });

    document.addEventListener('click', function (e) {
      var link = e.target.closest ? e.target.closest('[data-open-tab]') : null;
      var tab = link && byKey(link.getAttribute('data-open-tab'));
      if (!tab) { return; }
      e.preventDefault();
      open(tab, true);
      tab.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    });

    // Older links and redirects use #photos, #documents, #tests...
    var hash = location.hash.replace('#', '');
    var fromHash = hash && byKey(aliases[hash] || hash);
    if (fromHash) { open(fromHash, true); }
  })();
</script>
