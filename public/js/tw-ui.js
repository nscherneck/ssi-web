/*
 * Small helpers for pages on the Tailwind layout (resources/views/layouts/tailwind.blade.php).
 *  - Menus are <details class="dropdown">: close any open one when clicking elsewhere or pressing Esc.
 *  - Theme switcher: buttons with data-set-theme="system|light|dark", saved in localStorage 'ssi.theme'.
 *  - Flash messages ([data-flash]) close with their button and fade out after a few seconds.
 *  - Dialogs: buttons with data-toggle="modal" data-target="#id" open <dialog id="id">;
 *    data-dismiss="modal" closes the dialog it is in (same attributes Bootstrap used).
 */
(function () {
    'use strict';

    function closeMenus(except) {
        var open = document.querySelectorAll('details.dropdown[open]');
        for (var i = 0; i < open.length; i++) {
            if (open[i] !== except && !open[i].contains(except)) { open[i].removeAttribute('open'); }
        }
    }

    document.addEventListener('click', function (e) {
        var inMenu = e.target.closest ? e.target.closest('details.dropdown') : null;
        closeMenus(inMenu);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { closeMenus(null); }
    });

    // ---- Dialogs ----
    document.addEventListener('click', function (e) {
        if (!e.target.closest) { return; }
        var opener = e.target.closest('[data-toggle="modal"]');
        if (opener) {
            var dialog = document.querySelector(opener.getAttribute('data-target') || opener.getAttribute('href'));
            if (dialog && dialog.showModal) {
                e.preventDefault();
                dialog.showModal();
            }
            return;
        }
        var dismiss = e.target.closest('[data-dismiss="modal"]');
        if (dismiss) {
            var open = dismiss.closest('dialog');
            if (open) { e.preventDefault(); open.close(); }
        }
    });

    // ---- Theme ----
    var THEMES = { light: 'ssi', dark: 'ssi-dark' };

    function currentChoice() {
        try { return localStorage.getItem('ssi.theme') || 'system'; } catch (e) { return 'system'; }
    }

    function apply(choice) {
        var root = document.documentElement;
        if (THEMES[choice]) { root.setAttribute('data-theme', THEMES[choice]); } else { root.removeAttribute('data-theme'); }
        try {
            if (THEMES[choice]) { localStorage.setItem('ssi.theme', choice); } else { localStorage.removeItem('ssi.theme'); }
        } catch (e) { /* ignore */ }
        var buttons = document.querySelectorAll('[data-set-theme]');
        for (var i = 0; i < buttons.length; i++) {
            var on = buttons[i].getAttribute('data-set-theme') === choice;
            buttons[i].setAttribute('aria-pressed', on ? 'true' : 'false');
            buttons[i].classList.toggle('btn-active', on);
        }
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-set-theme]') : null;
        if (btn) { e.preventDefault(); apply(btn.getAttribute('data-set-theme')); }
    });
    apply(currentChoice());

    // ---- Flash ----
    var flashes = document.querySelectorAll('[data-flash]');
    for (var j = 0; j < flashes.length; j++) {
        (function (flash) {
            function hide() {
                flash.style.transition = 'opacity .4s';
                flash.style.opacity = '0';
                setTimeout(function () { if (flash.parentNode) { flash.parentNode.removeChild(flash); } }, 400);
            }
            var close = flash.querySelector('[data-flash-close]');
            if (close) { close.addEventListener('click', hide); }
            setTimeout(hide, 5000);
        })(flashes[j]);
    }
})();
