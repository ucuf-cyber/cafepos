@extends('layouts.app')
@section('title', 'Struk ' . $order->order_number)
@section('header', 'Pesanan ' . $order->order_number)
@section('subheader', 'Meja ' . $order->table->table_number . ', ' . $order->created_at->translatedFormat('j F Y H:i'))
@push('head')
<style>
    @media print { @page { size: 80mm auto; margin: 4mm; } html, body { background: #fff !important; color: #000 !important; } .receipt { border: 0 !important; padding: 0 !important; max-width: none !important; background: #fff !important; } .receipt * { color: #000 !important; } }
</style>
@endpush
@section('content')
@php $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.'); @endphp
<div class="no-print flex flex-wrap items-center gap-2 mb-5">
    <a href="{{ route('kasir.dashboard') }}" class="btn-ghost"><x-icon name="arrow-left" />Kembali</a>
    <button type="button" onclick="print()" class="btn-primary" data-testid="print-receipt"><x-icon name="printer" />Cetak struk</button>
    <span class="ml-auto"><x-status-badge :status="$order->status" /></span>
</div>
<div class="receipt card max-w-sm p-6 text-sm">
    <div class="text-center pb-4 border-b border-dashed border-line"><div class="font-display text-2xl font-bold">CaféPos</div><div class="text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</div></div>
    <dl class="grid grid-cols-2 gap-y-1 py-4 border-b border-dashed border-line">
        <dt class="text-muted">Pesanan</dt><dd class="text-right font-semibold num">{{ $order->order_number }}</dd>
        <dt class="text-muted">Meja</dt><dd class="text-right font-semibold">{{ $order->table->table_number }}</dd>
        <dt class="text-muted">Bayar</dt><dd class="text-right font-semibold">{{ strtoupper($order->payment_method) }}</dd>
        @if($order->confirmedBy)<dt class="text-muted">Kasir</dt><dd class="text-right font-semibold">{{ $order->confirmedBy->name }}</dd>@endif
    </dl>
    <div class="py-4 space-y-2.5 border-b border-dashed border-line">
        @foreach($order->items as $it)
        <div class="flex justify-between gap-3"><div><div class="font-semibold">{{ $it->menu_name }}</div><div class="text-muted num">{{ $it->quantity }} × {{ number_format((float) $it->unit_price, 0, ',', '.') }}</div>@if($it->detail_text)<div class="text-muted">{{ $it->detail_text }}</div>@endif</div><div class="num whitespace-nowrap">{{ number_format((float) $it->subtotal, 0, ',', '.') }}</div></div>
        @endforeach
    </div>
    <div class="flex justify-between pt-4 text-lg font-bold"><span>Total</span><span>{{ $rp($order->total_amount) }}</span></div>
    @if($order->notes)<p class="mt-3 text-muted">Catatan: {{ $order->notes }}</p>@endif
    @if($order->status === 'dibatalkan')<p class="mt-3 font-semibold text-bad">DIBATALKAN: {{ $order->cancellation_reason }}</p>
    @elseif($order->payment_status === 'menunggu')<p class="mt-3 font-semibold text-warn">BELUM DIBAYAR</p>@endif
    <p class="text-center text-muted mt-5">Terima kasih, sampai jumpa lagi.</p>
</div>
@endsection
