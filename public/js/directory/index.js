/**
 * TeamBoard — Employee Directory Interactions (public/js/directory/index.js)
 * - Grid / List view toggle persisted in localStorage
 * - Add Staff / Admin modal with multi-role & multi-department validation
 * - Manage Roles & Departments modal per employee
 */
document.addEventListener('DOMContentLoaded', function () {
    // 1. Grid / List Toggle
    var container = document.getElementById('staff-container');
    var toggleButtons = document.querySelectorAll('.view-toggle-btn[data-view]');

    function applyView(view) {
        if (!container) return;
        var mode = view === 'list' ? 'list' : 'grid';
        container.classList.toggle('view-grid', mode === 'grid');
        container.classList.toggle('view-list', mode === 'list');

        toggleButtons.forEach(function (btn) {
            var isActive = btn.getAttribute('data-view') === mode;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-pressed', String(isActive));
        });

        try {
            localStorage.setItem('teamboard_directory_view', mode);
        } catch (e) {
            // Ignore storage errors
        }
    }

    toggleButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyView(btn.getAttribute('data-view'));
        });
    });

    try {
        var savedView = localStorage.getItem('teamboard_directory_view');
        if (savedView) applyView(savedView);
    } catch (e) {
        // Ignore storage errors
    }

    // 2. Modal Helpers
    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.add('is-open');
    }

    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.remove('is-open');
    }

    function closeAllModals() {
        document.querySelectorAll('.dir-modal-backdrop.is-open').forEach(function (m) {
            m.classList.remove('is-open');
        });
    }

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeModal(btn.getAttribute('data-close-modal'));
        });
    });

    document.querySelectorAll('.dir-modal-backdrop').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (event) {
            if (event.target === backdrop) backdrop.classList.remove('is-open');
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeAllModals();
    });

    // 3. Add Staff / Admin Modal
    var openAddBtn = document.getElementById('openAddStaffBtn');
    if (openAddBtn) {
        openAddBtn.addEventListener('click', function () {
            openModal('addStaffModal');
        });
    }

    var addStaffForm = document.getElementById('addStaffForm');
    if (addStaffForm) {
        addStaffForm.addEventListener('submit', function (event) {
            var hasError = false;
            var nameEl = document.getElementById('new_staff_name');
            var emailEl = document.getElementById('new_staff_email');
            var titleEl = document.getElementById('new_staff_title');
            var checkedRoles = addStaffForm.querySelectorAll('input[name="roles[]"]:checked');
            var checkedDepts = addStaffForm.querySelectorAll('input[name="departments[]"]:checked');

            document.getElementById('errNewName').textContent = '';
            document.getElementById('errNewEmail').textContent = '';
            document.getElementById('errNewTitle').textContent = '';
            document.getElementById('errNewRoles').textContent = '';
            document.getElementById('errNewDepts').textContent = '';

            if (!nameEl.value.trim()) {
                document.getElementById('errNewName').textContent = 'Full name is required.';
                hasError = true;
            }
            if (!emailEl.value.trim() || !emailEl.value.includes('@')) {
                document.getElementById('errNewEmail').textContent = 'A valid email address is required.';
                hasError = true;
            }
            if (!titleEl.value.trim()) {
                document.getElementById('errNewTitle').textContent = 'Job title is required.';
                hasError = true;
            }
            if (checkedRoles.length === 0) {
                document.getElementById('errNewRoles').textContent = 'Select at least one role.';
                hasError = true;
            }
            if (checkedDepts.length === 0) {
                document.getElementById('errNewDepts').textContent = 'Select at least one department.';
                hasError = true;
            }

            if (hasError) event.preventDefault();
        });
    }

    // 4. Manage Existing Staff Roles & Departments Modal
    var manageForm = document.getElementById('manageAssignmentsForm');
    var manageNameEl = document.getElementById('manageStaffName');

    document.querySelectorAll('button[data-manage-staff]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!manageForm || !manageNameEl) return;

            var name = btn.getAttribute('data-staff-name') || 'Staff Member';
            var url = btn.getAttribute('data-update-url') || '';
            var roles = JSON.parse(btn.getAttribute('data-staff-roles') || '[]');
            var depts = JSON.parse(btn.getAttribute('data-staff-depts') || '[]').map(String);

            manageNameEl.textContent = name;
            manageForm.setAttribute('action', url);

            manageForm.querySelectorAll('input[name="roles[]"]').forEach(function (cb) {
                cb.checked = roles.includes(cb.value);
            });

            manageForm.querySelectorAll('input[name="departments[]"]').forEach(function (cb) {
                cb.checked = depts.includes(String(cb.value));
            });

            document.getElementById('errManageRoles').textContent = '';
            document.getElementById('errManageDepts').textContent = '';
            openModal('manageAssignmentsModal');
        });
    });

    if (manageForm) {
        manageForm.addEventListener('submit', function (event) {
            var checkedRoles = manageForm.querySelectorAll('input[name="roles[]"]:checked');
            var checkedDepts = manageForm.querySelectorAll('input[name="departments[]"]:checked');
            var hasError = false;

            document.getElementById('errManageRoles').textContent = '';
            document.getElementById('errManageDepts').textContent = '';

            if (checkedRoles.length === 0) {
                document.getElementById('errManageRoles').textContent = 'Assign at least one role.';
                hasError = true;
            }
            if (checkedDepts.length === 0) {
                document.getElementById('errManageDepts').textContent = 'Assign at least one department.';
                hasError = true;
            }
            if (hasError) event.preventDefault();
        });
    }
});
