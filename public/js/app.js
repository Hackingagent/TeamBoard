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

        // 4. Shared Audience Selector (<x-audience-selector>) checkbox-revealed sections
        document.querySelectorAll('[data-audience-widget]').forEach(function (widget) {
            var scopeRadios = widget.querySelectorAll('[data-aud-scope]');
            var targetedPanel = widget.querySelector('[data-aud-targeted]');
            var sectionToggles = widget.querySelectorAll('[data-aud-section-toggle]');
            var staffSearch = widget.querySelector('[data-aud-staff-search]');

            function syncScope() {
                var checked = widget.querySelector('[data-aud-scope]:checked');
                if (targetedPanel) {
                    targetedPanel.hidden = !checked || checked.value !== 'targeted';
                }
            }

            scopeRadios.forEach(function (radio) {
                radio.addEventListener('change', syncScope);
            });
            syncScope();

            sectionToggles.forEach(function (toggle) {
                var key = toggle.getAttribute('data-aud-section-toggle');
                var body = widget.querySelector('[data-aud-section-body="' + key + '"]');
                if (!body) return;

                toggle.addEventListener('change', function () {
                    body.hidden = !toggle.checked;
                    if (!toggle.checked) {
                        body.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
                            cb.checked = false;
                        });
                    }
                });
            });

            if (staffSearch) {
                staffSearch.addEventListener('input', function () {
                    var q = staffSearch.value.trim().toLowerCase();
                    widget.querySelectorAll('[data-aud-staff-item]').forEach(function (item) {
                        var txt = item.getAttribute('data-aud-staff-item') || '';
                        item.style.display = !q || txt.includes(q) ? '' : 'none';
                    });
                });
            }
        });

        // 5. Night Mode Toggle (persists in localStorage)
        var themeButtons = document.querySelectorAll('[data-theme-toggle]');

        function syncThemeButtons() {
            var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            themeButtons.forEach(function (btn) {
                btn.setAttribute('aria-pressed', String(isDark));
                btn.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            });
        }

        themeButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                var next = isDark ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                try {
                    localStorage.setItem('teamboard_theme', next);
                } catch (e) {
                    // Ignore storage errors
                }
                syncThemeButtons();
            });
        });

        syncThemeButtons();

        // 6. Rich Text Editor (<x-rich-editor>)
        document.querySelectorAll('[data-rte-wrapper]').forEach(function (wrapper) {
            var editor = wrapper.querySelector('[data-rte-editor]');
            var input = wrapper.querySelector('[data-rte-input]');
            var blockSelect = wrapper.querySelector('[data-rte-block]');
            var counterId = editor ? editor.getAttribute('data-rte-counter') : null;
            var counterEl = counterId ? document.getElementById(counterId) : null;

            if (!editor || !input) return;

            function syncToTextarea() {
                input.value = editor.innerHTML;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                if (counterEl) {
                    var plainLen = (editor.innerText || editor.textContent || '').trim().length;
                    counterEl.textContent = plainLen + ' characters (min 20)';
                }
            }

            wrapper.querySelectorAll('[data-rte-cmd]').forEach(function (btn) {
                btn.addEventListener('mousedown', function (event) {
                    event.preventDefault();
                });
                btn.addEventListener('click', function () {
                    var cmd = btn.getAttribute('data-rte-cmd');
                    editor.focus();
                    document.execCommand(cmd, false, null);
                    syncToTextarea();
                });
            });

            if (blockSelect) {
                blockSelect.addEventListener('change', function () {
                    editor.focus();
                    document.execCommand('formatBlock', false, blockSelect.value);
                    syncToTextarea();
                });
            }

            var linkBtn = wrapper.querySelector('[data-rte-link]');
            if (linkBtn) {
                linkBtn.addEventListener('mousedown', function (event) {
                    event.preventDefault();
                });
                linkBtn.addEventListener('click', function () {
                    var url = window.prompt('Enter link URL (https://...):', 'https://');
                    if (url && /^(https?:\/\/|mailto:|\/)/i.test(url.trim())) {
                        editor.focus();
                        document.execCommand('createLink', false, url.trim());
                        syncToTextarea();
                    }
                });
            }

            editor.addEventListener('input', syncToTextarea);
            editor.addEventListener('blur', syncToTextarea);

            var parentForm = wrapper.closest('form');
            if (parentForm) {
                parentForm.addEventListener('submit', syncToTextarea);
            }

            syncToTextarea();
        });
    });
})();

