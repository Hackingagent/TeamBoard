/**
 * TeamBoard — Dashboard Home Interactions (public/js/dashboard/index.js)
 * - Time-of-day greeting
 */
document.addEventListener('DOMContentLoaded', function () {
    var greeting = document.querySelector('[data-dash-greeting]');
    if (!greeting) return;

    var hour = new Date().getHours();
    var text = hour < 12 ? 'Good morning' : (hour < 18 ? 'Good afternoon' : 'Good evening');
    greeting.textContent = text + ' — here is today’s overview.';
});
