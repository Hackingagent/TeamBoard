/* ==========================================================================
   Directory module (vanilla JS, no dependencies)
   1. Grid / List view toggle, remembered in localStorage
   2. Auto-submit filters when the department or sort dropdown changes
   3. Copy Email / Copy Phone buttons with visual + screen-reader feedback
   ========================================================================== */
(function () {
    'use strict';

    var STORAGE_KEY = 'teamboard.directory.view';

    /* ---------- localStorage helpers (can throw in private mode) ---------- */
    function readView() {
        try {
            var saved = window.localStorage.getItem(STORAGE_KEY);
            return saved === 'list' ? 'list' : 'grid';
        } catch (e) {
            return 'grid';
        }
    }

    function saveView(view) {
        try {
            window.localStorage.setItem(STORAGE_KEY, view);
        } catch (e) {
            /* storage unavailable: the toggle still works for this visit */
        }
    }

    /* ---------- 1. Grid / List toggle ---------- */
    function initViewToggle() {
        var container = document.getElementById('staff-container');
        var buttons = document.querySelectorAll('.view-toggle-btn');
        if (!buttons.length) { return; }

        function applyView(view) {
            if (container) {
                container.classList.toggle('view-grid', view === 'grid');
                container.classList.toggle('view-list', view === 'list');
            }
            buttons.forEach(function (btn) {
                var active = btn.getAttribute('data-view') === view;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        }

        applyView(readView());

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var view = btn.getAttribute('data-view');
                applyView(view);
                saveView(view);
            });
        });
    }

    /* ---------- 2. Auto-submit dropdown filters ---------- */
    function initFilters() {
        var form = document.getElementById('directory-filters');
        if (!form) { return; }

        ['department', 'sort'].forEach(function (id) {
            var select = document.getElementById(id);
            if (select) {
                select.addEventListener('change', function () { form.submit(); });
            }
        });
    }

    /* ---------- 3. Copy to clipboard ---------- */
    function copyText(text) {
        // Modern async clipboard API (needs HTTPS or localhost)
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        // Fallback for plain http on a school network
        return new Promise(function (resolve, reject) {
            var helper = document.createElement('textarea');
            helper.value = text;
            helper.setAttribute('readonly', '');
            helper.style.position = 'fixed';
            helper.style.top = '-1000px';
            document.body.appendChild(helper);
            helper.select();
            try {
                document.execCommand('copy') ? resolve() : reject(new Error('copy failed'));
            } catch (err) {
                reject(err);
            } finally {
                document.body.removeChild(helper);
            }
        });
    }

    function initCopyButtons() {
        var buttons = document.querySelectorAll('.copy-btn');
        var status = document.getElementById('copy-status');
        if (!buttons.length) { return; }

        buttons.forEach(function (btn) {
            var originalText = btn.textContent;
            var timer = null;

            btn.addEventListener('click', function () {
                var value = btn.getAttribute('data-copy');
                var label = btn.getAttribute('data-label') || 'text';

                function finish(ok) {
                    btn.classList.remove('is-copied', 'is-failed');
                    btn.classList.add(ok ? 'is-copied' : 'is-failed');
                    btn.textContent = ok ? 'Copied!' : 'Copy failed';
                    if (status) {
                        status.textContent = ok
                            ? 'The ' + label + ' was copied to your clipboard.'
                            : 'Could not copy the ' + label + '. Please copy it manually.';
                    }
                    clearTimeout(timer);
                    timer = setTimeout(function () {
                        btn.classList.remove('is-copied', 'is-failed');
                        btn.textContent = originalText;
                        if (status) { status.textContent = ''; }
                    }, 2000);
                }

                copyText(value).then(function () { finish(true); }, function () { finish(false); });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initViewToggle();
        initFilters();
        initCopyButtons();
    });
})();
