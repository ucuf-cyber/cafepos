@extends('layouts.app')
@section('title', isset($category) ? 'Edit Kategori' : 'Tambah Kategori')
@section('header', isset($category) ? 'Edit kategori' : 'Tambah kategori')
@section('content')
@php $current = \App\Support\Icon::forCategory(old('icon', $category->icon ?? 'coffee')); @endphp
<form method="POST" action="{{ isset($category) ? route('admin.categories.update', $category->id) : route('admin.categories.store') }}" class="card p-6 flex flex-col gap-5 max-w-xl">
    @csrf @if(isset($category)) @method('PUT') @endif
    <div><label class="label" for="name">Nama</label><input id="name" name="name" value="{{ old('name', $category->name ?? '') }}" class="input" required maxlength="100"></div>
    <fieldset><legend class="label">Ikon</legend>
        <div class="grid grid-cols-6 sm:grid-cols-9 gap-2">
            @foreach(\App\Support\Icon::CATEGORY as $icon)
            <label class="hover-icon grid place-items-center aspect-square rounded-xl border-2 border-line cursor-pointer hover:bg-sunken has-[:checked]:border-brand has-[:checked]:bg-brand-soft has-[:checked]:text-brand has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-brand" title="{{ $icon }}"><input type="radio" name="icon" value="{{ $icon }}" class="sr-only" aria-label="{{ $icon }}" @checked($current === $icon)><x-icon :name="$icon" class="!w-6 !h-6" /></label>
            @endforeach
        </div>
    </fieldset>
    <div><label class="label" for="sort_order">Urutan</label><input id="sort_order" type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="input num !w-32"></div>
    <x-switch name="is_active" :checked="old('is_active', $category->is_active ?? true)">Tampil di menu pelanggan</x-switch>
    <div class="flex gap-2"><button class="btn-primary"><x-icon name="save" />Simpan</button><a href="{{ route('admin.categories.index') }}" class="btn-secondary">Batal</a></div>
</form>
@endsection
