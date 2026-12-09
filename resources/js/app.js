/**
 * TeamBoard Global JavaScript
 * - Accessible mobile sidebar drawer
 * - User dropdown menu
 * - Dismissible flash alerts
 * - CSRF-aware fetch helper for AJAX requests (Course Week 4)
 */

export function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

export async function csrfFetch(url, options = {}) {
    const headers = new Headers(options.headers || {});
    headers.set('X-CSRF-TOKEN', getCsrfToken());
    headers.set('X-Requested-With', 'XMLHttpRequest');

    if (!(options.body instanceof FormData) && !headers.has('Content-Type')) {
        headers.set('Content-Type', 'application/json');
    }

    return fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers,
    });
}

// Expose helper globally for inline or module scripts
window.TeamBoard = {
    getCsrfToken,
    csrfFetch,
};

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile sidebar drawer toggle
    const openBtn = document.querySelector('[data-sidebar-open]');
    const closeBtns = document.querySelectorAll('[data-sidebar-close]');
    const sidebar = document.getElementById('mobile-sidebar');
    const backdrop = document.getElementById('mobile-sidebar-backdrop');

    const toggleSidebar = (isOpen) => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('-translate-x-full', !isOpen);
        backdrop.classList.toggle('hidden', !isOpen);
        sidebar.setAttribute('aria-hidden', String(!isOpen));
        if (openBtn) openBtn.setAttribute('aria-expanded', String(isOpen));
    };

    openBtn?.addEventListener('click', () => toggleSidebar(true));
    closeBtns.forEach((btn) => btn.addEventListener('click', () => toggleSidebar(false)));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            toggleSidebar(false);
            closeAllDropdowns();
        }
    });

    // 2. Accessible dropdown menus
    const closeAllDropdowns = () => {
        document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
            menu.classList.add('hidden');
        });
        document.querySelectorAll('[data-dropdown-toggle]').forEach((toggle) => {
            toggle.setAttribute('aria-expanded', 'false');
        });
    };

    document.querySelectorAll('[data-dropdown-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const targetId = toggle.getAttribute('data-dropdown-toggle');
            const menu = document.getElementById(targetId);
            if (!menu) return;

            const isHidden = menu.classList.contains('hidden');
            closeAllDropdowns();
            if (isHidden) {
                menu.classList.remove('hidden');
                toggle.setAttribute('aria-expanded', 'true');
            }
        });
    });

    document.addEventListener('click', closeAllDropdowns);

    // 3. Dismissible alert banners
    document.querySelectorAll('[data-alert-dismiss]').forEach((button) => {
        button.addEventListener('click', () => {
            const alert = button.closest('[role="alert"]');
            alert?.remove();
        });
    });
});
