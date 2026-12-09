/**
 * TeamBoard — My Profile Interactions (public/js/profile/show.js)
 * - Edit Phone & Bio modal
 * - Change Password modal + show/hide toggles
 * - Live bio character counter
 */
document.addEventListener('DOMContentLoaded', function () {
    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.classList.add('is-open');
    }

    function closeAll() {
        document.querySelectorAll('.prof-modal-backdrop.is-open').forEach(function (m) {
            m.classList.remove('is-open');
        });
    }

    var editBtn = document.getElementById('openEditProfileModal');
    var pwBtn = document.getElementById('openChangePasswordModal');

    if (editBtn) editBtn.addEventListener('click', function () { openModal('editProfileModal'); });
    if (pwBtn) pwBtn.addEventListener('click', function () { openModal('changePasswordModal'); });

    document.querySelectorAll('[data-close-prof-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.getAttribute('data-close-prof-modal'));
            if (target) target.classList.remove('is-open');
        });
    });

    document.querySelectorAll('.prof-modal-backdrop').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (event) {
            if (event.target === backdrop) backdrop.classList.remove('is-open');
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeAll();
    });

    // Bio character counter
    var bioEl = document.getElementById('prof_bio');
    var bioCounter = document.querySelector('[data-prof-bio-count]');
    function updateBioCount() {
        if (bioEl && bioCounter) {
            bioCounter.textContent = bioEl.value.length + ' / 500';
        }
    }
    if (bioEl) {
        bioEl.addEventListener('input', updateBioCount);
        updateBioCount();
    }

    // Password visibility toggles
    document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-pw-toggle'));
            if (!input) return;
            var isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.textContent = isPassword ? 'Hide' : 'Show';
        });
    });
});
