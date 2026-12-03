import 'leaflet/dist/leaflet.css';
import './bootstrap';
import './app-notifications';
import './offline-presensi';
import './push-notification';
import './leaflet-presensi';
import './searchable-select';
import './file-uploader';
import './rupiah-input';
import './theme-toggle';

// Global Mobile Filter Accordion Toggle
document.addEventListener('click', function (e) {
    const header = e.target.closest('.laporanFilterHeaderMobile, .filterHeaderMobile');
    if (!header) return;

    const card = header.closest('.laporanFilterCard, .filter-card, .filterCard') || header.parentElement;
    if (!card) return;

    const formBody = card.querySelector('.laporanFilterFormBody, .filterFormBody, form');
    if (!formBody) return;

    const isOpened = formBody.classList.toggle('filter-open');
    const btn = header.querySelector('.btnToggleFilterMobile');
    const text = header.querySelector('.filterToggleText, [id$="FilterToggleText"], [id$="filterToggleText"]');
    const icon = header.querySelector('.filterToggleIcon, [id$="FilterToggleIcon"], [id$="filterToggleIcon"], ion-icon[name*="chevron"]');

    if (btn) btn.setAttribute('aria-expanded', isOpened ? 'true' : 'false');
    if (text) text.textContent = isOpened ? 'Tutup Filter' : 'Buka Filter';
    if (icon) icon.setAttribute('name', isOpened ? 'chevron-up-outline' : 'chevron-down-outline');
});

// Global Form Double-Submit Protection (POST/PUT/PATCH/DELETE)
document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;

    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'GET' || form.hasAttribute('data-allow-resubmit')) return;

    if (form.dataset.submitting === 'true') {
        e.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';
    const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
    submitButtons.forEach((btn) => {
        btn.dataset.submitting = 'true';
        btn.classList.add('is-submitting');
    });

    // Fallback unlock after 8s in case validation/download keeps page open
    window.setTimeout(() => {
        delete form.dataset.submitting;
        submitButtons.forEach((btn) => {
            delete btn.dataset.submitting;
            btn.classList.remove('is-submitting');
        });
    }, 8000);
});

// Accessible Modal Close & Escape Key Handler
document.addEventListener('click', function (e) {
    const closeBtn = e.target.closest('[data-modal-close]');
    if (closeBtn) {
        const targetId = closeBtn.getAttribute('data-modal-close');
        const modal = targetId ? document.getElementById(targetId) : closeBtn.closest('.ds-modal-backdrop');
        if (modal) {
            modal.setAttribute('hidden', 'hidden');
            document.body.style.overflow = '';
        }
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    const openModals = document.querySelectorAll('.ds-modal-backdrop:not([hidden])');
    openModals.forEach((modal) => {
        modal.setAttribute('hidden', 'hidden');
    });
    if (openModals.length > 0) {
        document.body.style.overflow = '';
    }
});
