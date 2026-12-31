const Alpine = window.Alpine;

/* Halaman menu pelanggan. `menus` = {id: {name, price, stock, variants, ...}} */
Alpine.data('customerMenu', ({ token, menus, methods }) => ({
    menus, methods,
    search: '', cat: null,
    items: [], notes: '',
    method: methods.length === 1 ? methods[0] : '',
    showCart: false, detail: null, sending: false, bump: false, activeOrder: null,

    init() {
        this.key = 'cafepos_cart_' + token;
        try {
            const saved = JSON.parse(localStorage.getItem(this.key) || '[]');
            // Harga & stok bisa berubah sejak kunjungan terakhir
            this.items = saved.filter((i) => this.menus[i.id]?.stock > 0).map((i) => ({ ...i, price: this.menus[i.id].price }));
            this.items = this.items.filter((it, n) => {
                const before = this.items.slice(0, n).filter((x) => x.id === it.id).reduce((s, x) => s + x.qty, 0);
                it.qty = Math.min(it.qty, this.menus[it.id].stock - before);
                return it.qty > 0;
            });
        } catch { this.items = []; }
        try { this.activeOrder = JSON.parse(localStorage.getItem('cafepos_order_' + token)); } catch { /* abaikan */ }
        this.$watch('showCart', (v) => { document.body.style.overflow = v ? 'hidden' : ''; });
        this.$watch('detail', (v) => { document.body.style.overflow = v ? 'hidden' : ''; });
        window.addEventListener('pageshow', () => { this.sending = false; });
    },

    get totalQty() { return this.items.reduce((s, i) => s + i.qty, 0); },
    get total() { return this.items.reduce((s, i) => s + i.qty * i.price, 0); },
    get visibleCount() { return Object.keys(this.menus).filter((id) => this.match(id)).length; },

    match(id) {
        const m = this.menus[id];
        const q = this.search.trim().toLowerCase();
        return (this.cat === null || this.cat === m.category) && (!q || (m.name + ' ' + (m.description || '')).toLowerCase().includes(q));
    },
    qtyOf(id) { return this.items.filter((i) => i.id === Number(id)).reduce((s, i) => s + i.qty, 0); },
    left(id) { return this.menus[id].stock - this.qtyOf(id); },
    save() { localStorage.setItem(this.key, JSON.stringify(this.items)); },
    variantText(v) { return Object.values(v || {}).join(', '); },

    open(id) {
        const m = this.menus[id];
        const variant = {};
        (m.variants || []).forEach((g) => { variant[g.name] = g.options[0]; });
        this.detail = { id: Number(id), ...m, variant, note: '', qty: 1, photo: 0 };
    },
    quickAdd(id, ev) {
        if (this.menus[id].variants?.length) return this.open(id);
        this.push(Number(id), {}, '', 1, ev?.currentTarget);
    },
    addDetail(ev) {
        const d = this.detail;
        if (this.push(d.id, d.variant, d.note.trim(), d.qty, ev.currentTarget)) this.detail = null;
    },
    push(id, variant, note, qty, from) {
        const m = this.menus[id];
        if (qty > this.left(id)) {
            window.toast(`Stok ${m.name} tinggal ${m.stock}`, 'error');
            return false;
        }
        const same = this.items.find((i) => i.id === id && i.note === note && JSON.stringify(i.variant) === JSON.stringify(variant));
        if (same) same.qty += qty;
        else this.items.push({ id, name: m.name, price: m.price, variant: { ...variant }, note, qty });
        this.save();
        this.fly(from);
        this.bump = false;
        this.$nextTick(() => { this.bump = true; });
        return true;
    },
    inc(i) {
        const it = this.items[i];
        if (this.left(it.id) <= 0) return window.toast(`Stok ${it.name} tinggal ${this.menus[it.id].stock}`, 'error');
        it.qty++; this.save();
    },
    dec(i) {
        if (--this.items[i].qty <= 0) this.items.splice(i, 1);
        this.save();
        if (!this.items.length) this.showCart = false;
    },
    decById(id) {
        const i = this.items.findLastIndex((x) => x.id === Number(id));
        if (i >= 0) this.dec(i);
    },

    /* Titik kecil terbang dari tombol ke bar keranjang */
    fly(from) {
        if (!from || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const a = from.getBoundingClientRect();
        const dot = document.createElement('div');
        dot.style.cssText = `position:fixed;z-index:60;width:16px;height:16px;border-radius:99px;background:rgb(var(--accent));left:${a.left + a.width / 2 - 8}px;top:${a.top}px;pointer-events:none`;
        document.body.appendChild(dot);
        const dx = innerWidth / 2 - a.left - a.width / 2;
        const dy = innerHeight - 56 - a.top;
        dot.animate([
            { transform: 'translate(0,0) scale(1)' },
            { transform: `translate(${dx * 0.4}px, ${Math.min(-40, dy * 0.1)}px) scale(1.3)`, offset: 0.35 },
            { transform: `translate(${dx}px, ${dy}px) scale(.4)`, opacity: 0.6 },
        ], { duration: 520, easing: 'cubic-bezier(.4,0,.6,1)' }).onfinish = () => dot.remove();
    },
}));

/* Halaman lacak pesanan */
Alpine.data('trackOrder', ({ token, statusUrl, trackUrl, number, status, paymentStatus, reason, justPlaced }) => ({
    status, paymentStatus, reason,
    steps: ['menunggu_konfirmasi', 'diproses', 'siap', 'selesai'],
    init() {
        if (justPlaced) localStorage.removeItem('cafepos_cart_' + token);
        this.remember();
        if (!this.finished) this.timer = setInterval(() => document.hidden || this.poll(), 4000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden && !this.finished) this.poll(); });
    },
    get finished() { return ['selesai', 'dibatalkan'].includes(this.status); },
    get step() { return this.status === 'dikonfirmasi' ? 1 : this.steps.indexOf(this.status); },
    get fill() { return [0.12, 0.55, 1, 1][this.step] ?? 0; },
    remember() {
        const key = 'cafepos_order_' + token;
        if (this.finished) localStorage.removeItem(key);
        else localStorage.setItem(key, JSON.stringify({ url: trackUrl, number }));
    },
    async poll() {
        try {
            const r = await fetch(statusUrl, { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const j = await r.json();
            this.paymentStatus = j.payment_status;
            this.reason = j.cancellation_reason;
            if (j.status === this.status) return;
            this.status = j.status;
            this.remember();
            if (this.finished) clearInterval(this.timer);
            window.toast('Status pesanan: ' + j.status_label, 'info');
            if (j.status === 'siap') { window.chime(); navigator.vibrate?.([200, 100, 200]); }
        } catch { /* sinyal hilang: coba lagi */ }
    },
}));
