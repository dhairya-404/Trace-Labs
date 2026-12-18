/* TraceLab Unified Theme Controller
   Syncs data-theme & data-bs-theme, persists to localStorage, animates a
   circular View Transition reveal from the clicked toggle button, and notifies
   visualizations (Chart.js, Cytoscape) via 'tracelab-theme-change'. */
(function () {
    'use strict';
    var KEY = 'tracelab-theme';

    function current() {
        return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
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

    function toggleWithCircle(btn) {
        var next = current() === 'dark' ? 'light' : 'dark';
        var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reduced || typeof document.startViewTransition !== 'function') {
            applyTheme(next);
            return;
        }

        var rect = btn.getBoundingClientRect();
        var x = rect.left + rect.width / 2;
        var y = rect.top + rect.height / 2;
        var endRadius = Math.hypot(
            Math.max(x, window.innerWidth - x),
            Math.max(y, window.innerHeight - y)
        );

        var transition = document.startViewTransition(function () {
            applyTheme(next);
        });

        transition.ready.then(function () {
            document.documentElement.animate(
                {
                    clipPath: [
                        'circle(0px at ' + x + 'px ' + y + 'px)',
                        'circle(' + endRadius + 'px at ' + x + 'px ' + y + 'px)'
                    ]
                },
                {
                    duration: 420,
                    easing: 'cubic-bezier(0.16, 1, 0.3, 1)',
                    pseudoElement: '::view-transition-new(root)'
                }
            );
        }).catch(function () {});
    }

    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('#themeToggleBtn, .theme-toggle') : null;
        if (!btn) return;
        toggleWithCircle(btn);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', paint);
    } else {
        paint();
    }
})();
