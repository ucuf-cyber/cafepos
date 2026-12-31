<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>Laporan CaféPos</title>
<style>
@page { margin: 32px 36px; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #12231d; }
h1 { font-size: 18pt; margin: 0; color: #0e5c46; } h3 { font-size: 11pt; margin: 18pt 0 6pt; }
table { width: 100%; border-collapse: collapse; } th, td { padding: 5pt 6pt; text-align: left; border-bottom: 1px solid #d4dfd9; }
th { background: #e7eeea; } thead { display: table-header-group; } .r { text-align: right; } .muted { color: #50645b; }
.kpi { margin-top: 12pt; } .kpi td { width: 33%; border: 0; background: #0b382c; color: #fff; padding: 10pt; border-right: 6pt solid #fff; } .kpi b { font-size: 13pt; }
</style></head><body>
@php $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.'); @endphp
<h1>CaféPos</h1>
<div class="muted">Laporan keuangan {{ $from->format('d/m/Y') }} sampai {{ $to->format('d/m/Y') }}</div>
<table class="kpi"><tr><td>Omzet<br><b>{{ $rp($totalRevenue) }}</b></td><td>Transaksi<br><b>{{ $totalOrders }}</b></td><td>Rata-rata per transaksi<br><b>{{ $rp($aov) }}</b></td></tr></table>
<h3>Metode pembayaran</h3>
<table><tr><th>Metode</th><th class="r">Transaksi</th><th class="r">Total</th></tr>
@foreach(['cash', 'transfer', 'qris'] as $m) @php $row = $methods->get($m); @endphp
<tr><td>{{ strtoupper($m) }}</td><td class="r">{{ $row['count'] ?? 0 }}</td><td class="r">{{ $rp($row['total'] ?? 0) }}</td></tr>
@endforeach</table>
<h3>Menu terlaris</h3>
<table><tr><th>Menu</th><th class="r">Terjual</th><th class="r">Omzet</th></tr>
@foreach($topMenus as $tm)<tr><td>{{ $tm->menu_name }}</td><td class="r">{{ $tm->qty }}</td><td class="r">{{ $rp($tm->rev) }}</td></tr>@endforeach</table>
<h3>Detail transaksi</h3>
<table><thead><tr><th>Pesanan</th><th>Waktu</th><th>Meja</th><th>Metode</th><th class="r">Total</th></tr></thead><tbody>
@foreach($orders as $o)<tr><td>{{ $o->order_number }}</td><td>{{ $o->created_at->format('d/m/Y H:i') }}</td><td>{{ $o->table->table_number ?? '-' }}</td><td>{{ strtoupper($o->payment_method) }}</td><td class="r">{{ $rp($o->total_amount) }}</td></tr>@endforeach
</tbody></table>
</body></html>
