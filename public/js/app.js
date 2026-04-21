/**
 * UNOclinic - front-end enhancement layer
 * Vanilla JS, no dependencies. Loaded with `defer` so it never blocks rendering.
 *
 * Features:
 *   - Mobile sidebar drawer (hamburger toggle + backdrop + ESC to close)
 *   - Alerts auto-dismiss (5s) with fade-out
 *   - Back-to-top floating button
 *   - Form submit loading state (disables submit, shows "Working..." text)
 *   - Destructive confirm for [data-confirm]
 *   - Page fade-in on load
 *   - Respects prefers-reduced-motion
 */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.addEventListener('DOMContentLoaded', function () {
        document.documentElement.classList.add('js-ready');

        initSidebarDrawer();
        initAlertDismiss();
        initBackToTop();
        initFormSubmitState();
        initDataConfirm();
        initSmoothAnchorScroll();
        initSlideshows();
    });

    /* ------------------------------------------------------------------ */
    /*  Sidebar drawer (mobile)                                            */
    /* ------------------------------------------------------------------ */
    function initSidebarDrawer() {
        var sidebar  = document.querySelector('.sidebar');
        var toggle   = document.querySelector('[data-sidebar-toggle]');
        var backdrop = document.querySelector('[data-sidebar-backdrop]');
        if (!sidebar || !toggle) return;

        function openDrawer() {
            sidebar.classList.add('is-open');
            if (backdrop) backdrop.classList.add('is-visible');
            toggle.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
        }

        function closeDrawer() {
            sidebar.classList.remove('is-open');
            if (backdrop) backdrop.classList.remove('is-visible');
            toggle.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
        }

        toggle.addEventListener('click', function (e) {
            e.preventDefault();
            if (sidebar.classList.contains('is-open')) {
                closeDrawer();
            } else {
                openDrawer();
            }
        });

        if (backdrop) backdrop.addEventListener('click', closeDrawer);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDrawer();
        });

        // Close drawer after clicking a link inside (mobile UX)
        sidebar.querySelectorAll('a.nav-link').forEach(function (a) {
            a.addEventListener('click', function () {
                if (window.innerWidth < 900) closeDrawer();
            });
        });

        // Reset when resizing back to desktop
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 900) closeDrawer();
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Alert auto-dismiss                                                 */
    /* ------------------------------------------------------------------ */
    function initAlertDismiss() {
        var dismissAfter = 5000;
        document.querySelectorAll('.alert[data-auto-dismiss], .alert-success')
            .forEach(function (el) {
                setTimeout(function () {
                    el.classList.add('is-dismissing');
                    setTimeout(function () {
                        if (el.parentNode) el.parentNode.removeChild(el);
                    }, 400);
                }, dismissAfter);
            });
    }

    /* ------------------------------------------------------------------ */
    /*  Back-to-top                                                        */
    /* ------------------------------------------------------------------ */
    function initBackToTop() {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'back-to-top';
        btn.setAttribute('aria-label', 'Back to top');
        btn.innerHTML = '&uarr;';
        document.body.appendChild(btn);

        function toggle() {
            if (window.scrollY > 300) {
                btn.classList.add('is-visible');
            } else {
                btn.classList.remove('is-visible');
            }
        }

        window.addEventListener('scroll', toggle, { passive: true });

        btn.addEventListener('click', function () {
            window.scrollTo({
                top: 0,
                behavior: reduceMotion ? 'auto' : 'smooth'
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Form submit loading state                                          */
    /* ------------------------------------------------------------------ */
    function initFormSubmitState() {
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                var btn = form.querySelector('button[type="submit"], input[type="submit"]');
                if (!btn || btn.disabled) return;
                btn.dataset.originalText = btn.innerHTML || btn.value || '';
                btn.disabled = true;
                btn.classList.add('is-loading');
                if (btn.tagName === 'BUTTON') {
                    btn.innerHTML = '<span class="spinner"></span> Working...';
                } else {
                    btn.value = 'Working...';
                }
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Destructive-action confirm via [data-confirm="message"]            */
    /* ------------------------------------------------------------------ */
    function initDataConfirm() {
        document.querySelectorAll('[data-confirm]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                var msg = el.getAttribute('data-confirm') || 'Are you sure?';
                if (!window.confirm(msg)) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                }
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Slideshows (used by the landing/auth split layout)                 */
    /* ------------------------------------------------------------------ */
    function initSlideshows() {
        document.querySelectorAll('[data-slideshow]').forEach(function (root) {
            var slides  = Array.prototype.slice.call(root.querySelectorAll('[data-slide]'));
            if (slides.length === 0) return;

            var dots    = Array.prototype.slice.call(root.querySelectorAll('[data-slide-to]'));
            var prevBtn = root.querySelector('[data-slide-prev]');
            var nextBtn = root.querySelector('[data-slide-next]');
            var interval = parseInt(root.getAttribute('data-slide-interval') || '5500', 10);
            var idx   = 0;
            var total = slides.length;
            var timer = null;

            function render() {
                slides.forEach(function (s, i) {
                    var active = i === idx;
                    s.classList.toggle('is-active', active);
                    s.setAttribute('aria-hidden', active ? 'false' : 'true');
                });
                dots.forEach(function (d, i) {
                    d.classList.toggle('is-active', i === idx);
                    d.setAttribute('aria-selected', i === idx ? 'true' : 'false');
                });
            }
            function go(to) {
                idx = (to + total) % total;
                render();
                restart();
            }
            function next() { go(idx + 1); }
            function prev() { go(idx - 1); }
            function restart() {
                if (reduceMotion) return;
                clearInterval(timer);
                timer = setInterval(next, interval);
            }

            dots.forEach(function (d, i) {
                d.addEventListener('click', function () { go(i); });
            });
            if (prevBtn) prevBtn.addEventListener('click', prev);
            if (nextBtn) nextBtn.addEventListener('click', next);

            root.addEventListener('mouseenter', function () { clearInterval(timer); });
            root.addEventListener('mouseleave', restart);

            root.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowLeft')  prev();
                if (e.key === 'ArrowRight') next();
            });

            render();
            restart();
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Smooth anchor scroll (for in-page #anchors)                        */
    /* ------------------------------------------------------------------ */
    function initSmoothAnchorScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                var id = a.getAttribute('href');
                if (!id || id === '#') return;
                var target = document.querySelector(id);
                if (!target) return;
                e.preventDefault();
                target.scrollIntoView({
                    behavior: reduceMotion ? 'auto' : 'smooth',
                    block: 'start'
                });
            });
        });
    }
})();
