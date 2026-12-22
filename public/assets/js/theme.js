/* TraceLab Unified Theme Controller
   Syncs data-theme & data-bs-theme, persists to localStorage, and notifies
   visualizations via 'tracelab-theme-change'. Instant switch, no animation. */
(function () {
    'use strict';
    var KEY = 'tracelab-theme';

    function current() {
        return document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    }

    function paint() {
        var dark = current() === 'dark';
        var iconClass = dark ? 'bi bi-sun' : 'bi bi-moon-stars';
        document.querySelectorAll('#themeToggleIcon, .theme-toggle i').forEach(function (el) {
            el.className = iconClass;
        });
    }

    function applyTheme(next) {
        document.documentElement.setAttribute('data-theme', next);
        document.documentElement.setAttribute('data-bs-theme', next);
        try { localStorage.setItem(KEY, next); } catch (err) {}
        paint();
        window.dispatchEvent(new CustomEvent('tracelab-theme-change', { detail: { theme: next } }));
    }

    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('#themeToggleBtn, .theme-toggle') : null;
        if (!btn) return;
        applyTheme(current() === 'dark' ? 'light' : 'dark');
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', paint);
    } else {
        paint();
    }
})();
