@extends('layouts.app')
@section('title', 'Menu · CaféPos')
@section('header', 'Menu')
@section('subheader', $menus->total() . ' menu')
@section('content')
<div class="flex flex-wrap gap-2 mb-5">
    <form class="flex flex-wrap gap-2 flex-1 min-w-[240px]">
        <div class="relative flex-1 min-w-[180px] max-w-sm"><x-icon name="search" class="absolute left-3.5 top-3 text-muted pointer-events-none" /><input type="search" name="search" value="{{ request('search') }}" placeholder="Cari menu" aria-label="Cari menu" class="input !pl-11"></div>
        <select name="category_id" class="input !w-auto" aria-label="Kategori" onchange="this.form.requestSubmit()">
            <option value="">Semua kategori</option>
            @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
    </form>
    <a href="{{ route('admin.menu.create') }}" class="btn-primary" data-testid="add-menu-btn"><x-icon name="plus" />Tambah menu</a>
</div>
<div class="card overflow-hidden">
    @if($menus->isEmpty())
        <x-empty icon="utensils">@if(request()->hasAny(['search', 'category_id'])) Tidak ada menu yang cocok. <a href="{{ route('admin.menu.index') }}" class="font-semibold text-brand underline underline-offset-4">Tampilkan semua</a> @else Belum ada menu. <a href="{{ route('admin.menu.create') }}" class="font-semibold text-brand underline underline-offset-4">Tambah menu pertama</a> @endif</x-empty>
    @else
    <div class="overflow-x-auto"><table class="table">
        <thead><tr><th>Menu</th><th class="hidden md:table-cell">Kategori</th><th class="!text-right hidden md:table-cell">Harga</th><th class="min-w-[150px] hidden md:table-cell">Stok</th><th class="hidden md:table-cell">Status</th><th class="!text-right">Aksi</th></tr></thead>
        <tbody>
        @foreach($menus as $m)
        <tr>
            <td><div class="flex items-center gap-3 md:min-w-[200px]">
                <div class="w-14 h-14 rounded-xl overflow-hidden grid place-items-center shrink-0 {{ \App\Support\MenuArt::tint($m->name, $m->category->icon ?? null) }}">
                    @if($m->primaryImage)<img src="{{ asset('storage/' . $m->primaryImage->path) }}" alt="" class="w-full h-full object-cover">@else<x-menu-art :name="$m->name" :icon="$m->category->icon ?? null" class="w-12 h-12" />@endif
                </div>
                <div><div class="font-semibold text-[15px]">{{ $m->name }}</div>@if($m->labels)<div class="text-muted">{{ collect($m->labels)->map(fn ($l) => ucfirst($l))->join(', ') }}</div>@endif<div class="md:hidden text-muted num">Rp {{ number_format((float) $m->price, 0, ',', '.') }}, stok <b class="{{ $m->stock_qty <= $m->stock_alert_min ? 'text-bad' : 'text-ink' }}">{{ $m->stock_qty }}</b>@if(!$m->is_available && $m->stock_qty > 0)<span>, disembunyikan</span>@endif</div></div>
            </div></td>
            <td class="whitespace-nowrap hidden md:table-cell"><span class="inline-flex items-center gap-2"><x-cat-icon :icon="$m->category->icon ?? null" class="text-muted" />{{ $m->category->name ?? '-' }}</span></td>
            <td class="num text-right whitespace-nowrap font-semibold hidden md:table-cell">Rp {{ number_format((float) $m->price, 0, ',', '.') }}</td>
            <td class="hidden md:table-cell"><div class="num mb-1.5"><b>{{ $m->stock_qty }}</b> <span class="text-muted">/ min {{ $m->stock_alert_min }}</span></div><x-stock-meter :menu="$m" /></td>
            <td class="hidden md:table-cell">@if(!$m->is_available && $m->stock_qty > 0)<span class="badge-gray"><x-icon name="eye-off" />Disembunyikan</span>@else<x-stock-badge :menu="$m" />@endif</td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.menu.edit', $m->id) }}" class="btn-ghost btn-sm"><x-icon name="pencil" /><span class="sr-only sm:not-sr-only">Edit</span></a>
                <form method="POST" action="{{ route('admin.menu.destroy', $m->id) }}" data-confirm="Hapus {{ $m->name }}? Foto menu ikut terhapus.">@csrf @method('DELETE')<button class="btn-icon btn-danger btn-sm" aria-label="Hapus {{ $m->name }}" title="Hapus"><x-icon name="trash-2" /></button></form>
            </div></td>
        </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
</div>
<div class="mt-4">{{ $menus->links() }}</div>
@endsection
