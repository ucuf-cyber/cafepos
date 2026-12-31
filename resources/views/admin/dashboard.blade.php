@extends('layouts.app')
@section('title', 'Ringkasan · CaféPos')
@section('header', 'Ringkasan')
@section('subheader', now()->translatedFormat('l, j F Y'))
@section('content')
<div class="grid grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr] sm:grid-cols-3 gap-3 sm:gap-4 rise">
    <div class="tegel text-white rounded-2xl p-5 col-span-2 sm:col-span-3 lg:col-span-1">
        <div class="flex items-center gap-2 text-white/80 font-medium"><x-icon name="wallet" />Omzet hari ini</div>
        <div class="text-4xl font-bold mt-3" data-count="{{ $stats['revenue_today'] }}" data-rupiah>Rp {{ number_format($stats['revenue_today'], 0, ',', '.') }}</div>
        <div class="text-white/70 text-sm mt-1">Dari pembayaran yang sudah dikonfirmasi</div>
    </div>
    @foreach([
        ['kasir.dashboard', 'receipt-text', 'Pesanan hari ini', $stats['orders_today'], false],
        ['admin.menu.index', 'utensils', 'Menu aktif', $stats['menu_active'], false],
        ['admin.stock.index', 'package-x', 'Stok kritis', $stats['critical_stock'], $stats['critical_stock'] > 0],
    ] as $i => [$route, $icon, $label, $value, $alert])
    <a href="{{ route($route) }}" class="card p-4 sm:p-5 last:col-span-2 sm:last:col-span-1 hover:border-brand transition-colors" style="--i: {{ $i + 1 }}">
        <div class="flex items-center gap-2 text-muted font-medium"><x-icon :name="$icon" class="{{ $alert ? 'text-bad' : 'text-brand' }}" />{{ $label }}</div>
        <div class="text-4xl font-bold mt-3 {{ $alert ? 'text-bad' : '' }}" data-count="{{ $value }}">{{ $value }}</div>
    </a>
    @endforeach
</div>

<div class="grid lg:grid-cols-[1.5fr_1fr] gap-5 mt-6 items-start">
    <section class="card overflow-hidden">
        <h2 class="card-title px-5 pt-5 pb-2"><x-icon name="history" class="text-brand" />Pesanan terbaru</h2>
        @forelse($recent as $o)
        <a href="{{ route('kasir.orders.show', $o->id) }}" class="flex items-center gap-3 px-5 py-3 border-t border-line first-of-type:border-0 hover:bg-sunken/60 transition-colors">
            <span class="flex-1 min-w-0"><span class="font-semibold">Meja {{ $o->table->table_number }}</span> <span class="text-muted num">{{ $o->order_number }}</span><span class="block text-sm text-muted">{{ $o->created_at->diffForHumans() }}</span></span>
            <span class="num text-sm font-semibold whitespace-nowrap hidden sm:block">Rp {{ number_format((float) $o->total_amount, 0, ',', '.') }}</span>
            <x-status-badge :status="$o->status" />
        </a>
        @empty <x-empty icon="receipt-text">Belum ada pesanan. Pesanan pelanggan akan muncul di sini.</x-empty>
        @endforelse
    </section>
    <section class="card p-5">
        <div class="flex items-center justify-between"><h2 class="card-title"><x-icon name="triangle-alert" class="text-warn" />Perlu restock</h2><a href="{{ route('admin.stock.index') }}" class="btn-ghost btn-sm">Kelola<x-icon name="chevron-right" /></a></div>
        <div class="mt-3 space-y-4">
        @forelse($lowStock as $m)
        <div>
            <div class="flex justify-between gap-3 mb-1.5"><span class="font-medium">{{ $m->name }}</span><span class="text-sm text-muted num"><b class="text-ink">{{ $m->stock_qty }}</b> / min {{ $m->stock_alert_min }}</span></div>
            <x-stock-meter :menu="$m" />
        </div>
        @empty <x-empty icon="circle-check" class="!py-8">Semua stok di atas batas minimum.</x-empty>
        @endforelse
        </div>
    </section>
</div>
@endsection
