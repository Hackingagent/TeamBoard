/**
 * TeamBoard — Staff Profile Detail Interactions (public/js/directory/show.js)
 * - Copy Email / Copy Phone buttons with accessible live feedback
 */
document.addEventListener('DOMContentLoaded', function () {
    var statusEl = document.getElementById('copy-status');

    document.querySelectorAll('.copy-btn[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var value = btn.getAttribute('data-copy') || '';
            var label = btn.getAttribute('data-label') || 'value';
            var originalText = btn.textContent;

            function onSuccess() {
                btn.textContent = 'Copied!';
                if (statusEl) {
                    statusEl.textContent = 'Copied ' + label + ' to clipboard.';
                }
                setTimeout(function () {
                    btn.textContent = originalText;
                }, 1800);
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value).then(onSuccess).catch(function () {
                    if (statusEl) statusEl.textContent = 'Could not copy ' + label + '.';
                });
            } else {
                var input = document.createElement('textarea');
                input.value = value;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                document.body.removeChild(input);
                onSuccess();
            }
        });
    });

    // Manage Roles & Departments Modal on Profile Page
    var modal = document.getElementById('profileAssignModal');
    var openBtn = document.getElementById('openProfileAssignModal');
    var closeBtn = document.getElementById('closeProfileAssignModal');
    var cancelBtn = document.getElementById('cancelProfileAssignModal');
    var form = document.getElementById('profileAssignForm');

    function closeModal() {
        if (modal) modal.classList.remove('is-open');
    }

    if (openBtn && modal) {
        openBtn.addEventListener('click', function () {
            modal.classList.add('is-open');
        });
    }
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeModal();
    });

    if (form) {
        form.addEventListener('submit', function (event) {
            var roles = form.querySelectorAll('input[name="roles[]"]:checked');
            var depts = form.querySelectorAll('input[name="departments[]"]:checked');
            var hasError = false;

            document.getElementById('errProfileRoles').textContent = '';
            document.getElementById('errProfileDepts').textContent = '';

            if (roles.length === 0) {
                document.getElementById('errProfileRoles').textContent = 'Select at least one role.';
                hasError = true;
            }
            if (depts.length === 0) {
                document.getElementById('errProfileDepts').textContent = 'Select at least one department.';
                hasError = true;
            }
            if (hasError) event.preventDefault();
        });
    }
});
