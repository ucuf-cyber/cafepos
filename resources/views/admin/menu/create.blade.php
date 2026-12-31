@extends('layouts.app')
@section('title', isset($menu) ? 'Edit Menu' : 'Tambah Menu')
@section('header', isset($menu) ? 'Edit ' . $menu->name : 'Tambah menu')
@section('content')
@php
    $labels = (array) old('labels', $menu->labels ?? []);
    $variants = old('variants', collect($menu->variants ?? [])->map(fn ($v) => ['name' => $v['name'] ?? '', 'options' => implode(', ', (array) ($v['options'] ?? []))])->all());
    $photoCount = isset($menu) ? $menu->images->count() : 0;
@endphp
<form id="menu-form" method="POST" action="{{ isset($menu) ? route('admin.menu.update', $menu->id) : route('admin.menu.store') }}" enctype="multipart/form-data">
    @csrf @if(isset($menu)) @method('PUT') @endif
</form>
{{-- Input di bawah memakai form="menu-form". Form hapus foto harus terpisah: form bersarang membuat tombol X menghapus menunya. --}}
<div class="grid lg:grid-cols-[1fr_340px] gap-5 items-start max-w-5xl" x-data="{ variants: {{ Js::from(array_values($variants)) }}, previews: [] }">
    <div class="space-y-5">
        <section class="card p-6 space-y-4">
            <h2 class="card-title">Informasi menu</h2>
            <div class="grid md:grid-cols-2 gap-4">
                <div><label class="label" for="name">Nama menu</label><input id="name" form="menu-form" name="name" value="{{ old('name', $menu->name ?? '') }}" class="input" required maxlength="150" data-testid="menu-name"></div>
                <div><label class="label" for="category_id">Kategori</label><select id="category_id" form="menu-form" name="category_id" class="input" required>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $menu->category_id ?? null) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                <div><label class="label" for="price">Harga (Rp)</label><input id="price" form="menu-form" name="price" type="number" min="0" step="1" value="{{ old('price', isset($menu) ? (int) $menu->price : '') }}" class="input num" required></div>
                <div><label class="label" for="sort_order">Urutan tampil</label><input id="sort_order" form="menu-form" name="sort_order" type="number" value="{{ old('sort_order', $menu->sort_order ?? 0) }}" class="input num"></div>
            </div>
            <div><label class="label" for="description">Deskripsi</label><textarea id="description" form="menu-form" name="description" rows="2" maxlength="1000" class="input">{{ old('description', $menu->description ?? '') }}</textarea></div>
            <div><div class="label">Label</div><div class="flex flex-wrap gap-2">
                <input type="hidden" form="menu-form" name="labels[]" value="">
                @foreach([['baru', 'sparkles', 'Baru'], ['favorit', 'star', 'Favorit'], ['pedas', 'flame', 'Pedas']] as [$v, $icon, $l])
                <label class="chip cursor-pointer has-[:checked]:bg-brand has-[:checked]:text-brand-on has-[:checked]:border-brand has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-brand"><input type="checkbox" form="menu-form" name="labels[]" value="{{ $v }}" class="sr-only" @checked(in_array($v, $labels))><x-icon :name="$icon" />{{ $l }}</label>
                @endforeach
            </div></div>
        </section>
        <section class="card p-6">
            <div class="flex items-center justify-between gap-3"><h2 class="card-title">Varian</h2><button type="button" class="btn-secondary btn-sm" @click="variants.push({ name: '', options: '' })"><x-icon name="plus" />Tambah varian</button></div>
            <p class="hint !mt-0">Pilihan tanpa beda harga, misalnya ukuran atau suhu.</p>
            <input type="hidden" form="menu-form" name="variants_present" value="1">
            <div class="space-y-3 mt-4"><template x-for="(v, i) in variants" :key="i"><div class="flex gap-2">
                <input form="menu-form" :name="`variants[${i}][name]`" x-model="v.name" class="input !w-2/5" placeholder="Suhu" aria-label="Nama varian" maxlength="50">
                <input form="menu-form" :name="`variants[${i}][options]`" x-model="v.options" class="input" placeholder="Panas, Dingin" aria-label="Pilihan, pisahkan dengan koma" maxlength="300">
                <button type="button" class="btn-icon btn-danger" @click="variants.splice(i, 1)" aria-label="Hapus varian"><x-icon name="trash-2" /></button>
            </div></template></div>
        </section>
    </div>
    <div class="space-y-5">
        <section class="card p-6 space-y-4">
            <h2 class="card-title">Stok</h2>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label" for="stock_qty">Tersedia</label><input id="stock_qty" form="menu-form" name="stock_qty" type="number" min="0" value="{{ old('stock_qty', $menu->stock_qty ?? 0) }}" class="input num" required></div>
                <div><label class="label" for="stock_alert_min">Batas minimum</label><input id="stock_alert_min" form="menu-form" name="stock_alert_min" type="number" min="0" value="{{ old('stock_alert_min', $menu->stock_alert_min ?? 10) }}" class="input num" required></div>
            </div>
            <x-switch name="is_available" form="menu-form" :checked="old('is_available', $menu->is_available ?? true)">Tampil di menu pelanggan</x-switch>
        </section>
        <section class="card p-6">
            <h2 class="card-title">Foto <span class="text-muted text-sm font-medium num">{{ $photoCount }}/5</span></h2>
            @if($photoCount)
            <div class="grid grid-cols-3 gap-2 mt-4">
                @foreach($menu->images as $img)
                <div class="relative aspect-square"><img src="{{ asset('storage/' . $img->path) }}" alt="Foto {{ $loop->iteration }}" class="w-full h-full object-cover rounded-xl">
                    <form method="POST" action="{{ route('admin.menu.images.delete', [$menu->id, $img->id]) }}" class="absolute top-1 right-1" data-confirm="Hapus foto ini?">@csrf @method('DELETE')<button class="grid place-items-center w-9 h-9 rounded-lg bg-surface text-bad shadow" aria-label="Hapus foto {{ $loop->iteration }}"><x-icon name="trash-2" /></button></form></div>
                @endforeach
            </div>
            @endif
            @if($photoCount < 5)
            <label class="mt-4 flex flex-col items-center gap-2 p-6 rounded-xl border-2 border-dashed border-line text-center cursor-pointer hover:border-brand hover:bg-sunken/50 transition-colors has-[:focus-visible]:border-brand">
                <x-icon name="upload" class="!w-7 !h-7 text-brand" /><span class="font-semibold">Pilih foto</span><span class="text-sm text-muted">JPG, PNG, atau WebP, maks. 4 MB per foto</span>
                <input type="file" form="menu-form" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" @change="previews = [...$event.target.files].map(f => URL.createObjectURL(f))">
            </label>
            <div class="grid grid-cols-3 gap-2 mt-2" x-show="previews.length"><template x-for="p in previews" :key="p"><img :src="p" alt="Foto baru" class="pop aspect-square w-full object-cover rounded-xl"></template></div>
            @endif
        </section>
        <div class="flex gap-2"><button form="menu-form" class="btn-primary flex-1" data-testid="save-menu"><x-icon name="save" />Simpan</button><a href="{{ route('admin.menu.index') }}" class="btn-secondary">Batal</a></div>
    </div>
</div>
@endsection
