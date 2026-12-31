const Alpine = window.Alpine;

Alpine.data('kasirDash', ({ checkUrl, lastId, version }) => ({
    tab: 'pending', q: '', lastId, version,
    now: Date.now(),
    sound: localStorage.getItem('kasirSound') !== 'off',
    pay: null, received: '', cancel: null, offline: false,

    init() {
        setInterval(() => { this.now = Date.now(); }, 15000);
        setInterval(() => this.poll(), 5000);
    },
    toggleSound() {
        this.sound = !this.sound;
        localStorage.setItem('kasirSound', this.sound ? 'on' : 'off');
        if (this.sound) window.chime();
    },

    /* Umur pesanan */
    mins(ts) { return Math.max(0, Math.floor((this.now - ts * 1000) / 60000)); },
    ago(ts) {
        const m = this.mins(ts);
        if (m < 1) return 'Baru saja';
        if (m < 60) return m + ' mnt';
        if (m < 1440) return Math.floor(m / 60) + ' jam ' + (m % 60) + ' mnt';
        return Math.floor(m / 1440) + ' hari';
    },
    late(ts, limit) { return this.mins(ts) >= limit; },
    match(text) { return !this.q.trim() || text.includes(this.q.trim().toLowerCase()); },

    /* Konfirmasi pembayaran */
    openPay(o) { this.pay = o; this.received = ''; if (o.method === 'cash') this.$nextTick(() => this.$refs.received?.focus()); },
    get cash() { return Number(String(this.received).replace(/\D/g, '')) || 0; },
    get change() { return this.cash - (this.pay?.total || 0); },
    get quickCash() {
        const t = this.pay?.total || 0;
        return [...new Set([t, ...[10000, 50000, 100000].map((n) => Math.ceil(t / n) * n)])].slice(0, 4);
    },

    async poll() {
        try {
            const r = await fetch(`${checkUrl}?last_id=${this.lastId}`, { headers: { Accept: 'application/json' } });
            if (r.status === 401 || r.redirected) return location.reload();
            if (!r.ok) throw new Error(r.status);
            const j = await r.json();
            this.offline = false;
            j.orders.forEach((o) => {
                window.toast(`Pesanan baru, Meja ${o.table_number} (${o.order_number}) ${window.rupiah(o.total)}`, 'info', 6000);
                this.lastId = Math.max(this.lastId, o.id);
            });
            if (j.orders.length && this.sound) window.chime();
            if (j.version !== this.version) await this.refresh(j.version);
        } catch { this.offline = true; }
    },
    /* Ganti isi papan saja, supaya dialog & pencarian yang terbuka tidak hilang */
    async refresh(version) {
        const r = await fetch(location.href);
        if (!r.ok) return;
        const fresh = new DOMParser().parseFromString(await r.text(), 'text/html').getElementById('board');
        if (!fresh) return;
        document.getElementById('board').innerHTML = fresh.innerHTML;
        this.version = version;
    },
}));
