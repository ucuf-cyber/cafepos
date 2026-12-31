@extends('layouts.app')
@section('title', isset($bank) ? 'Edit Rekening' : 'Tambah Rekening')
@section('header', isset($bank) ? 'Edit rekening' : 'Tambah rekening')
@section('content')
<form method="POST" action="{{ isset($bank) ? route('admin.settings.bank-accounts.update', $bank->id) : route('admin.settings.bank-accounts.store') }}" class="card p-6 flex flex-col gap-5 max-w-xl">
    @csrf @if(isset($bank)) @method('PUT') @endif
    <div><label class="label" for="bank_name">Bank</label><input id="bank_name" name="bank_name" value="{{ old('bank_name', $bank->bank_name ?? '') }}" class="input" required maxlength="50" placeholder="BCA"></div>
    <div><label class="label" for="account_number">Nomor rekening</label><input id="account_number" name="account_number" inputmode="numeric" value="{{ old('account_number', $bank->account_number ?? '') }}" class="input num" required maxlength="50"></div>
    <div><label class="label" for="account_name">Atas nama</label><input id="account_name" name="account_name" value="{{ old('account_name', $bank->account_name ?? '') }}" class="input" required maxlength="100"></div>
    <div><label class="label" for="sort_order">Urutan</label><input id="sort_order" type="number" name="sort_order" value="{{ old('sort_order', $bank->sort_order ?? 0) }}" class="input num !w-32"></div>
    <x-switch name="is_active" :checked="old('is_active', $bank->is_active ?? true)">Tampilkan ke pelanggan</x-switch>
    <div class="flex gap-2"><button class="btn-primary"><x-icon name="save" />Simpan</button><a href="{{ route('admin.settings.payment') }}" class="btn-secondary">Batal</a></div>
</form>
@endsection
