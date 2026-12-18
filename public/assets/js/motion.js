/* TraceLab Motion & Scroll Progress Controller
   Combines main's rAF passive scroll progress bar + IntersectionObserver reveals
   with reduced-motion support. */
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

    function revealAll(els) {
        els.forEach(function (el) {
            el.classList.add('is-visible', 'revealed');
        });
    }

    function initReveals() {
        var els = document.querySelectorAll('.tl-reveal, .reveal, .reveal-scale');
        if (!els.length) return;

        if (window.tlReducedMotion() || !('IntersectionObserver' in window)) {
            revealAll(els);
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

        els.forEach(function (el) {
            io.observe(el);
        });
    }

    function init() {
        initScrollProgress();
        initReveals();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
