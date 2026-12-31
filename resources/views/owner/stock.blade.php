@extends('layouts.app')
@section('title', 'Stok · CaféPos')
@section('header', 'Stok')
@section('subheader', 'Hanya lihat. Perubahan stok dilakukan admin.')
@section('content')
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="table">
    <thead><tr><th>Menu</th><th>Kategori</th><th class="!text-right">Stok</th><th class="min-w-[180px]">Terhadap batas minimum</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($menus as $m)
    <tr><td class="font-semibold">{{ $m->name }}</td><td class="whitespace-nowrap"><span class="inline-flex items-center gap-2"><x-cat-icon :icon="$m->category->icon ?? null" class="text-muted" />{{ $m->category->name ?? '-' }}</span></td><td class="num text-right font-bold">{{ $m->stock_qty }}</td><td><x-stock-meter :menu="$m" /><div class="text-xs text-muted num mt-1.5">Minimum {{ $m->stock_alert_min }}</div></td><td><x-stock-badge :menu="$m" /></td></tr>
    @empty <tr><td colspan="5"><x-empty icon="package">Belum ada menu.</x-empty></td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection
