import Alpine from 'alpinejs';

window.Alpine = Alpine;

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

/* ── Tema ── (kelas awal dipasang skrip kecil di <head> supaya tidak berkedip) */
window.toggleDarkMode = () => {
    const dark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('darkMode', dark);
    window.dispatchEvent(new CustomEvent('theme-changed'));
};

/* ── Format ── */
window.rupiah = (v) => 'Rp ' + Math.round(v || 0).toLocaleString('id-ID');

/* ── Toast ── teks selalu lewat textContent, bukan innerHTML */
const TOAST_ICONS = {
    success: '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
    error: '<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
    info: '<path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/>',
};
window.toast = (msg, type = 'success', ms = 3500) => {
    let host = document.getElementById('toasts');
    if (!host) {
        host = document.createElement('div');
        host.id = 'toasts';
        host.setAttribute('role', 'status');
        host.setAttribute('aria-live', 'polite');
        document.body.appendChild(host);
    }
    const el = document.createElement('div');
    el.className = 'toast is-ringing';
    el.innerHTML = `<svg class="icon ${type === 'info' ? 'i-bell' : ''}" viewBox="0 0 24 24" aria-hidden="true">${TOAST_ICONS[type] || TOAST_ICONS.success}</svg><span></span>`;
    el.querySelector('span').textContent = msg;
    host.appendChild(el);
    while (host.children.length > 3) host.firstElementChild.remove();
    setTimeout(() => el.classList.add('is-out'), ms);
    setTimeout(() => el.remove(), ms + 250);
};

/* ── Bunyi "ting" dua nada ── */
let audio;
window.chime = () => {
    try {
        audio ??= new (window.AudioContext || window.webkitAudioContext)();
        audio.resume();
        [[880, 0], [1318.5, 0.16]].forEach(([freq, at]) => {
            const osc = audio.createOscillator();
            const gain = audio.createGain();
            const t = audio.currentTime + at;
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(0.0001, t);
            gain.gain.exponentialRampToValueAtTime(0.25, t + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.7);
            osc.connect(gain).connect(audio.destination);
            osc.start(t);
            osc.stop(t + 0.75);
        });
    } catch { /* perangkat tanpa audio */ }
};

/* ── Salin teks ── */
window.copyText = async (text, label = 'Disalin') => {
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        // http biasa (bukan localhost) tidak punya Clipboard API
        const area = document.createElement('textarea');
        area.value = text;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        document.execCommand('copy');
        area.remove();
    }
    window.toast(label);
};

/* ── Angka menghitung naik: <span data-count="1200" data-rupiah> ── */
window.countTo = (el, to, money = false) => {
    const write = (v) => { el.textContent = money ? window.rupiah(v) : Math.round(v).toLocaleString('id-ID'); };
    const from = Number(el.dataset.now || 0);
    el.dataset.now = to;
    if (reduceMotion.matches || document.hidden || from === to) return write(to);
    const start = performance.now();
    const step = (now) => {
        if (Number(el.dataset.now) !== to) return;
        const p = Math.min(1, (now - start) / 700);
        write(from + (to - from) * (1 - (1 - p) ** 3));
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
};

/* ── Dialog konfirmasi: <form data-confirm="..." data-confirm-label="Hapus"> ── */
document.addEventListener('submit', (e) => {
    const form = e.target;
    const dialog = document.getElementById('confirm-dialog');
    if (form.dataset.confirm && dialog && !form.dataset.ok) {
        e.preventDefault();
        dialog.querySelector('[data-text]').textContent = form.dataset.confirm;
        const yes = dialog.querySelector('[data-yes]');
        yes.querySelector('span').textContent = form.dataset.confirmLabel || 'Hapus';
        yes.onclick = () => { form.dataset.ok = '1'; dialog.close(); form.requestSubmit(); };
        dialog.showModal();
        return;
    }
    // Cegah kirim ganda + tampilkan pemuatan
    if (form.method === 'post' && !e.defaultPrevented) {
        const btn = e.submitter;
        if (form.dataset.sending) return e.preventDefault();
        form.dataset.sending = '1';
        if (btn) { btn.setAttribute('aria-busy', 'true'); btn.style.opacity = '.65'; }
    }
});
window.addEventListener('pageshow', () => document.querySelectorAll('form[data-sending]').forEach((f) => {
    delete f.dataset.sending;
    f.querySelectorAll('[aria-busy]').forEach((b) => { b.removeAttribute('aria-busy'); b.style.opacity = ''; });
}));

/* ── Lonceng notifikasi (kasir & admin) ── */
Alpine.data('notifBell', (url, readUrl) => ({
    open: false, items: [], unread: 0, ringing: false,
    init() { this.load(); setInterval(() => document.hidden || this.load(), 20000); },
    async load() {
        try {
            const r = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const j = await r.json();
            if (j.unread > this.unread) { this.ringing = false; this.$nextTick(() => { this.ringing = true; }); }
            this.items = j.items; this.unread = j.unread;
        } catch { /* offline: coba lagi di putaran berikutnya */ }
    },
    async toggle() {
        this.open = !this.open;
        if (!this.open || !this.unread) return;
        this.unread = 0; this.ringing = false;
        await fetch(readUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' } });
    },
}));

/* Modul halaman (pages/*.js) mendaftar komponen dulu, baru Alpine dijalankan */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-count]').forEach((el) => window.countTo(el, Number(el.dataset.count), 'rupiah' in el.dataset));
    Alpine.start();
});
