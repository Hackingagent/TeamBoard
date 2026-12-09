document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('.reg-form');
    if (!form) return;

    form.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-password-toggle'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Hide' : 'Show';
            button.setAttribute('aria-label', (show ? 'Hide ' : 'Show ') + (input.id === 'password' ? 'password' : 'confirmation password'));
            button.setAttribute('aria-pressed', String(show));
        });
    });

    var password = form.querySelector('#password');
    var confirmation = form.querySelector('#password_confirmation');
    var strength = form.querySelector('.reg-strength');
    var strengthLabel = form.querySelector('[data-strength-label]');
    var confirmationError = form.querySelector('[data-confirmation-error]');

    function calculateStrength(value) {
        if (!value) return 0;
        var score = 0;
        if (value.length >= 8) score++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
        if (/\d/.test(value)) score++;
        if (/[^A-Za-z0-9]/.test(value)) score++;
        return score;
    }

    password.addEventListener('input', function () {
        var level = calculateStrength(password.value);
        var labels = ['Password strength', 'Weak', 'Fair', 'Good', 'Strong'];
        strength.setAttribute('data-level', String(level));
        strengthLabel.textContent = labels[level];
        checkConfirmation();
    });

    function checkConfirmation() {
        var message = '';
        if (confirmation.value && confirmation.value !== password.value) {
            message = 'Passwords do not match.';
        } else if (confirmation.value && confirmation.value === password.value) {
            message = 'Passwords match.';
            confirmationError.style.color = 'var(--success-text)';
        } else {
            confirmationError.style.color = '';
        }
        confirmationError.textContent = message;
        confirmation.classList.toggle('is-invalid', Boolean(message && message !== 'Passwords match.'));
        confirmation.setAttribute('aria-invalid', String(Boolean(message && message !== 'Passwords match.')));
    }

    confirmation.addEventListener('input', checkConfirmation);

    form.addEventListener('submit', function (event) {
        var valid = true;
        var fields = [
            ['#name', 'Full name is required.'],
            ['#email', 'Email address is required.'],
            ['#department_id', 'Select a department.'],
            ['#job_title', 'Job title is required.'],
            ['#password', 'Password is required.']
        ];
        fields.forEach(function (item) {
            var input = form.querySelector(item[0]);
            if (!input || input.value.trim()) {
                if (input) input.classList.remove('is-invalid');
                return;
            }
            input.classList.add('is-invalid');
            input.setAttribute('aria-invalid', 'true');
            valid = false;
            var errorId = input.id === 'department_id' ? 'department-error' : (input.id === 'job_title' ? 'job-title-error' : input.id + '-error');
            var error = document.getElementById(errorId);
            if (error) error.textContent = item[1];
        });

        var email = form.querySelector('#email');
        if (email.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
            email.classList.add('is-invalid'); valid = false;
            document.getElementById('email-error').textContent = 'Enter a valid email address.';
        }

        if (password.value.length < 8) {
            password.classList.add('is-invalid'); valid = false;
            document.getElementById('password-error').textContent = 'Use at least 8 characters.';
        }
        if (!confirmation.value || confirmation.value !== password.value) {
            confirmation.classList.add('is-invalid'); valid = false;
            confirmationError.textContent = 'Passwords must match.';
        }
        if (!valid) event.preventDefault();
    });
/* Page-specific vanilla JS for auth/register.blade.php */
document.addEventListener('DOMContentLoaded', function () {
    // Page script goes here
});
