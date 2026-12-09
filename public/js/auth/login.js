/**
 * TeamBoard — Sign In Page Interactions (public/js/auth/login.js)
 * - Show/Hide password toggle
 * - Client-side validation allowing either Email OR unique Username (e.g. TB-NT001)
 */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('.login-form');
    if (!form) return;

    var identifier = form.querySelector('#email');
    var password = form.querySelector('#password');

    form.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-password-toggle'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Hide' : 'Show';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            button.setAttribute('aria-pressed', String(show));
        });
    });

    function setError(input, message) {
        var error = document.getElementById(input.id + '-error');
        input.classList.toggle('is-invalid', Boolean(message));
        input.setAttribute('aria-invalid', String(Boolean(message)));
        if (error) error.textContent = message;
    }

    form.addEventListener('submit', function (event) {
        var valid = true;
        var value = identifier.value.trim();

        if (!value) {
            setError(identifier, 'Email address or username is required.');
            valid = false;
        } else if (value.includes('@') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            setError(identifier, 'Enter a valid email address or username.');
            valid = false;
        } else {
            setError(identifier, '');
        }

        if (!password.value) {
            setError(password, 'Password is required.');
            valid = false;
        } else {
            setError(password, '');
        }

        if (!valid) event.preventDefault();
    });
});
