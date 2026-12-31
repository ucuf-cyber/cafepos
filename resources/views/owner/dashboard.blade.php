@extends('layouts.app')
@section('title', 'Keuangan · CaféPos')
@section('header', 'Keuangan')
@section('subheader', 'Dihitung dari pembayaran yang sudah dikonfirmasi')
@push('modules', 'resources/js/pages/owner.js')
@section('content')
<div x-data="ownerDash({{ Js::from(['dataUrl' => route('owner.dashboard.data'), 'exportBase' => route('owner.reports.export'), 'from' => $from, 'to' => $to]) }})" class="space-y-5">
    <div class="flex flex-wrap items-end gap-3">
        <div class="flex gap-2 overflow-x-auto no-scrollbar max-w-full" role="group" aria-label="Periode">
            <template x-for="[key, label] in presets" :key="key"><button type="button" class="chip" :aria-pressed="preset === key" @click="setPreset(key)" x-text="label" :data-testid="'preset-' + key"></button></template>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="w-36"><input type="text" x-ref="from" aria-label="Dari tanggal" data-testid="from-date"></div><span class="text-muted">sampai</span>
            <div class="w-36"><input type="text" x-ref="to" aria-label="Sampai tanggal" data-testid="to-date"></div>
            <button type="button" @click="fetchData()" class="btn-primary" :disabled="loading" data-testid="apply-filter"><span x-show="loading"><x-icon name="loader-circle" /></span><span x-show="!loading"><x-icon name="calendar" /></span>Terapkan</button>
        </div>
        <div class="flex gap-2 2xl:ml-auto">
            <a :href="exportUrl('pdf')" class="btn-secondary" data-testid="export-pdf"><x-icon name="file-text" />PDF</a>
            <a :href="exportUrl('excel')" class="btn-secondary"><x-icon name="file-spreadsheet" />Excel</a>
            <a :href="exportUrl('csv')" class="btn-secondary"><x-icon name="table-2" />CSV</a>
        </div>
    </div>

    <div class="space-y-5 transition-opacity duration-200" :class="loading && 'opacity-50'" :aria-busy="loading">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-[1.5fr_1fr_1fr_1fr] gap-3 sm:gap-4 rise" data-testid="kpi-cards">
            <div class="tegel text-white rounded-2xl p-5 col-span-2 sm:col-span-3 lg:col-span-1">
                <div class="flex items-center gap-2 text-white/80 font-medium"><x-icon name="wallet" />Omzet</div>
                <div class="text-4xl font-bold mt-3" x-ref="revenue" data-testid="kpi-revenue">Rp 0</div>
                <div class="text-sm text-white/80 mt-1.5 flex items-center gap-1.5"><span x-show="kpi.delta_revenue > 0"><x-icon name="trending-up" /></span><span x-show="kpi.delta_revenue < 0"><x-icon name="trending-down" /></span><span x-text="delta(kpi.delta_revenue)"></span></div>
            </div>
            @foreach([['receipt-text', 'Transaksi', 'orders', 'delta_orders'], ['calculator', 'Rata-rata', 'aov', 'delta_aov']] as $i => [$icon, $label, $ref, $d])
            <div class="card p-4 sm:p-5" style="--i: {{ $i + 1 }}">
                <div class="flex items-center gap-2 text-muted font-medium"><x-icon :name="$icon" class="text-brand" />{{ $label }}</div>
                <div class="text-2xl sm:text-3xl font-bold mt-3" x-ref="{{ $ref }}">0</div>
                <div class="text-sm mt-1.5 flex items-center gap-1.5" :class="kpi.{{ $d }} > 0 ? 'text-good' : kpi.{{ $d }} < 0 ? 'text-bad' : 'text-muted'"><span x-show="kpi.{{ $d }} > 0"><x-icon name="trending-up" /></span><span x-show="kpi.{{ $d }} < 0"><x-icon name="trending-down" /></span><span x-text="delta(kpi.{{ $d }})"></span></div>
            </div>
            @endforeach
            <a href="{{ route('owner.stock') }}" class="card p-5 col-span-2 sm:col-span-1 hover:border-brand transition-colors" style="--i: 3">
                <div class="flex items-center gap-2 text-muted font-medium"><x-icon name="package-x" class="text-brand" />Stok kritis</div>
                <div class="text-3xl font-bold mt-3" :class="kpi.critical_stock > 0 && 'text-bad'" x-ref="critical">0</div><div class="text-sm text-muted mt-1.5">Menu di bawah batas minimum</div>
            </a>
        </div>

        <section class="card p-5">
            <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
                <h2 class="card-title">Omzet harian</h2>
                <div class="flex flex-wrap gap-2">
                    <div class="seg" role="group" aria-label="Jenis grafik" x-show="!showTable">
                        <button type="button" @click="setChartType('area')" :aria-pressed="chartType === 'area'"><x-icon name="chart-area" />Area</button><button type="button" @click="setChartType('line')" :aria-pressed="chartType === 'line'"><x-icon name="chart-line" />Garis</button><button type="button" @click="setChartType('bar')" :aria-pressed="chartType === 'bar'"><x-icon name="chart-column" />Batang</button>
                    </div>
                    <button type="button" class="btn-secondary" @click="showTable = !showTable" :aria-pressed="showTable"><x-icon name="table-2" /><span x-text="showTable ? 'Grafik' : 'Tabel'"></span></button>
                </div>
            </div>
            <div class="h-72" x-show="!showTable"><canvas x-ref="chart" id="chart-revenue" role="img" aria-label="Grafik omzet harian. Pakai tombol Tabel untuk melihat angkanya."></canvas></div>
            <div class="max-h-72 overflow-y-auto" x-show="showTable" x-cloak><table class="table"><thead><tr><th>Tanggal</th><th class="!text-right">Transaksi</th><th class="!text-right">Omzet</th></tr></thead><tbody><template x-for="d in daily" :key="d.date"><tr><td x-text="d.label"></td><td class="num text-right" x-text="d.count"></td><td class="num text-right font-semibold" x-text="rupiah(d.total)"></td></tr></template></tbody></table></div>
        </section>

        <div class="grid lg:grid-cols-2 gap-5 items-start">
            <section class="card p-5">
                <h2 class="card-title mb-4">Menu terlaris</h2>
                <ol class="space-y-3"><template x-for="(m, i) in topMenus" :key="m.menu_name"><li :title="rupiah(m.rev)">
                    <div class="flex justify-between gap-3 text-sm mb-1"><span class="font-medium" x-text="m.menu_name"></span><span class="num font-semibold" x-text="Number(m.qty).toLocaleString('id-ID') + ' terjual'"></span></div>
                    <div class="h-2.5"><div class="h-full rounded-r bg-brand grow-x" :style="`width:${pct(m.qty, topMenus, 'qty')}%; animation-delay:${i * 40}ms`"></div></div></li></template></ol>
                <div x-show="!topMenus.length"><x-empty icon="utensils" class="!py-8">Belum ada penjualan di periode ini.</x-empty></div>
            </section>
            <div class="space-y-5">
                <section class="card p-5">
                    <h2 class="card-title mb-4">Omzet per kategori</h2>
                    <div class="space-y-3"><template x-for="c in byCategory" :key="c.name"><div><div class="flex justify-between gap-3 text-sm mb-1"><span class="font-medium" x-text="c.name"></span><span class="num font-semibold" x-text="rupiah(c.total)"></span></div><div class="h-2.5"><div class="h-full rounded-r bg-brand grow-x" :style="`width:${pct(c.total, byCategory, 'total')}%`"></div></div></div></template></div>
                    <div x-show="!byCategory.length"><x-empty icon="tags" class="!py-6">Belum ada data.</x-empty></div>
                </section>
                <section class="card p-5">
                    <h2 class="card-title mb-2">Metode pembayaran</h2>
                    <div class="divide-y divide-line">
                        <template hidden x-for="p in payments" :key="p.method"><div class="flex items-center gap-3 py-2.5">
                            <span class="grid place-items-center w-10 h-10 rounded-xl bg-brand-soft text-brand"><span x-show="p.method === 'cash'"><x-icon name="banknote" /></span><span x-show="p.method === 'transfer'"><x-icon name="landmark" /></span><span x-show="p.method === 'qris'"><x-icon name="qr-code" /></span></span>
                            <span class="flex-1 font-medium" x-text="{ cash: 'Cash', transfer: 'Transfer', qris: 'QRIS' }[p.method]"></span><span class="num font-semibold" x-text="rupiah(p.total)"></span><span class="num text-muted w-14 text-right" x-text="p.percent.toLocaleString('id-ID') + '%'"></span>
                        </div></template>
                    </div>
                </section>
            </div>
        </div>

        <section class="card p-5">
            <h2 class="card-title">Jam ramai</h2><p class="text-sm text-muted mb-4">Jumlah transaksi per jam. Makin pekat, makin ramai.</p>
            <div class="overflow-x-auto"><table class="w-full min-w-[720px] table-fixed border-separate" style="border-spacing:3px">
                <thead><tr><th class="w-10"></th><template x-for="h in hours" :key="h"><th class="text-xs font-medium text-muted num pb-1" scope="col" x-text="String(h).padStart(2, '0')"></th></template></tr></thead>
                <tbody><template x-for="d in days" :key="d.dow"><tr><th class="text-sm font-medium text-muted text-left" scope="row" x-text="d.label"></th><template x-for="h in hours" :key="h"><td><div class="heat" :class="`heat-${heatLevel(heat(h, d.dow))}`" :title="`${d.label} ${h}.00: ${heat(h, d.dow)} transaksi`" x-text="heat(h, d.dow) || ''"></div></td></template></tr></template></tbody>
            </table></div>
        </section>
    </div>
</div>
@endsection
