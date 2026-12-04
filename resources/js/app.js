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

// Global Smart Collapse for /presensi Pages (Map, Advanced Options, Today History)
function initPresensiSmartCollapse() {
    document.querySelectorAll('[data-presensi-collapse]').forEach((panel) => {
        if (panel.dataset.collapseBound === '1') return;
        panel.dataset.collapseBound = '1';

        const toggle = panel.querySelector('.presensiCollapseToggle');
        const body = panel.querySelector('.presensiCollapseBody');
        const actionLabel = panel.querySelector('.presensiCollapseActionLabel');
        if (!toggle || !body) return;

        const setOpen = (isOpen) => {
            body.hidden = !isOpen;
            panel.classList.toggle('is-open', isOpen);
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (actionLabel) {
                actionLabel.textContent = isOpen
                    ? (toggle.dataset.labelClose || 'Tutup')
                    : (toggle.dataset.labelOpen || 'Buka');
            }
            if (isOpen) {
                window.setTimeout(() => {
                    window.dispatchEvent(new Event('resize'));
                }, 120);
            }
        };

        panel._setCollapseOpen = setOpen;

        toggle.addEventListener('click', () => {
            setOpen(body.hidden);
        });

        // Auto-sync live GPS status summary & auto-expand map if outside radius / error
        if (panel.dataset.presensiCollapse === 'location') {
            const summaryEl = panel.querySelector('[data-loc-summary]');
            const radarTitle = panel.querySelector('#radarTitle');
            const geofenceBadge = panel.querySelector('#geofenceBadge');

            const syncLocationSummary = () => {
                if (!summaryEl) return;
                const badgeText = geofenceBadge && !geofenceBadge.classList.contains('d-none')
                    ? geofenceBadge.textContent.trim()
                    : '';
                const radarText = radarTitle ? radarTitle.textContent.trim() : '';
                const text = badgeText || radarText;
                if (text) {
                    summaryEl.textContent = text;
                }
                const lower = text.toLowerCase();
                const hasIssue = lower.includes('di luar')
                    || lower.includes('gagal')
                    || lower.includes('ditolak')
                    || lower.includes('mock')
                    || lower.includes('palsu')
                    || (geofenceBadge && (geofenceBadge.classList.contains('outside') || geofenceBadge.classList.contains('error')));

                if (hasIssue && body.hidden && panel.dataset.autoOpenedOnce !== '1') {
                    panel.dataset.autoOpenedOnce = '1';
                    setOpen(true);
                }
            };

            const obs = new MutationObserver(syncLocationSummary);
            if (radarTitle) obs.observe(radarTitle, { childList: true, subtree: true, characterData: true });
            if (geofenceBadge) obs.observe(geofenceBadge, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['class'] });
            syncLocationSummary();
        }
    });

    // Live summary for Tutor Advanced Session Settings
    const advSummary = document.getElementById('advancedSesiSummary');
    if (advSummary) {
        const selectKat = document.getElementById('selectKategoriTutorial');
        const selectDur = document.getElementById('selectDurasi');
        const cbGab = document.getElementById('inputIsGabungan');
        const updateAdvSummary = () => {
            if (!selectKat || !selectKat.value) {
                advSummary.textContent = 'Belum dipilih (Wajib)';
                return;
            }
            const katText = selectKat.selectedOptions[0]
                ? selectKat.selectedOptions[0].textContent.trim().split('—')[0].trim()
                : 'Kategori SK';
            const durText = selectDur && selectDur.value ? `${parseFloat(selectDur.value)} Jam` : '';
            const gabText = cbGab && cbGab.checked ? ' • Gabungan' : '';
            advSummary.textContent = durText ? `${katText} • ${durText}${gabText}` : `${katText}${gabText}`;
        };
        [selectKat, selectDur, cbGab].forEach((el) => {
            if (el) el.addEventListener('change', updateAdvSummary);
        });
        updateAdvSummary();
    }

    // Live summary & auto-expand on alert for Tutor Student Selection
    const studentPanel = document.querySelector('[data-presensi-collapse="students"]');
    const studentSummary = document.getElementById('selectedSiswaSummary');
    if (studentPanel && studentSummary) {
        const countEl = document.getElementById('selectedSiswaCount');
        const mismatchAlert = document.getElementById('gabunganPaketMismatchAlert');

        const updateStudentSummary = () => {
            const checked = Array.from(studentPanel.querySelectorAll('.siswa-checkbox:checked'));
            if (checked.length === 0) {
                studentSummary.textContent = 'Belum ada murid dipilih';
            } else {
                const names = checked.slice(0, 2).map((cb) => {
                    const row = cb.closest('.siswa-item-row');
                    const nameEl = row ? row.querySelector('.text-dark') : null;
                    return nameEl ? nameEl.textContent.replace(/\(Sedang Berjalan\)/gi, '').trim() : '';
                }).filter(Boolean);
                const extra = checked.length > 2 ? `, +${checked.length - 2} lainnya` : '';
                studentSummary.textContent = names.length > 0
                    ? `${checked.length} Murid: ${names.join(', ')}${extra}`
                    : `${checked.length} Murid terpilih`;
            }

            if (mismatchAlert && !mismatchAlert.classList.contains('d-none') && typeof studentPanel._setCollapseOpen === 'function') {
                studentPanel._setCollapseOpen(true);
            }
        };

        studentPanel.addEventListener('change', (e) => {
            if (e.target && e.target.classList.contains('siswa-checkbox')) {
                updateStudentSummary();
            }
        });

        const studentObs = new MutationObserver(updateStudentSummary);
        if (countEl) studentObs.observe(countEl, { childList: true, subtree: true, characterData: true });
        if (mismatchAlert) studentObs.observe(mismatchAlert, { attributes: true, attributeFilter: ['class'] });

        updateStudentSummary();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPresensiSmartCollapse);
} else {
    initPresensiSmartCollapse();
}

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
