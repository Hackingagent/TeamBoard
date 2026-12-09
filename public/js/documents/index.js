/**
 * TeamBoard — Document Library Interactions (public/js/documents/index.js)
 * - Live search, category pills, Draft/Published status filter, and "Uploaded by Me" toggle
 * - Clickable Files dropdown per row
 * - Accessible delete confirmation modal
 */
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('docSearchInput');
    var statusSelect = document.getElementById('docStatusFilter');
    var mineToggle = document.getElementById('docMineToggle');
    var pills = document.querySelectorAll('.da-pill[data-category]');
    var tableBody = document.querySelector('#documentsTable tbody');
    var rows = tableBody ? Array.from(tableBody.querySelectorAll('tr[data-title]')) : [];

    var activeCategory = 'all';
    var onlyMine = false;

    function filterRows() {
        var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var status = statusSelect ? statusSelect.value : 'all';
        var visibleCount = 0;

        rows.forEach(function (row) {
            var searchMeta = (row.getAttribute('data-search') || '').toLowerCase();
            var category = (row.getAttribute('data-category') || '').toLowerCase();
            var rowStatus = (row.getAttribute('data-status') || 'published').toLowerCase();
            var rowMine = row.getAttribute('data-mine') === '1';

            var okCat = activeCategory === 'all' || category === activeCategory;
            var okStatus = status === 'all' || rowStatus === status;
            var okMine = !onlyMine || rowMine;
            var okSearch = !query || searchMeta.includes(query) || category.includes(query);
            var isVisible = okCat && okStatus && okMine && okSearch;

            row.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        var emptyRow = document.getElementById('noMatchingDocsRow');
        if (rows.length > 0) {
            if (visibleCount === 0 && !emptyRow && tableBody) {
                emptyRow = document.createElement('tr');
                emptyRow.id = 'noMatchingDocsRow';
                emptyRow.innerHTML = '<td colspan="5" style="text-align:center; padding:2rem; color:var(--da-text-muted);">No documents match your filter.</td>';
                tableBody.appendChild(emptyRow);
            } else if (visibleCount > 0 && emptyRow) {
                emptyRow.remove();
            }
        }
    }

    if (searchInput) searchInput.addEventListener('input', filterRows);
    if (statusSelect) statusSelect.addEventListener('change', filterRows);

    if (mineToggle) {
        mineToggle.addEventListener('click', function () {
            onlyMine = !onlyMine;
            mineToggle.setAttribute('aria-pressed', String(onlyMine));
            mineToggle.classList.toggle('da-btn-mine-active', onlyMine);
            filterRows();
        });
    }

    pills.forEach(function (pill) {
        pill.addEventListener('click', function (event) {
            event.preventDefault();
            pills.forEach(function (p) { p.classList.remove('active'); });
            pill.classList.add('active');
            activeCategory = (pill.getAttribute('data-category') || 'all').toLowerCase();
            filterRows();
        });
    });

    // Clickable Files Dropdowns
    function closeAllFileMenus() {
        document.querySelectorAll('[data-files-menu]').forEach(function (m) {
            m.classList.remove('is-open');
        });
        document.querySelectorAll('[data-files-toggle]').forEach(function (b) {
            b.setAttribute('aria-expanded', 'false');
        });
    }

    document.querySelectorAll('[data-files-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.stopPropagation();
            var targetId = btn.getAttribute('data-files-toggle');
            var menu = document.getElementById(targetId);
            if (!menu) return;

            var willOpen = !menu.classList.contains('is-open');
            closeAllFileMenus();
            if (willOpen) {
                menu.classList.add('is-open');
                btn.setAttribute('aria-expanded', 'true');
            }
        });
    });

    document.addEventListener('click', closeAllFileMenus);

    // Delete Confirmation Modal
    var modal = document.getElementById('deleteConfirmModal');
    var docNameEl = document.getElementById('deleteDocName');
    var deleteForm = document.getElementById('deleteDocumentForm');
    var cancelBtn = document.getElementById('cancelDeleteBtn');

    function closeModal() {
        if (modal) modal.classList.remove('is-open');
    }

    document.querySelectorAll('button[data-delete-url]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!modal || !deleteForm || !docNameEl) return;
            deleteForm.setAttribute('action', btn.getAttribute('data-delete-url') || '');
            docNameEl.textContent = btn.getAttribute('data-doc-title') || 'this document';
            modal.classList.add('is-open');
        });
    });

    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeAllFileMenus();
            closeModal();
        }
    });
});
