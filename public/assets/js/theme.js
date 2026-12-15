/* TraceLab theme toggle — persists choice and notifies listeners
   (graph re-theming etc. via the 'tracelab-theme-change' event). */
(function () {
    'use strict';
    var KEY = 'tracelab-theme';

    function current() {
        return document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
    }

    function paint() {
        var dark = current() === 'dark';
        document.querySelectorAll('.theme-toggle i').forEach(function (i) {
            i.className = dark ? 'bi bi-sun' : 'bi bi-moon';
        });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('.theme-toggle') : null;
        if (!btn) return;
        var next = current() === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        try { localStorage.setItem(KEY, next); } catch (err) { /* private mode */ }
        paint();
        window.dispatchEvent(new CustomEvent('tracelab-theme-change', { detail: { theme: next } }));
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', paint);
    } else {
        paint();
    }
})();