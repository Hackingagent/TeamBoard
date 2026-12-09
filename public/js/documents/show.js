/**
 * TeamBoard — Document Detail Interactions (public/js/documents/show.js)
 */
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('docShowDeleteModal');
    var openBtn = document.getElementById('openDocDeleteModal');
    var cancelBtn = document.getElementById('cancelDocDeleteModal');

    function closeModal() {
        if (modal) modal.classList.remove('is-open');
    }

    if (openBtn && modal) {
        openBtn.addEventListener('click', function () {
            modal.classList.add('is-open');
        });
    }
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeModal();
    });
});

