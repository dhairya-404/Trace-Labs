/* TraceLab Motion & Interactive Effects Controller
   - rAF passive scroll progress bar
   - IntersectionObserver scroll reveals
   - Cursor-following spotlight on .tl-spotlight / .card.tl-interactive / .metric-tile
   - Smooth KPI counter animations ([data-count])
   - Respects prefers-reduced-motion */
(function () {
    'use strict';

    window.tlReducedMotion = function () {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    };

    function initScrollProgress() {
        var progressBar = document.getElementById('scrollProgressBar');
        if (!progressBar) return;

        var ticking = false;
        window.addEventListener('scroll', function () {
            if (!ticking) {
                window.requestAnimationFrame(function () {
                    var scrollTop = window.scrollY || document.documentElement.scrollTop;
                    var docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
                    if (docHeight > 0) {
                        var pct = Math.min(100, Math.max(0, (scrollTop / docHeight) * 100));
                        progressBar.style.width = pct + '%';
                    }
                    ticking = false;
                });
                ticking = true;
            }
        }, { passive: true });
    }

    function initReveals() {
        var els = document.querySelectorAll('.tl-reveal, .reveal, .reveal-scale');
        if (!els.length) return;

        if (window.tlReducedMotion() || !('IntersectionObserver' in window)) {
            els.forEach(function (el) { el.classList.add('is-visible', 'revealed'); });
            return;
        }

        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible', 'revealed');
                    io.unobserve(entry.target);
                }
            });
        }, { root: null, rootMargin: '0px 0px -32px 0px', threshold: 0.08 });

        els.forEach(function (el) { io.observe(el); });
    }

    function initSpotlights() {
        if (window.tlReducedMotion()) return;
        document.querySelectorAll('.tl-spotlight, .metric-tile, .tl-pipeline-stage').forEach(function (el) {
            if (!el.classList.contains('tl-spotlight')) {
                el.classList.add('tl-spotlight');
            }
            el.addEventListener('mousemove', function (e) {
                var rect = el.getBoundingClientRect();
                el.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
                el.style.setProperty('--my', (e.clientY - rect.top) + 'px');
            }, { passive: true });
        });
    }

    function initCounters() {
        var els = document.querySelectorAll('[data-count]');
        if (!els.length || window.tlReducedMotion()) return;

        els.forEach(function (el) {
            var target = parseInt(el.getAttribute('data-count'), 10);
            if (isNaN(target) || target <= 0) return;
            var start = 0;
            var duration = 420;
            var startTime = null;

            function step(ts) {
                if (!startTime) startTime = ts;
                var progress = Math.min(1, (ts - startTime) / duration);
                var eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = Math.round(start + (target - start) * eased).toLocaleString();
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                } else {
                    el.textContent = target.toLocaleString();
                }
            }
            window.requestAnimationFrame(step);
        });
    }

    function init() {
        initScrollProgress();
        initReveals();
        initSpotlights();
        initCounters();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
