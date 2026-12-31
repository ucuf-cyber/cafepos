import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';
import { Chart, LineController, LineElement, PointElement, BarController, BarElement, CategoryScale, LinearScale, Tooltip, Filler } from 'chart.js';

Chart.register(LineController, LineElement, PointElement, BarController, BarElement, CategoryScale, LinearScale, Tooltip, Filler);
Chart.defaults.font.family = '"Plus Jakarta Sans Variable", sans-serif';

const css = (name, alpha = 1) => `rgb(${getComputedStyle(document.documentElement).getPropertyValue('--' + name).trim()} / ${alpha})`;
// Tanggal lokal; toISOString() memakai UTC dan bisa mundur sehari di WIB
const ymd = (d) => [d.getFullYear(), String(d.getMonth() + 1).padStart(2, '0'), String(d.getDate()).padStart(2, '0')].join('-');
const short = (v) => (v >= 1e6 ? (v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt' : v >= 1e3 ? Math.round(v / 1e3) + ' rb' : v);

/* Garis bantu vertikal mengikuti kursor */
const crosshair = {
    id: 'crosshair',
    afterDatasetsDraw(chart) {
        const p = chart.tooltip?.getActiveElements()?.[0];
        if (!p || chart.config.type === 'bar') return;
        const { ctx, chartArea: a } = chart;
        ctx.save();
        ctx.strokeStyle = css('muted', 0.5);
        ctx.beginPath(); ctx.moveTo(p.element.x, a.top); ctx.lineTo(p.element.x, a.bottom); ctx.stroke();
        ctx.restore();
    },
};

window.Alpine.data('ownerDash', ({ dataUrl, exportBase, from, to }) => {
    let chart = null; // di luar state Alpine supaya tidak dibungkus Proxy
    let request = 0;
    return {
        from, to, preset: '', loading: true, failed: false,
        kpi: {}, payments: [], daily: [], topMenus: [], byCategory: [], heatmap: [], lowStock: [],
        chartType: 'area', showTable: false,
        presets: [['today', 'Hari ini'], ['yesterday', 'Kemarin'], ['7d', '7 hari'], ['30d', '30 hari'], ['this_month', 'Bulan ini'], ['last_month', 'Bulan lalu'], ['this_year', 'Tahun ini']],
        days: [{ dow: 2, label: 'Sen' }, { dow: 3, label: 'Sel' }, { dow: 4, label: 'Rab' }, { dow: 5, label: 'Kam' }, { dow: 6, label: 'Jum' }, { dow: 7, label: 'Sab' }, { dow: 1, label: 'Min' }],

        init() {
            const opt = (key) => ({ dateFormat: 'Y-m-d', altInput: true, altFormat: 'j M Y', altInputClass: 'input', locale: Indonesian, defaultDate: this[key], disableMobile: true, onChange: (_, v) => { this[key] = v; this.preset = ''; } });
            this.fpFrom = flatpickr(this.$refs.from, opt('from'));
            this.fpTo = flatpickr(this.$refs.to, opt('to'));
            this.preset = this.presets.map(([p]) => p).find((p) => { const [f, t] = this.range(p); return f === from && t === to; }) || '';
            window.addEventListener('theme-changed', () => this.draw());
            this.fetchData();
        },
        range(p) {
            const n = new Date();
            const day = (back) => new Date(n.getFullYear(), n.getMonth(), n.getDate() - back);
            const r = {
                today: [day(0), day(0)], yesterday: [day(1), day(1)], '7d': [day(6), day(0)], '30d': [day(29), day(0)],
                this_month: [new Date(n.getFullYear(), n.getMonth(), 1), day(0)],
                last_month: [new Date(n.getFullYear(), n.getMonth() - 1, 1), new Date(n.getFullYear(), n.getMonth(), 0)],
                this_year: [new Date(n.getFullYear(), 0, 1), day(0)],
            }[p];
            return r.map(ymd);
        },
        setPreset(p) {
            [this.from, this.to] = this.range(p);
            this.fpFrom.setDate(this.from); this.fpTo.setDate(this.to);
            this.preset = p;
            this.fetchData();
        },
        async fetchData() {
            const id = ++request;
            this.loading = true;
            try {
                const r = await fetch(`${dataUrl}?from=${this.from}&to=${this.to}`, { headers: { Accept: 'application/json' } });
                if (!r.ok) throw new Error(r.status);
                const j = await r.json();
                if (id !== request) return; // jawaban lama, filter sudah diganti
                Object.assign(this, { kpi: j.kpi, payments: j.payments, daily: j.daily, topMenus: j.top_menus, byCategory: j.by_category, heatmap: j.heatmap, lowStock: j.low_stock, failed: false });
                history.replaceState(null, '', `?from=${this.from}&to=${this.to}`);
                window.countTo(this.$refs.revenue, j.kpi.revenue, true);
                window.countTo(this.$refs.orders, j.kpi.orders);
                window.countTo(this.$refs.aov, j.kpi.aov, true);
                window.countTo(this.$refs.critical, j.kpi.critical_stock);
                this.$nextTick(() => this.draw());
            } catch { this.failed = true; window.toast('Gagal memuat data. Coba lagi.', 'error'); }
            if (id === request) this.loading = false;
        },
        setChartType(t) { this.chartType = t; this.draw(); },
        draw() {
            const canvas = this.$refs.chart;
            chart?.destroy();
            const bar = this.chartType === 'bar';
            const count = this.daily.map((d) => d.count);
            chart = new Chart(canvas, {
                type: bar ? 'bar' : 'line',
                data: {
                    labels: this.daily.map((d) => d.label),
                    datasets: [{
                        data: this.daily.map((d) => d.total),
                        borderColor: css('brand'), borderWidth: bar ? 0 : 2,
                        backgroundColor: bar ? css('brand') : css('brand', 0.12),
                        fill: this.chartType === 'area',
                        borderRadius: { topLeft: 4, topRight: 4 }, maxBarThickness: 24,
                        cubicInterpolationMode: 'monotone', borderJoinStyle: 'round', borderCapStyle: 'round',
                        pointRadius: this.daily.length > 31 ? 0 : 4, pointHoverRadius: 6,
                        pointBackgroundColor: css('brand'), pointBorderColor: css('surface'), pointBorderWidth: 2, pointHoverBorderColor: css('surface'), pointHoverBorderWidth: 2,
                    }],
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 600 },
                    plugins: { tooltip: { displayColors: false, padding: 12, cornerRadius: 10, backgroundColor: css('ink'), titleColor: css('bg'), bodyColor: css('bg'), callbacks: { label: (c) => [window.rupiah(c.raw), count[c.dataIndex] + ' transaksi'] } } },
                    scales: {
                        x: { grid: { display: false }, border: { color: css('line') }, ticks: { color: css('muted'), maxRotation: 0, autoSkipPadding: 16 } },
                        y: { beginAtZero: true, border: { display: false }, grid: { color: css('line') }, ticks: { color: css('muted'), maxTicksLimit: 6, callback: short } },
                    },
                },
                plugins: [crosshair],
            });
        },
        get hours() {
            const h = this.heatmap.map((x) => x.h);
            const a = Math.min(8, ...h);
            return Array.from({ length: Math.max(22, ...h) - a + 1 }, (_, i) => i + a);
        },
        get peak() { return Math.max(0, ...this.heatmap.map((x) => x.cnt)); },
        heat(h, dow) { return this.heatmap.find((x) => x.h === h && x.dow === dow)?.cnt || 0; },
        heatLevel(c) { return c ? Math.min(4, Math.max(1, Math.ceil((c / this.peak) * 4))) : 0; },
        pct(v, list, key) { return (Number(v) / Math.max(1, ...list.map((x) => Number(x[key])))) * 100; },
        delta(v) { return v === null || v === undefined ? 'Belum ada pembanding' : `${v > 0 ? '+' : ''}${v.toLocaleString('id-ID')}% dari periode lalu`; },
        exportUrl(f) { return `${exportBase}?format=${f}&from=${this.from}&to=${this.to}`; },
    };
});
