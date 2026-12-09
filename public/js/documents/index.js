/**
 * TeamBoard — Document Library Interactions (public/js/documents/index.js)
 * - Live client-side search & category pill filtering
 * - Accessible delete confirmation modal
 */
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('docSearchInput');
    var pills = document.querySelectorAll('.da-pill[data-category]');
    var tableBody = document.querySelector('#documentsTable tbody');
    var rows = tableBody ? Array.from(tableBody.querySelectorAll('tr[data-title]')) : [];
    var activeCategory = 'all';

    function filterRows() {
        var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var visibleCount = 0;

        rows.forEach(function (row) {
            var title = (row.getAttribute('data-title') || '').toLowerCase();
            var uploader = (row.getAttribute('data-uploader') || '').toLowerCase();
            var category = (row.getAttribute('data-category') || '').toLowerCase();

            var matchesCategory = activeCategory === 'all' || category === activeCategory;
            var matchesSearch = !query || title.includes(query) || uploader.includes(query) || category.includes(query);
            var isVisible = matchesCategory && matchesSearch;

            row.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        var emptyRow = document.getElementById('noMatchingDocsRow');
        if (rows.length > 0) {
            if (visibleCount === 0 && !emptyRow && tableBody) {
                emptyRow = document.createElement('tr');
                emptyRow.id = 'noMatchingDocsRow';
                emptyRow.innerHTML = '<td colspan="7" style="text-align:center; padding:2rem; color:var(--da-text-muted);">No documents match your filter.</td>';
                tableBody.appendChild(emptyRow);
            } else if (visibleCount > 0 && emptyRow) {
                emptyRow.remove();
            }
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', filterRows);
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

    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeModal);
    }

    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeModal();
    });
});
