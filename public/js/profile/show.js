document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-password-toggle'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Hide' : 'Show';
            button.setAttribute('aria-label', (show ? 'Hide ' : 'Show ') + button.getAttribute('aria-label').replace(/^(Show|Hide) /, ''));
            button.setAttribute('aria-pressed', String(show));
        });
    });

    var bio = document.querySelector('#bio');
    var bioCount = document.querySelector('[data-prof-bio-count]');
    function updateBioCount() {
        if (bio && bioCount) bioCount.textContent = bio.value.length + ' / 500';
    }
    if (bio) {
        updateBioCount();
        bio.addEventListener('input', updateBioCount);
    }

    var infoForm = document.querySelector('.prof-info-form');
    if (infoForm) {
        infoForm.addEventListener('submit', function (event) {
            var name = infoForm.querySelector('#name');
            var error = infoForm.querySelector('[data-profile-error="name"]');
            if (!name.value.trim()) {
                name.classList.add('is-invalid');
                name.setAttribute('aria-invalid', 'true');
                if (error) error.textContent = 'Full name is required.';
                event.preventDefault();
            } else {
                name.classList.remove('is-invalid');
                name.setAttribute('aria-invalid', 'false');
                if (error) error.textContent = '';
            }
        });
    }

    var passwordForm = document.querySelector('.prof-password-form');
    if (passwordForm) {
        var currentPassword = passwordForm.querySelector('#current_password');
        var newPassword = passwordForm.querySelector('#password');
        var confirmation = passwordForm.querySelector('#password_confirmation');
        var confirmationError = passwordForm.querySelector('[data-password-confirmation-error]');

        function checkMatch() {
            var mismatch = confirmation.value && confirmation.value !== newPassword.value;
            confirmation.classList.toggle('is-invalid', mismatch);
            confirmation.setAttribute('aria-invalid', String(mismatch));
            confirmationError.textContent = mismatch ? 'Passwords do not match.' : '';
            return !mismatch;
        }

        confirmation.addEventListener('input', checkMatch);
        passwordForm.addEventListener('submit', function (event) {
            var valid = true;
            if (!currentPassword.value) {
                currentPassword.classList.add('is-invalid'); valid = false;
            } else currentPassword.classList.remove('is-invalid');

            if (newPassword.value.length < 8) {
                newPassword.classList.add('is-invalid'); valid = false;
                var passwordError = passwordForm.querySelector('[data-password-error="password"]');
                if (passwordError) passwordError.textContent = 'Use at least 8 characters.';
            } else newPassword.classList.remove('is-invalid');

            if (!confirmation.value || !checkMatch()) valid = false;
            if (!valid) event.preventDefault();
        });
    }
/* Page-specific vanilla JS for profile/show.blade.php */
document.addEventListener('DOMContentLoaded', function () {
    // Page script goes here
});
