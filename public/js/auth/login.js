document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('.login-form');
    if (!form) return;

    var email = form.querySelector('#email');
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
        var emailValue = email.value.trim();
        if (!emailValue) {
            setError(email, 'Email address is required.'); valid = false;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailValue)) {
            setError(email, 'Enter a valid email address.'); valid = false;
        } else setError(email, '');

        if (!password.value) {
            setError(password, 'Password is required.'); valid = false;
        } else setError(password, '');

        if (!valid) event.preventDefault();
    });
/* Page-specific vanilla JS for auth/login.blade.php */
document.addEventListener('DOMContentLoaded', function () {
    // Page script goes here
});
