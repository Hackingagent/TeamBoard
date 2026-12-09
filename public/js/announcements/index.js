/**
 * TeamBoard — Announcements Feed Interactions (public/js/announcements/index.js)
 * - Live search, category pills, Draft/Published status filter, and "Posted by Me" toggle
 */
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('annSearchInput');
    var statusSelect = document.getElementById('annStatusFilter');
    var mineToggle = document.getElementById('annMineToggle');
    var pills = document.querySelectorAll('.ann-pill[data-ann-cat]');
    var items = document.querySelectorAll('[data-ann-item]');
    var emptyState = document.getElementById('annEmptyState');

    var activeCategory = 'all';
    var onlyMine = false;

    function applyFilters() {
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var status = statusSelect ? statusSelect.value : 'all';
        var visible = 0;

        items.forEach(function (card) {
            var cat = card.getAttribute('data-ann-cat') || '';
            var itemStatus = card.getAttribute('data-ann-status') || 'published';
            var itemMine = card.getAttribute('data-ann-mine') === '1';
            var blob = card.getAttribute('data-ann-search') || '';

            var okCat = activeCategory === 'all' || cat === activeCategory;
            var okStatus = status === 'all' || itemStatus === status;
            var okMine = !onlyMine || itemMine;
            var okSearch = !q || blob.includes(q);
            var show = okCat && okStatus && okMine && okSearch;

            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (emptyState) {
            emptyState.hidden = visible > 0;
        }
    }

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (statusSelect) statusSelect.addEventListener('change', applyFilters);

    if (mineToggle) {
        mineToggle.addEventListener('click', function () {
            onlyMine = !onlyMine;
            mineToggle.setAttribute('aria-pressed', String(onlyMine));
            mineToggle.classList.toggle('is-active', onlyMine);
            applyFilters();
        });
    }

    pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            pills.forEach(function (p) { p.classList.remove('is-active'); });
            pill.classList.add('is-active');
            activeCategory = pill.getAttribute('data-ann-cat') || 'all';
            applyFilters();
        });
    });
});
