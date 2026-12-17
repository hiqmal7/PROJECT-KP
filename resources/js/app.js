import { createIcons, icons } from 'lucide';
import Alpine from 'alpinejs';

function initIcons() {
    createIcons({
        icons,
        attrs: {
            class: ['lucide'],
        },
    });
}

initIcons();

window.LucideIcons = { initIcons };

function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('modal-hidden');
    document.body.classList.add('overflow-hidden');
    const closeBtn = el.querySelector('[data-modal-close]');
    if (closeBtn) closeBtn.focus();
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('modal-hidden');
    document.body.classList.remove('overflow-hidden');
}

window.openModal = openModal;
window.closeModal = closeModal;

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-modal-open]');
    if (opener) {
        openModal(opener.dataset.modalOpen);
        return;
    }

    const closer = event.target.closest('[data-modal-close]');
    if (closer) {
        closeModal(closer.dataset.target || null);
        return;
    }

    const overlay = event.target.closest('[data-modal]');
    if (overlay && event.target === overlay) {
        closeModal(overlay.id);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.modal-overlay:not(.modal-hidden)').forEach((modal) => closeModal(modal.id));
});

let pendingConfirm = null;

window.showConfirm = function (message, callback) {
    const modal = document.getElementById('confirm-modal');
    const text = document.getElementById('confirm-modal-text');
    if (!modal || !text) {
        callback();
        return;
    }
    text.textContent = message;
    pendingConfirm = callback;
    openModal('confirm-modal');
};

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (!form || form.dataset.confirmed === '1') return;
    event.preventDefault();
    showConfirm(form.dataset.confirm, () => {
        form.dataset.confirmed = '1';
        form.submit();
    });
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('#confirm-modal-yes')) return;
    const callback = pendingConfirm;
    pendingConfirm = null;
    if (typeof callback === 'function') callback();
});

window.Alpine = Alpine;

Alpine.data('selectFilter', (options, selected = '') => ({
    q: '',
    selected: String(selected ?? ''),

    get filtered() {
        const query = this.q.trim().toLowerCase();
        const entries = Object.entries(options ?? {}).map(([value, label]) => ({
            value: String(value),
            label: String(label),
        }));

        if (!query) {
            return entries;
        }

        return entries.filter(
            (opt) => opt.value === this.selected || opt.label.toLowerCase().includes(query)
        );
    },
}));

Alpine.data('priceInput', (initial = '') => ({
    raw: String(initial ?? ''),
    display: '',

    init() {
        const parsed = parseFloat(String(this.raw).replace(/[^\d.]/g, ''));
        this.raw = Number.isFinite(parsed) ? String(Math.floor(parsed)) : '';
        this.display = this.format(this.raw);
    },

    format(digits) {
        return String(digits).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    },

    onInput(event) {
        this.raw = event.target.value.replace(/\D/g, '');
        this.display = this.format(this.raw);
    },
}));

Alpine.start();