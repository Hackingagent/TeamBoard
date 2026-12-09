document.addEventListener('DOMContentLoaded', function () {
    var greeting = document.querySelector('[data-dash-greeting]');
    if (!greeting) return;

    var hour = new Date().getHours();
    var text = hour < 12 ? 'Good morning' : (hour < 18 ? 'Good afternoon' : 'Good evening');
    greeting.textContent = text + ' — here is today’s overview.';
/* Page-specific vanilla JS for dashboard/index.blade.php */
document.addEventListener('DOMContentLoaded', function () {
    // Page script goes here
});
