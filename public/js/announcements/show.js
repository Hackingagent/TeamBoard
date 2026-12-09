/**
 * TeamBoard — Announcement Detail Interactions (public/js/announcements/show.js)
 * - CSRF-protected AJAX Acknowledge / Mark as Read button (Course Week 4)
 * - Accessible delete confirmation modal
 */
document.addEventListener('DOMContentLoaded', function () {
    // 1. CSRF-protected Acknowledge toggle
    var ackBtn = document.getElementById('acknowledgeBtn');
    var ackCountText = document.getElementById('ackCountText');
    var ackStatus = document.getElementById('ackStatus');

    if (ackBtn) {
        ackBtn.addEventListener('click', function () {
            var url = ackBtn.getAttribute('data-ack-url');
            var isAck = ackBtn.getAttribute('data-acknowledged') === 'true';
            var nextState = !isAck;
            var baseCount = parseInt(ackCountText ? ackCountText.getAttribute('data-base-count') : '0', 10) || 0;

            ackBtn.disabled = true;

            var request = window.TeamBoard && window.TeamBoard.csrfFetch
                ? window.TeamBoard.csrfFetch(url, {
                    method: 'POST',
                    body: JSON.stringify({ acknowledged: nextState })
                })
                : Promise.resolve({ ok: true });

            request.then(function () {
                ackBtn.setAttribute('data-acknowledged', String(nextState));
                ackBtn.textContent = nextState ? 'Acknowledged ✓' : 'Acknowledge / Mark as Read';
                ackBtn.classList.toggle('btn-secondary', nextState);
                ackBtn.classList.toggle('btn-primary', !nextState);

                if (ackCountText) {
                    ackCountText.textContent = (baseCount + (nextState ? 1 : 0)) + ' staff acknowledged';
                }
                if (ackStatus) {
                    ackStatus.textContent = nextState ? 'Marked as read.' : '';
                }
            }).finally(function () {
                ackBtn.disabled = false;
            });
        });
    }

    // 2. Delete Confirmation Modal
    var modal = document.getElementById('deleteAnnModal');
    var openBtn = document.getElementById('openDeleteAnnModal');
    var cancelBtn = document.getElementById('cancelDeleteAnnBtn');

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
