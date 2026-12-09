/**
 * TeamBoard — Department Detail Interactions (public/js/departments/show.js)
 * - Add/Manage Staff modal with live search
 * - Edit Department modal
 */
document.addEventListener('DOMContentLoaded', function () {
    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.add('is-open');
    }

    function closeAll() {
        document.querySelectorAll('.dept-show-modal-backdrop.is-open').forEach(function (m) {
            m.classList.remove('is-open');
        });
    }

    var membersBtn = document.getElementById('openShowMembersBtn');
    var editBtn = document.getElementById('openShowEditDeptBtn');

    if (membersBtn) membersBtn.addEventListener('click', function () { openModal('showMembersModal'); });
    if (editBtn) editBtn.addEventListener('click', function () { openModal('showEditDeptModal'); });

    document.querySelectorAll('[data-close-show-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.getAttribute('data-close-show-modal'));
            if (target) target.classList.remove('is-open');
        });
    });

    document.querySelectorAll('.dept-show-modal-backdrop').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (event) {
            if (event.target === backdrop) backdrop.classList.remove('is-open');
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeAll();
    });

    var searchInput = document.getElementById('showMemberSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            var q = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('#showMemberPicker .dept-show-option').forEach(function (opt) {
                var txt = opt.getAttribute('data-show-member-search') || '';
                opt.style.display = !q || txt.includes(q) ? '' : 'none';
            });
        });
    }
});

