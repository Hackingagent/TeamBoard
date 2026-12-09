/**
 * TeamBoard — Departments Index Interactions (public/js/departments/index.js)
 * - Live department search
 * - Create, Edit, Manage Members, and Delete modals
 */
document.addEventListener('DOMContentLoaded', function () {
    // 1. Live Department Search
    var searchInput = document.getElementById('deptSearchInput');
    var cards = document.querySelectorAll('#departmentsGrid .dept-card[data-dept-search]');

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            var q = searchInput.value.trim().toLowerCase();
            cards.forEach(function (card) {
                var text = card.getAttribute('data-dept-search') || '';
                card.style.display = !q || text.includes(q) ? '' : 'none';
            });
        });
    }

    // 2. Modal Helpers
    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.add('is-open');
    }

    function closeAllModals() {
        document.querySelectorAll('.dept-modal-backdrop.is-open').forEach(function (m) {
            m.classList.remove('is-open');
        });
    }

    document.querySelectorAll('[data-close-dept-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.getAttribute('data-close-dept-modal'));
            if (target) target.classList.remove('is-open');
        });
    });

    document.querySelectorAll('.dept-modal-backdrop').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (event) {
            if (event.target === backdrop) backdrop.classList.remove('is-open');
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeAllModals();
    });

    // 3. Create Department Modal
    var openCreateBtn = document.getElementById('openCreateDeptBtn');
    var createForm = document.getElementById('createDeptForm');
    var createCodeInput = document.getElementById('create_dept_code');

    if (openCreateBtn) {
        openCreateBtn.addEventListener('click', function () {
            openModal('createDeptModal');
        });
    }

    if (createCodeInput) {
        createCodeInput.addEventListener('input', function () {
            createCodeInput.value = createCodeInput.value.toUpperCase();
        });
    }

    if (createForm) {
        createForm.addEventListener('submit', function (event) {
            var name = document.getElementById('create_dept_name').value.trim();
            var code = document.getElementById('create_dept_code').value.trim();
            document.getElementById('errCreateDeptName').textContent = '';
            document.getElementById('errCreateDeptCode').textContent = '';

            var hasError = false;
            if (name.length < 2) {
                document.getElementById('errCreateDeptName').textContent = 'Enter a department name (min 2 chars).';
                hasError = true;
            }
            if (code.length < 2) {
                document.getElementById('errCreateDeptCode').textContent = 'Enter a short code (2–10 chars).';
                hasError = true;
            }
            if (hasError) event.preventDefault();
        });
    }

    // 4. Edit Department Modal
    var editForm = document.getElementById('editDeptForm');
    var editCodeInput = document.getElementById('edit_dept_code');

    if (editCodeInput) {
        editCodeInput.addEventListener('input', function () {
            editCodeInput.value = editCodeInput.value.toUpperCase();
        });
    }

    document.querySelectorAll('button[data-edit-dept]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!editForm) return;
            editForm.setAttribute('action', btn.getAttribute('data-update-url') || '');
            document.getElementById('edit_dept_name').value = btn.getAttribute('data-dept-name') || '';
            document.getElementById('edit_dept_code').value = btn.getAttribute('data-dept-code') || '';
            document.getElementById('edit_dept_desc').value = btn.getAttribute('data-dept-desc') || '';
            openModal('editDeptModal');
        });
    });

    // 5. Manage Department Members Modal
    var membersForm = document.getElementById('manageMembersForm');
    var membersDeptName = document.getElementById('membersDeptName');
    var memberSearch = document.getElementById('memberModalSearch');

    document.querySelectorAll('button[data-manage-members]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!membersForm || !membersDeptName) return;
            membersDeptName.textContent = btn.getAttribute('data-dept-name') || 'Department';
            membersForm.setAttribute('action', btn.getAttribute('data-sync-url') || '');
            var ids = JSON.parse(btn.getAttribute('data-member-ids') || '[]').map(String);

            membersForm.querySelectorAll('input[name="member_ids[]"]').forEach(function (cb) {
                cb.checked = ids.includes(String(cb.value));
            });

            if (memberSearch) {
                memberSearch.value = '';
                document.querySelectorAll('#memberPickerList .dept-member-option').forEach(function (opt) {
                    opt.style.display = '';
                });
            }
            openModal('manageMembersModal');
        });
    });

    if (memberSearch) {
        memberSearch.addEventListener('input', function () {
            var q = memberSearch.value.trim().toLowerCase();
            document.querySelectorAll('#memberPickerList .dept-member-option').forEach(function (opt) {
                var txt = opt.getAttribute('data-member-search') || '';
                opt.style.display = !q || txt.includes(q) ? '' : 'none';
            });
        });
    }

    // 6. Delete Department Modal
    var deleteForm = document.getElementById('deleteDeptForm');
    var deleteDeptName = document.getElementById('deleteDeptName');

    document.querySelectorAll('button[data-delete-dept]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!deleteForm || !deleteDeptName) return;
            deleteForm.setAttribute('action', btn.getAttribute('data-delete-url') || '');
            deleteDeptName.textContent = btn.getAttribute('data-dept-name') || 'this department';
            openModal('deleteDeptModal');
        });
    });
});

