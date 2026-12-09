/**
 * TeamBoard Global Vanilla JavaScript (public/js/app.js)
 * - Accessible mobile sidebar drawer
 * - User dropdown menu
 * - Dismissible flash alerts
 * - CSRF-aware fetch helper for AJAX requests (Course Week 4)
 */

(function () {
    'use strict';

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function csrfFetch(url, options) {
        options = options || {};
        var headers = new Headers(options.headers || {});
        headers.set('X-CSRF-TOKEN', getCsrfToken());
        headers.set('X-Requested-With', 'XMLHttpRequest');

        if (!(options.body instanceof FormData) && !headers.has('Content-Type')) {
            headers.set('Content-Type', 'application/json');
        }

        return fetch(url, Object.assign({ credentials: 'same-origin' }, options, { headers: headers }));
    }

    // Expose global helper for module scripts in public/js/modules/
    window.TeamBoard = {
        getCsrfToken: getCsrfToken,
        csrfFetch: csrfFetch
    };

    document.addEventListener('DOMContentLoaded', function () {
        // 1. Mobile sidebar drawer
        var sidebar = document.getElementById('app-sidebar');
        var backdrop = document.getElementById('sidebar-backdrop');
        var openBtn = document.querySelector('[data-sidebar-open]');
        var closeBtns = document.querySelectorAll('[data-sidebar-close]');

        function setSidebarOpen(isOpen) {
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('is-open', isOpen);
            backdrop.classList.toggle('is-open', isOpen);
            if (openBtn) {
                openBtn.setAttribute('aria-expanded', String(isOpen));
            }
        }

        if (openBtn) {
            openBtn.addEventListener('click', function () {
                setSidebarOpen(true);
            });
        }

        closeBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                setSidebarOpen(false);
            });
        });

        // 2. Accessible dropdown menus
        function closeAllDropdowns() {
            document.querySelectorAll('[data-dropdown-menu]').forEach(function (menu) {
                menu.classList.remove('is-open');
            });
            document.querySelectorAll('[data-dropdown-toggle]').forEach(function (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
            });
        }

        document.querySelectorAll('[data-dropdown-toggle]').forEach(function (toggle) {
            toggle.addEventListener('click', function (event) {
                event.stopPropagation();
                var targetId = toggle.getAttribute('data-dropdown-toggle');
                var menu = document.getElementById(targetId);
                if (!menu) return;

                var willOpen = !menu.classList.contains('is-open');
                closeAllDropdowns();
                if (willOpen) {
                    menu.classList.add('is-open');
                    toggle.setAttribute('aria-expanded', 'true');
                }
            });
        });

        document.addEventListener('click', closeAllDropdowns);

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setSidebarOpen(false);
                closeAllDropdowns();
            }
        });

        // 3. Dismissible flash alerts
        document.querySelectorAll('[data-alert-dismiss]').forEach(function (button) {
            button.addEventListener('click', function () {
                var alertEl = button.closest('[role="alert"]');
                if (alertEl) {
                    alertEl.remove();
                }
            });
        });
    });
})();

