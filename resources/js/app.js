import Alpine from 'alpinejs';
import { createIcons } from 'lucide';
import * as icons from './icons';

/* ------------------------------------------------------------------ *
 * Ikon: <i data-lucide="car"></i> -> SVG. Juga untuk elemen yang
 * ditambahkan belakangan (toast, dialog, dsb).
 * ------------------------------------------------------------------ */
const renderIcons = () => createIcons({ icons, attrs: { 'stroke-width': 1.75 } });
let iconQueued = false;
new MutationObserver(() => {
    if (iconQueued) return;
    iconQueued = true;
    requestAnimationFrame(() => { iconQueued = false; renderIcons(); });
}).observe(document.documentElement, { childList: true, subtree: true });

/* ------------------------------------------------------------------ *
 * Toast (gaya "Sonner"): tumpuk di pojok kanan bawah, berhenti saat
 * di-hover, bisa ditutup, mendukung tombol aksi.
 *   window.toast.success('Judul', 'Pesan')
 *   window.toast.show({ type, title, message, action: {label, url}, duration })
 * ------------------------------------------------------------------ */
Alpine.store('toasts', {
    items: [],
    seq: 0,
    show({ type = 'info', title = '', message = '', action = null, duration = 4500 } = {}) {
        const id = ++this.seq;
        const t = { id, type, title, message, action, duration, remaining: duration, visible: false, timer: null, startedAt: 0 };
        this.items.push(t);
        if (this.items.length > 4) this.dismiss(this.items[0].id);
        requestAnimationFrame(() => { const x = this.find(id); if (x) { x.visible = true; this.resume(id); } });
        return id;
    },
    find(id) { return this.items.find(t => t.id === id); },
    pause(id) {
        const t = this.find(id);
        if (!t || !t.timer) return;
        clearTimeout(t.timer);
        t.timer = null;
        t.remaining -= Date.now() - t.startedAt;
    },
    resume(id) {
        const t = this.find(id);
        if (!t || t.timer || t.duration === 0) return;
        t.startedAt = Date.now();
        t.timer = setTimeout(() => this.dismiss(id), Math.max(t.remaining, 800));
    },
    dismiss(id) {
        const t = this.find(id);
        if (!t) return;
        clearTimeout(t.timer);
        t.visible = false;
        setTimeout(() => { this.items = this.items.filter(x => x.id !== id); }, 250);
    },
});

window.toast = {
    show: opts => Alpine.store('toasts').show(opts),
    success: (title, message) => window.toast.show({ type: 'success', title, message }),
    error: (title, message) => window.toast.show({ type: 'error', title, message, duration: 7000 }),
    info: (title, message) => window.toast.show({ type: 'info', title, message }),
    warning: (title, message) => window.toast.show({ type: 'warning', title, message, duration: 6000 }),
};

/* ------------------------------------------------------------------ *
 * Dialog konfirmasi (pengganti confirm()).
 *   await window.confirmDialog({ title, message, confirmText, danger })
 * Form/tombol: <form data-confirm="Pesan" data-confirm-title="..." data-danger>
 * ------------------------------------------------------------------ */
Alpine.store('confirm', {
    open: false, title: '', message: '', confirmText: 'Lanjutkan', cancelText: 'Batal', danger: false, resolve: null,
    ask(opts = {}) {
        Object.assign(this, { title: 'Apakah Anda yakin?', message: '', confirmText: 'Lanjutkan', cancelText: 'Batal', danger: false }, opts);
        this.open = true;
        return new Promise(r => { this.resolve = r; });
    },
    close(result) {
        this.open = false;
        this.resolve?.(result);
        this.resolve = null;
    },
});
window.confirmDialog = opts => Alpine.store('confirm').ask(opts);

document.addEventListener('submit', async e => {
    const form = e.target;
    if (!form.matches('form[data-confirm]') || form.dataset.confirmed) return;
    e.preventDefault();
    const ok = await window.confirmDialog({
        title: form.dataset.confirmTitle || 'Apakah Anda yakin?',
        message: form.dataset.confirm,
        confirmText: form.dataset.confirmText || (form.hasAttribute('data-danger') ? 'Hapus' : 'Lanjutkan'),
        danger: form.hasAttribute('data-danger'),
    });
    if (ok) {
        form.dataset.confirmed = '1';
        form.requestSubmit(e.submitter);
    }
});

/* Tombol submit menampilkan status memproses & mencegah klik ganda. */
document.addEventListener('submit', e => {
    if (e.defaultPrevented) return;
    const btn = e.submitter;
    if (btn && btn.matches('[data-loading]')) {
        btn.disabled = true;
        btn.dataset.originalHtml = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader-circle" class="animate-spin"></i> ' + (btn.dataset.loading || 'Memproses...');
    }
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-original-html]').forEach(b => {
        b.innerHTML = b.dataset.originalHtml; b.disabled = false; delete b.dataset.originalHtml;
    });
    document.querySelectorAll('form[data-confirmed]').forEach(f => delete f.dataset.confirmed);
});

/* ------------------------------------------------------------------ *
 * Lightbox: klik <img data-preview data-title="...">
 * ------------------------------------------------------------------ */
Alpine.store('lightbox', { src: null, title: '' });
document.addEventListener('click', e => {
    const img = e.target.closest('img[data-preview]');
    if (!img) return;
    Alpine.store('lightbox').title = img.dataset.title || img.alt || '';
    Alpine.store('lightbox').src = img.dataset.full || img.src;
});

/* Format rupiah untuk komponen Alpine. */
window.rupiah = n => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');

/* Pratinjau file upload: x-data="filePreview('url-lama')" */
Alpine.data('filePreview', (initial = null) => ({
    preview: initial,
    fileName: '',
    dragging: false,
    pick(e) {
        const file = e.target.files[0];
        if (!file) return;
        this.fileName = file.name;
        this.preview = URL.createObjectURL(file);
    },
    drop(e) {
        this.dragging = false;
        const input = this.$refs.file;
        if (!e.dataTransfer.files.length) return;
        input.files = e.dataTransfer.files;
        input.dispatchEvent(new Event('change'));
    },
}));

window.Alpine = Alpine;

document.addEventListener('DOMContentLoaded', () => {
    renderIcons();
    (window.__flash || []).forEach((t, i) => setTimeout(() => window.toast.show(t), 150 + i * 120));
});

Alpine.start();
