/**
 * TeamBoard — Create Announcement Validation & Counters (public/js/announcements/create.js)
 */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('createAnnouncementForm');
    var titleEl = document.getElementById('ann_title');
    var categoryEl = document.getElementById('ann_category');
    var bodyEl = document.getElementById('ann_body');
    var titleCounter = document.getElementById('titleCounter');
    var bodyCounter = document.getElementById('bodyCounter');

    function updateCounters() {
        if (titleEl && titleCounter) {
            titleCounter.textContent = titleEl.value.length + ' / 150';
        }
        if (bodyEl && bodyCounter) {
            bodyCounter.textContent = bodyEl.value.trim().length + ' characters (min 20)';
        }
    }

    if (titleEl) titleEl.addEventListener('input', updateCounters);
    if (bodyEl) bodyEl.addEventListener('input', updateCounters);
    updateCounters();

    if (form) {
        form.addEventListener('submit', function (event) {
            var hasError = false;
            document.getElementById('errAnnTitle').textContent = '';
            document.getElementById('errAnnCategory').textContent = '';
            document.getElementById('errAnnBody').textContent = '';

            if (!titleEl || titleEl.value.trim().length < 3) {
                document.getElementById('errAnnTitle').textContent = 'Please enter a title (at least 3 characters).';
                hasError = true;
            }
            if (!categoryEl || !categoryEl.value) {
                document.getElementById('errAnnCategory').textContent = 'Please select a category.';
                hasError = true;
            }
            var plainBody = bodyEl ? bodyEl.value.replace(/<[^>]*>/g, '').trim() : '';
            if (plainBody.length < 20) {
                document.getElementById('errAnnBody').textContent = 'Announcement body must be at least 20 characters.';
                hasError = true;
            }

            var audErr = form.querySelector('[data-aud-error]');
            var scope = form.querySelector('input[name="share_scope"]:checked');
            if (audErr) audErr.textContent = '';
            if (scope && scope.value === 'targeted') {
                var anyTarget = form.querySelectorAll(
                    'input[name="department_ids[]"]:checked, input[name="roles[]"]:checked, input[name="staff_ids[]"]:checked'
                ).length > 0;
                if (!anyTarget) {
                    if (audErr) audErr.textContent = 'Check at least one audience section and select a target.';
                    hasError = true;
                }
            }

            if (hasError) event.preventDefault();
        });
    }
});
