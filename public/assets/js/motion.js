/* TraceLab Purposeful Motion Controller
   Lightweight IntersectionObserver for .tl-reveal elements + reduced-motion helper. */
(function () {
    'use strict';

    window.tlReducedMotion = function () {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    };

    function revealAll() {
        document.querySelectorAll('.tl-reveal').forEach(function (el) {
            el.classList.add('is-visible');
        });
    }

    function initReveals() {
        var els = document.querySelectorAll('.tl-reveal');
        if (!els.length) return;

        if (window.tlReducedMotion() || !('IntersectionObserver' in window)) {
            revealAll();
            return;
        }

        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

        els.forEach(function (el) {
            io.observe(el);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initReveals);
    } else {
        initReveals();
    }
})();
