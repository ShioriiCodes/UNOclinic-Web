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
        initNotifications();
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
    /*  Branded confirm modal via [data-confirm="message"]                 */
    /*                                                                     */
    /*  Replaces the native window.confirm() with a custom dialog that     */
    /*  matches the UNOclinic design system. Optional attrs on the         */
    /*  trigger:                                                           */
    /*    data-confirm-title   | data-confirm-ok     | data-confirm-cancel */
    /*    data-confirm-tone    (primary|danger|accent)                     */
    /*    data-confirm-icon    (warning|logout|trash|info)                 */
    /*                                                                     */
    /*  On confirm:                                                        */
    /*    - submit buttons trigger their form (requestSubmit, which keeps  */
    /*      the browser-validation + submit-loading UX intact)             */
    /*    - links navigate to href                                         */
    /*    - anything else dispatches a synthetic click with a bypass flag  */
    /* ------------------------------------------------------------------ */
    function initDataConfirm() {
        var modal = document.querySelector('[data-confirm-modal]');
        if (!modal) return; // nothing to do on layouts without the partial

        var card        = modal.querySelector('.confirm-modal__card');
        var titleEl     = modal.querySelector('[data-confirm-title]');
        var messageEl   = modal.querySelector('[data-confirm-message]');
        var iconSlot    = modal.querySelector('[data-confirm-icon-slot]');
        var okBtn       = modal.querySelector('[data-confirm-ok]');
        var cancelBtn   = modal.querySelector('[data-confirm-cancel]');
        var backdrop    = modal.querySelector('[data-confirm-dismiss]');

        var pendingEl   = null;  // the trigger we're confirming
        var prevFocus   = null;  // element to restore focus to on close
        var keyHandler  = null;

        var ICONS = {
            warning: '<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true">' +
                     '<path d="M12 3 2 21h20L12 3z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>' +
                     '<line x1="12" y1="10" x2="12" y2="14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>' +
                     '<circle cx="12" cy="17.5" r="1" fill="currentColor"/></svg>',
            logout:  '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
                     '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>' +
                     '<polyline points="16 17 21 12 16 7"/>' +
                     '<line x1="21" y1="12" x2="9" y2="12"/></svg>',
            trash:   '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
                     '<polyline points="3 6 5 6 21 6"/>' +
                     '<path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>' +
                     '<path d="M10 11v6M14 11v6"/>' +
                     '<path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>',
            info:    '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
                     '<circle cx="12" cy="12" r="10"/>' +
                     '<line x1="12" y1="16" x2="12" y2="12"/>' +
                     '<circle cx="12" cy="8" r="1" fill="currentColor" stroke="none"/></svg>'
        };

        function openModal(el) {
            pendingEl = el;
            prevFocus = document.activeElement;

            titleEl.textContent   = el.getAttribute('data-confirm-title')  || 'Please confirm';
            messageEl.textContent = el.getAttribute('data-confirm')        || 'Are you sure?';
            okBtn.textContent     = el.getAttribute('data-confirm-ok')     || 'Confirm';
            cancelBtn.textContent = el.getAttribute('data-confirm-cancel') || 'Cancel';

            var tone = el.getAttribute('data-confirm-tone') || 'primary';
            card.setAttribute('data-tone', tone);
            okBtn.className = 'confirm-modal__btn confirm-modal__btn--' + tone;

            var iconKey = el.getAttribute('data-confirm-icon');
            if (!iconKey) {
                iconKey = tone === 'danger' ? 'trash' : 'warning';
            }
            iconSlot.innerHTML = ICONS[iconKey] || ICONS.warning;

            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            // Force reflow before adding the class so the CSS transition runs.
            // eslint-disable-next-line no-unused-expressions
            modal.offsetHeight;
            modal.classList.add('is-open');
            document.body.style.overflow = 'hidden';

            // Give focus to Cancel by default — safer for destructive actions.
            // User can Tab over to the primary button.
            setTimeout(function () { cancelBtn.focus(); }, reduceMotion ? 0 : 60);

            keyHandler = function (e) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeModal();
                } else if (e.key === 'Tab') {
                    trapFocus(e);
                } else if (e.key === 'Enter' && document.activeElement === okBtn) {
                    // Allow default Enter on OK button
                }
            };
            document.addEventListener('keydown', keyHandler);
        }

        function closeModal() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (keyHandler) {
                document.removeEventListener('keydown', keyHandler);
                keyHandler = null;
            }

            var finish = function () {
                modal.hidden = true;
                if (prevFocus && typeof prevFocus.focus === 'function') {
                    try { prevFocus.focus(); } catch (_) {}
                }
                pendingEl = null;
                prevFocus = null;
            };

            if (reduceMotion) {
                finish();
            } else {
                setTimeout(finish, 180);
            }
        }

        function trapFocus(e) {
            var focusables = [cancelBtn, okBtn];
            var first = focusables[0];
            var last  = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }

        function triggerAction(el) {
            // Submit buttons: fire their form so the submit event still runs
            // (and the submit-state spinner kicks in as usual).
            var isSubmit = (el.tagName === 'BUTTON' && (el.type || 'submit') === 'submit') ||
                           (el.tagName === 'INPUT'  && el.type === 'submit');
            if (isSubmit) {
                var form = el.closest('form');
                if (form) {
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit(el);
                    } else {
                        form.submit();
                    }
                    return;
                }
            }

            // Links: navigate.
            if (el.tagName === 'A' && el.href) {
                window.location.href = el.href;
                return;
            }

            // Fallback: re-dispatch a click with a bypass flag so our own
            // handler doesn't catch it again.
            el.__confirmBypass = true;
            el.click();
            el.__confirmBypass = false;
        }

        okBtn.addEventListener('click', function () {
            var target = pendingEl;
            closeModal();
            if (target) triggerAction(target);
        });

        cancelBtn.addEventListener('click', closeModal);
        if (backdrop) backdrop.addEventListener('click', closeModal);

        document.querySelectorAll('[data-confirm]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                if (el.__confirmBypass) return;
                e.preventDefault();
                e.stopImmediatePropagation();
                openModal(el);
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

    /* ------------------------------------------------------------------ */
    /*  Notification bell dropdown                                          */
    /* ------------------------------------------------------------------ */
    function initNotifications() {
        var wrap = document.querySelector('[data-notification-wrap]');
        if (!wrap) return;

        var toggle = wrap.querySelector('[data-notification-toggle]');
        var dropdown = wrap.querySelector('[data-notification-dropdown]');
        var badge = wrap.querySelector('[data-notification-badge]');
        var unreadLabel = wrap.querySelector('[data-notification-unread-label]');
        if (!toggle || !dropdown) return;

        function closeDropdown() {
            dropdown.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        }

        function openDropdown() {
            dropdown.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
        }

        toggle.addEventListener('click', function () {
            if (dropdown.hidden) openDropdown();
            else closeDropdown();
        });

        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) closeDropdown();
        });

        wrap.querySelectorAll('[data-notification-item]').forEach(function (item) {
            item.addEventListener('click', function (e) {
                var isRead = item.getAttribute('data-is-read') === '1';
                var readUrl = item.getAttribute('data-read-url');
                if (isRead || !readUrl) return;

                var csrf = document.querySelector('meta[name="csrf-token"]');
                if (!csrf) return;

                e.preventDefault();

                fetch(readUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf.getAttribute('content'),
                        'Accept': 'application/json'
                    }
                }).then(function (res) {
                    if (!res.ok) throw new Error('Failed to mark notification as read');
                    return res.json();
                }).then(function (json) {
                    item.classList.remove('is-unread');
                    item.setAttribute('data-is-read', '1');

                    var dot = item.querySelector('.notification-item__dot');
                    if (dot && dot.parentNode) dot.parentNode.removeChild(dot);

                    if (unreadLabel) {
                        unreadLabel.textContent = (json.unreadCount || 0) + ' unread';
                    }

                    if (badge) {
                        if ((json.unreadCount || 0) <= 0) {
                            badge.remove();
                            badge = null;
                        } else {
                            badge.textContent = json.unreadCount > 99 ? '99+' : String(json.unreadCount);
                        }
                    }

                    var href = item.getAttribute('href');
                    if (href && href !== '#') window.location.href = href;
                }).catch(function () {
                    var fallback = item.getAttribute('href');
                    if (fallback && fallback !== '#') window.location.href = fallback;
                });
            });
        });
    }
})();
