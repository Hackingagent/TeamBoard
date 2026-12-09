/**
 * TeamBoard — Announcements Feed Interactions (public/js/announcements/index.js)
 * - Live search, category pills, and department filter
 */
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('annSearchInput');
    var deptSelect = document.getElementById('annDeptFilter');
    var pills = document.querySelectorAll('.ann-pill[data-ann-cat]');
    var items = document.querySelectorAll('[data-ann-item]');
    var emptyState = document.getElementById('annEmptyState');
    var activeCategory = 'all';

    function applyFilters() {
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var dept = deptSelect ? deptSelect.value : 'all';
        var visible = 0;

        items.forEach(function (card) {
            var cat = card.getAttribute('data-ann-cat') || '';
            var itemDept = card.getAttribute('data-ann-dept') || 'company';
            var blob = card.getAttribute('data-ann-search') || '';

            var okCat = activeCategory === 'all' || cat === activeCategory;
            var okDept = dept === 'all' || itemDept === dept;
            var okSearch = !q || blob.includes(q);
            var show = okCat && okDept && okSearch;

            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (emptyState) {
            emptyState.hidden = visible > 0;
        }
    }

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (deptSelect) deptSelect.addEventListener('change', applyFilters);

    pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            pills.forEach(function (p) { p.classList.remove('is-active'); });
            pill.classList.add('is-active');
            activeCategory = pill.getAttribute('data-ann-cat') || 'all';
            applyFilters();
        });
    });
});
