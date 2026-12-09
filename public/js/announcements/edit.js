/**
 * TeamBoard — Edit Announcement Validation & Counters (public/js/announcements/edit.js)
 */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('editAnnouncementForm');
    var titleEl = document.getElementById('edit_ann_title');
    var categoryEl = document.getElementById('edit_ann_category');
    var bodyEl = document.getElementById('edit_ann_body');
    var titleCounter = document.getElementById('editTitleCounter');
    var bodyCounter = document.getElementById('editBodyCounter');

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
            document.getElementById('errEditAnnTitle').textContent = '';
            document.getElementById('errEditAnnCategory').textContent = '';
            document.getElementById('errEditAnnBody').textContent = '';

            if (!titleEl || titleEl.value.trim().length < 3) {
                document.getElementById('errEditAnnTitle').textContent = 'Please enter a title (at least 3 characters).';
                hasError = true;
            }
            if (!categoryEl || !categoryEl.value) {
                document.getElementById('errEditAnnCategory').textContent = 'Please select a category.';
                hasError = true;
            }
            if (!bodyEl || bodyEl.value.trim().length < 20) {
                document.getElementById('errEditAnnBody').textContent = 'Announcement body must be at least 20 characters.';
                hasError = true;
            }

            if (hasError) event.preventDefault();
        });
    }
});
