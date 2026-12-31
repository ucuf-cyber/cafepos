@extends('layouts.app')
@section('title', 'Kategori · CaféPos')
@section('header', 'Kategori')
@section('subheader', 'Urutan di sini sama dengan urutan di menu pelanggan')
@section('content')
<div class="flex justify-end mb-5"><a href="{{ route('admin.categories.create') }}" class="btn-primary" data-testid="add-cat"><x-icon name="plus" />Tambah kategori</a></div>
<div class="card divide-y divide-line overflow-hidden max-w-3xl">
    @forelse($categories as $c)
    <div class="flex items-center gap-4 px-4 py-3">
        <span class="grid place-items-center w-12 h-12 rounded-xl bg-brand-soft text-brand shrink-0"><x-cat-icon :icon="$c->icon" class="!w-6 !h-6" /></span>
        <div class="flex-1 min-w-0"><div class="font-semibold">{{ $c->name }}</div><div class="text-sm text-muted">{{ $c->menu_items_count }} menu, urutan {{ $c->sort_order }}</div></div>
        <span class="{{ $c->is_active ? 'badge-green' : 'badge-gray' }}">{{ $c->is_active ? 'Aktif' : 'Nonaktif' }}</span>
        <a href="{{ route('admin.categories.edit', $c->id) }}" class="btn-icon btn-ghost btn-sm" aria-label="Edit {{ $c->name }}" title="Edit"><x-icon name="pencil" /></a>
        <form method="POST" action="{{ route('admin.categories.destroy', $c->id) }}" data-confirm="Hapus kategori {{ $c->name }}?">@csrf @method('DELETE')<button class="btn-icon btn-danger btn-sm" aria-label="Hapus {{ $c->name }}" title="Hapus"><x-icon name="trash-2" /></button></form>
    </div>
    @empty <x-empty icon="tags">Belum ada kategori. Buat satu sebelum menambah menu.</x-empty>
    @endforelse
</div>
@endsection
