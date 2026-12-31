@extends('layouts.app')
@section('title', 'Stok · CaféPos')
@section('header', 'Stok')
@section('subheader', 'Garis tegak pada bar adalah batas minimum')
@section('content')
@php $counts = ['semua' => $menus->count(), 'kritis' => $menus->where('stock_status', 'kritis')->count(), 'habis' => $menus->where('stock_status', 'habis')->count()]; @endphp
<div class="grid xl:grid-cols-[1fr_340px] gap-5 items-start">
<section x-data="{ q: '', f: 'semua' }">
    <div class="flex flex-wrap gap-2 mb-4">
        <div class="relative flex-1 min-w-[200px]"><x-icon name="search" class="absolute left-3.5 top-3 text-muted pointer-events-none" /><input type="search" x-model="q" class="input !pl-11" placeholder="Cari menu" aria-label="Cari menu"></div>
        @foreach($counts as $key => $n)<button type="button" class="chip" @click="f = '{{ $key }}'" :aria-pressed="f === '{{ $key }}'">{{ ucfirst($key) }} <span class="num opacity-75">{{ $n }}</span></button>@endforeach
    </div>
    <div class="card divide-y divide-line">
        @foreach($menus as $m)
        <div class="flex flex-wrap items-center gap-x-5 gap-y-3 px-4 py-3.5" x-show="(f === 'semua' || f === '{{ $m->stock_status }}') && {{ Js::from(mb_strtolower($m->name)) }}.includes(q.trim().toLowerCase())" x-data="{ qty: '' }">
            <div class="flex-1 min-w-[200px]">
                <div class="flex items-center justify-between gap-3 mb-2"><span class="font-semibold">{{ $m->name }}</span><span class="flex items-center gap-2.5"><span class="num text-sm text-muted"><b class="text-ink text-base">{{ $m->stock_qty }}</b> / min {{ $m->stock_alert_min }}</span><x-stock-badge :menu="$m" /></span></div>
                <x-stock-meter :menu="$m" />
            </div>
            <form method="POST" action="{{ route('admin.stock.update', $m->id) }}" class="flex items-center gap-2">
                @csrf @method('PATCH')
                <button type="button" class="btn-secondary btn-sm num" @click="qty = (Number(qty) || 0) + 10">+10</button>
                <input type="number" name="qty_change" x-model="qty" class="input !min-h-[38px] !w-20 num" placeholder="±" required aria-label="Perubahan stok {{ $m->name }}, minus untuk mengurangi">
                <select name="reason" class="input !min-h-[38px] !py-0 !w-auto text-sm" aria-label="Alasan"><option value="restock">Restock</option><option value="koreksi">Koreksi</option></select>
                <button class="btn-primary btn-sm btn-icon" :disabled="!Number(qty)" aria-label="Simpan stok {{ $m->name }}" title="Simpan"><x-icon name="check" /></button>
            </form>
        </div>
        @endforeach
        @if($menus->isEmpty())<x-empty icon="package">Belum ada menu.</x-empty>@endif
    </div>
</section>
<section class="card p-5 xl:sticky xl:top-24">
    <h2 class="card-title mb-2"><x-icon name="history" class="text-brand" />Riwayat</h2>
    <div class="max-h-[60vh] overflow-y-auto divide-y divide-line -mr-2 pr-2">
        @forelse($history as $h)
        <div class="flex gap-3 py-2.5 text-sm">
            <span class="grid place-items-center w-9 h-9 rounded-lg shrink-0 {{ $h->qty_change > 0 ? 'bg-good-soft text-good' : 'bg-sunken text-muted' }}"><x-icon :name="['pesanan' => 'receipt-text', 'restock' => 'package', 'koreksi' => 'pencil'][$h->reason] ?? 'package'" /></span>
            <div class="flex-1 min-w-0"><div class="font-semibold">{{ $h->menu_name }}</div><div class="text-muted">{{ ucfirst($h->reason) }}@if($h->user) oleh {{ $h->user->name }}@endif, {{ $h->created_at?->diffForHumans() }}</div></div>
            <div class="text-right num"><div class="font-bold {{ $h->qty_change > 0 ? 'text-good' : '' }}">{{ $h->qty_change > 0 ? '+' : '' }}{{ $h->qty_change }}</div><div class="text-muted">jadi {{ $h->qty_after }}</div></div>
        </div>
        @empty <x-empty icon="history" class="!py-8">Belum ada perubahan stok.</x-empty>
        @endforelse
    </div>
</section>
</div>
@endsection
