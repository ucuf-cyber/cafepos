@extends('layouts.app')
@section('title', isset($table) ? 'Edit Meja' : 'Tambah Meja')
@section('header', isset($table) ? 'Edit meja ' . $table->table_number : 'Tambah meja')
@section('content')
<form method="POST" action="{{ isset($table) ? route('admin.tables.update', $table->id) : route('admin.tables.store') }}" class="card p-6 flex flex-col gap-5 max-w-xl">
    @csrf @if(isset($table)) @method('PUT') @endif
    <div class="grid grid-cols-2 gap-4">
        <div><label class="label" for="table_number">Nomor meja</label><input id="table_number" name="table_number" value="{{ old('table_number', $table->table_number ?? '') }}" class="input" required maxlength="20"></div>
        <div><label class="label" for="capacity">Kapasitas (orang)</label><input id="capacity" type="number" name="capacity" value="{{ old('capacity', $table->capacity ?? 2) }}" class="input num" min="1" max="50" required></div>
    </div>
    <x-switch name="is_active" :checked="old('is_active', $table->is_active ?? true)">QR bisa dipakai memesan</x-switch>
    <div class="flex gap-2"><button class="btn-primary"><x-icon name="save" />Simpan</button><a href="{{ route('admin.tables.index') }}" class="btn-secondary">Batal</a></div>
</form>
@endsection
