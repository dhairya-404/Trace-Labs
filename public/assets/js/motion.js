/* TraceLab Motion & Interactive Effects Controller
   1. rAF passive scroll progress bar
   2. IntersectionObserver scroll reveals
   3. Cursor-following spotlight (pointer: fine only)
   4. Smooth KPI counter animations ([data-count])
   5. Pipeline step activation pulse (NEW)
   6. Live telemetry pulse (NEW/REFINED)
   7. Toast slide-in & fade (NEW)
   8. Skeleton loading shimmer (NEW)
   9. Form focus reveal (NEW - CSS driven via .tl-form-focus wrapper)
   Respects prefers-reduced-motion; GPU-composited properties only;
   theme-aware CSS tokens; no layout-property animation. */
(function () {
    'use strict';

    window.tlReducedMotion = function () {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    };

    /* ---------- 1. Scroll Progress Bar ---------- */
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

    /* ---------- 2. Scroll Reveals ---------- */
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

    /* ---------- 3. Cursor Spotlights ---------- */
    function initSpotlights() {
        var isCoarse = !!(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
        if (window.tlReducedMotion() || isCoarse) return;

        var selector = [
            '.tl-spotlight',
            '.metric-tile',
            '.tl-pipeline-stage',
            '.feature-card',
            '.card.tl-interactive',
            '.tl-scenario-btn',
            '.tl-auth-card',
            '.tl-scan-card',
            '.sp-kpi'
        ].join(', ');

        document.querySelectorAll(selector).forEach(function (el) {
            if (!el.classList.contains('tl-spotlight')) {
                el.classList.add('tl-spotlight');
            }
            var rafId = null;
            var latestX = 0;
            var latestY = 0;

            el.addEventListener('mousemove', function (e) {
                latestX = e.clientX;
                latestY = e.clientY;
                if (rafId !== null) return;
                rafId = window.requestAnimationFrame(function () {
                    var rect = el.getBoundingClientRect();
                    el.style.setProperty('--mx', (latestX - rect.left) + 'px');
                    el.style.setProperty('--my', (latestY - rect.top) + 'px');
                    rafId = null;
                });
            }, { passive: true });
        });
    }

    /* ---------- 4. KPI Counters ---------- */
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

    /* ---------- 5. Pipeline Step Activation Pulse ---------- */
    function initStepPulses() {
        if (window.tlReducedMotion()) return;
        document.querySelectorAll('.tl-step-link.active').forEach(function (el) {
            var num = el.querySelector('.tl-step-num');
            if (num && !num.classList.contains('tl-step-pulse')) {
                num.classList.add('tl-step-pulse');
                num.setAttribute('aria-label', 'Active step');
            }
        });
    }

    /* ---------- 6. Live Telemetry Pulse ---------- */
    function initLiveDots() {
        document.querySelectorAll('.tl-live-dot').forEach(function (el) {
            if (!el.getAttribute('aria-label')) {
                el.setAttribute('aria-label', 'Live telemetry active');
            }
            if (window.tlReducedMotion()) {
                el.style.animationPlayState = 'paused';
            }
        });
    }

    /* ---------- 7. Toast System ---------- */
    function ensureToastContainer() {
        var container = document.getElementById('tlToastContainer');
        if (container) return container;
        container = document.createElement('div');
        container.id = 'tlToastContainer';
        container.className = 'tl-toast-container';
        container.setAttribute('aria-live', 'polite');
        container.setAttribute('aria-atomic', 'true');
        document.body.appendChild(container);
        return container;
    }

    window.tlToast = function (opts) {
        opts = opts || {};
        var container = ensureToastContainer();
        var type = opts.type || 'info'; // info | success | danger | warning
        var title = opts.title || '';
        var message = opts.message || '';
        var duration = opts.duration !== undefined ? opts.duration : 5000;

        var el = document.createElement('div');
        el.className = 'tl-toast tl-toast-' + type;
        el.setAttribute('role', 'alert');
        el.setAttribute('aria-live', 'polite');

        var indicator = document.createElement('span');
        indicator.className = 'tl-toast-indicator';
        indicator.setAttribute('aria-hidden', 'true');

        var dismissBtn = document.createElement('button');
        dismissBtn.className = 'tl-toast-dismiss';
        dismissBtn.innerHTML = '&times;';
        dismissBtn.setAttribute('aria-label', 'Dismiss notification');

        var content = document.createElement('div');
        content.className = 'tl-toast-content';
        if (title) {
            var t = document.createElement('div');
            t.className = 'tl-toast-title';
            t.textContent = title;
            content.appendChild(t);
        }
        if (message) {
            var m = document.createElement('div');
            m.className = 'tl-toast-message';
            m.textContent = message;
            content.appendChild(m);
        }

        el.appendChild(indicator);
        el.appendChild(content);
        el.appendChild(dismissBtn);
        container.appendChild(el);

        requestAnimationFrame(function () {
            el.classList.add('tl-toast-show');
        });

        function dismiss() {
            el.classList.remove('tl-toast-show');
            el.addEventListener('transitionend', function () { el.remove(); }, { once: true });
        }

        dismissBtn.addEventListener('click', dismiss);
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { dismiss(); }
        });

        if (duration > 0) {
            setTimeout(dismiss, duration);
        }
        return el;
    };

    function initToasts() {
        ensureToastContainer();
    }

    /* ---------- 8. Skeleton Loading Shimmer ---------- */
    window.tlSkeleton = function (container, show) {
        if (typeof container === 'string') {
            container = document.querySelector(container);
        }
        if (!container) return;
        if (show === undefined) {
            show = !container.classList.contains('tl-skeleton-active');
        }
        if (show) {
            container.classList.add('tl-skeleton-active');
            container.setAttribute('aria-busy', 'true');
        } else {
            container.classList.remove('tl-skeleton-active');
            container.removeAttribute('aria-busy');
        }
    };

    /* ---------- 9. Form Focus Reveal ---------- */
    function initFormFocus() {
        document.querySelectorAll('.tl-form-focus .form-control, .tl-form-focus .form-select').forEach(function (input) {
            input.addEventListener('focus', function () {
                var wrap = input.closest('.tl-form-focus');
                if (wrap) wrap.classList.add('is-focused');
            });
            input.addEventListener('blur', function () {
                var wrap = input.closest('.tl-form-focus');
                if (wrap) wrap.classList.remove('is-focused');
            });
        });
    }

    function init() {
        initScrollProgress();
        initReveals();
        initSpotlights();
        initCounters();
        initStepPulses();
        initLiveDots();
        initToasts();
        initFormFocus();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
