import Alpine from 'alpinejs';
import { createIcons } from 'lucide';
import * as icons from './icons';

/* ------------------------------------------------------------------ *
 * Ikon: <i data-lucide="car"></i> -> SVG. Juga untuk elemen yang
 * ditambahkan belakangan (toast, dialog, dsb).
 * ------------------------------------------------------------------ */
const renderIcons = () => {
    if (!document.querySelector('[data-lucide]')) return;
    createIcons({ icons, attrs: { 'stroke-width': 1.75 } });
    // SVG hasil Lucide masih membawa data-lucide. Tanpa dihapus, observer di bawah merender ulang tanpa henti.
    document.querySelectorAll('[data-lucide]').forEach(el => el.removeAttribute('data-lucide'));
};
let iconQueued = false;
new MutationObserver(() => {
    if (iconQueued) return;
    iconQueued = true;
    requestAnimationFrame(() => { iconQueued = false; renderIcons(); cekGambarKosong(); hitungNaik(); });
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

/* ------------------------------------------------------------------ *
 * Gambar pengganti: foto mobil/identitas yang kosong atau gagal dimuat
 * diganti ilustrasi netral, bukan ikon gambar rusak.
 * ------------------------------------------------------------------ */
const GAMBAR_KOSONG = 'data:image/svg+xml,' + encodeURIComponent(
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 100"><rect width="160" height="100" fill="#edf2ee"/>
     <g transform="translate(62 32) scale(1.5)" fill="none" stroke="#a9b7af" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
     <path d="m21 8-2 2-1.5-3.7A2 2 0 0 0 15.646 5H8.4a2 2 0 0 0-1.903 1.257L5 10 3 8"/><path d="M7 14h.01"/><path d="M17 14h.01"/>
     <rect width="18" height="8" x="3" y="10" rx="2"/><path d="M5 18v2"/><path d="M19 18v2"/></g></svg>`);
const pakaiPengganti = img => {
    if (img.getAttribute('src') === GAMBAR_KOSONG) return;
    img.classList.add('img-fallback');
    img.src = GAMBAR_KOSONG;
};
document.addEventListener('error', e => { if (e.target instanceof HTMLImageElement) pakaiPengganti(e.target); }, true);
const cekGambarKosong = () => document.querySelectorAll('img:not([src]), img[src=""]').forEach(pakaiPengganti);

/* ------------------------------------------------------------------ *
 * Garis progres di atas halaman saat berpindah halaman atau kirim form.
 * ------------------------------------------------------------------ */
const progres = () => document.getElementById('progress-bar');
document.addEventListener('click', e => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
    if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-live')) return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search && url.hash)) return;
    if (/\/(nota|csv)(\/|$|\?)/.test(url.pathname)) return; // unduhan, bukan pindah halaman
    progres()?.classList.add('aktif');
});
document.addEventListener('submit', e => {
    setTimeout(() => { if (!e.defaultPrevented && !e.target.matches('form[data-live]')) progres()?.classList.add('aktif'); });
});
window.addEventListener('pageshow', () => progres()?.classList.remove('aktif'));

/* ------------------------------------------------------------------ *
 * Angka menghitung naik saat pertama tampil: <span data-hitung="12">12</span>
 * ------------------------------------------------------------------ */
const hitungNaik = () => {
    const kurangiGerak = matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-hitung]:not([data-dihitung])').forEach(el => {
        el.dataset.dihitung = '1';
        const target = Number(el.dataset.hitung) || 0;
        if (kurangiGerak || target === 0) return;
        const mulai = performance.now(), durasi = Math.min(900, 350 + target * 40);
        const langkah = t => {
            const p = Math.min(1, (t - mulai) / durasi), e = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * e).toLocaleString('id-ID');
            if (p < 1) requestAnimationFrame(langkah);
        };
        requestAnimationFrame(langkah);
    });
};

/* Sidebar bisa diciutkan di desktop; pilihan disimpan di browser. */
Alpine.store('sidebar', {
    ciut: localStorage.getItem('sidebar-ciut') === '1',
    toggle() { this.ciut = !this.ciut; localStorage.setItem('sidebar-ciut', this.ciut ? '1' : '0'); },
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

/* ------------------------------------------------------------------ *
 * Menu melayang: posisi fixed mengikuti tombol, jadi tidak terpotong
 * tabel/kartu. x-data="menu", tombol @click="toggle($event)", panel x-ref="panel".
 * ------------------------------------------------------------------ */
Alpine.data('menu', () => ({
    open: false,
    init() {
        // Jangan menutup saat isian di dalam menu sedang diketik (keyboard HP memicu scroll).
        this.tutup = e => {
            const p = this.$refs.panel;
            if (this.open && !p?.contains(e.target) && !p?.contains(document.activeElement)) this.open = false;
        };
        window.addEventListener('scroll', this.tutup, true);
    },
    destroy() {
        window.removeEventListener('scroll', this.tutup, true);
    },
    toggle(e) {
        const tombol = e.currentTarget.getBoundingClientRect();
        this.open = !this.open;
        if (!this.open) return;
        this.$nextTick(() => {
            const p = this.$refs.panel, w = p.offsetWidth, h = p.offsetHeight;
            const bawah = tombol.bottom + 6 + h <= window.innerHeight - 8;
            const kiri = document.querySelector('main').getBoundingClientRect().left + 8; // jangan sampai di balik sidebar
            p.style.left = Math.min(Math.max(kiri, tombol.right - w), window.innerWidth - w - 8) + 'px';
            p.style.top = Math.max(8, bawah ? tombol.bottom + 6 : tombol.top - h - 6) + 'px';
        });
    },
}));

/* ------------------------------------------------------------------ *
 * Filter langsung: form[data-live] & a[data-live] memperbarui setiap
 * [data-live-region] (dicocokkan lewat id) tanpa memuat ulang halaman.
 * ------------------------------------------------------------------ */
let liveAbort = null, liveTimer = null;
async function muatLive(url) {
    clearTimeout(liveTimer);
    liveAbort?.abort();
    const ctrl = liveAbort = new AbortController();
    document.body.classList.add('live-loading');
    try {
        const res = await fetch(url, { signal: ctrl.signal, headers: { Accept: 'text/html' } });
        if (!res.ok || res.redirected) return location.assign(url);
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        document.querySelectorAll('[data-live-region]').forEach(el => {
            const baru = doc.getElementById(el.id);
            if (baru) el.replaceWith(document.importNode(baru, true));
        });
        history.replaceState(null, '', url);
    } catch (e) {
        if (e.name !== 'AbortError') location.assign(url);
    } finally {
        if (liveAbort === ctrl) document.body.classList.remove('live-loading');
    }
}
const urlForm = form => {
    const q = new URLSearchParams([...new FormData(form)].filter(([, v]) => v !== ''));
    return form.action.split('?')[0] + (q.size ? '?' + q : '');
};
document.addEventListener('input', e => {
    const form = e.target.closest('form[data-live]');
    if (!form) return;
    clearTimeout(liveTimer);
    liveTimer = setTimeout(() => muatLive(urlForm(form)), e.target.type === 'search' ? 300 : 0);
});
document.addEventListener('submit', e => {
    if (!e.target.matches('form[data-live]')) return;
    e.preventDefault();
    muatLive(urlForm(e.target));
});
document.addEventListener('click', e => {
    const a = e.target.closest('a[data-live]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey || !document.querySelector('[data-live-region]')) return;
    e.preventDefault();
    muatLive(a.href);
});

/* ------------------------------------------------------------------ *
 * Pencarian cepat (Ctrl+K): pindah menu, aksi, atau cari data.
 * ------------------------------------------------------------------ */
Alpine.data('palette', ({ menu, cari }) => ({
    open: false, q: '', aktif: 0,
    buka() {
        this.open = true; this.q = ''; this.aktif = 0;
        this.$root.style.removeProperty('display'); // x-show baru tampil di frame berikutnya; elemen tersembunyi tidak bisa difokus
        this.$refs.q.focus();
    },
    get hasil() {
        const q = this.q.trim(), k = q.toLowerCase();
        const cocok = menu.filter(m => !k || m.label.toLowerCase().includes(k));
        if (!q) return cocok;
        return [...cocok, ...cari.map(c => ({ label: `Cari "${q}" di ${c.label}`, url: `${c.url}?search=${encodeURIComponent(q)}` }))];
    },
    geser(n) {
        this.aktif = (this.aktif + n + this.hasil.length) % this.hasil.length;
        this.$nextTick(() => this.$refs.daftar.querySelector('[aria-selected=true]')?.scrollIntoView({ block: 'nearest' }));
    },
    pilih() { const h = this.hasil[this.aktif]; if (h) location.assign(h.url); },
}));

/* Papan armada di dashboard: pilih pelat untuk melihat detail & aksinya. */
Alpine.data('armada', mobil => ({
    mobil, filter: null,
    pilih: (mobil.find(m => m.status === 'terlambat') ?? mobil[0])?.id,
    get terpilih() { return this.mobil.find(m => m.id === this.pilih); },
    saring(s) {
        this.filter = this.filter === s ? null : s;
        if (this.filter && this.terpilih?.status !== s) this.pilih = this.mobil.find(m => m.status === s)?.id;
    },
}));

/* Grafik pendapatan: arahkan/fokus ke batang untuk membaca bulannya. */
Alpine.data('grafikPendapatan', data => ({
    rentang: 6, sorot: null,
    get batang() { return data.slice(-this.rentang); },
    get maks() { return Math.max(1, ...this.batang.map(b => b.total)); },
    get tampil() { return this.batang[this.sorot] ?? this.batang[this.batang.length - 1]; },
    ringkas: n => n >= 1e6 ? (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt' : n > 0 ? Math.round(n / 1e3) + ' rb' : '0',
}));

window.Alpine = Alpine;

document.addEventListener('DOMContentLoaded', () => {
    renderIcons();
    cekGambarKosong();
    hitungNaik();
    (window.__flash || []).forEach((t, i) => setTimeout(() => window.toast.show(t), 150 + i * 120));
});

Alpine.start();
