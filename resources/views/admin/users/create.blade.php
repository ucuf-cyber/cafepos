@extends('layouts.app')
@section('title', isset($user) ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('header', isset($user) ? 'Edit pengguna' : 'Tambah pengguna')
@section('content')
@php $self = isset($user) && $user->id === auth()->id(); $role = old('role', $user->role ?? 'kasir'); @endphp
<form method="POST" action="{{ isset($user) ? route('admin.users.update', $user->id) : route('admin.users.store') }}" class="card p-6 flex flex-col gap-5 max-w-xl">
    @csrf @if(isset($user)) @method('PUT') @endif
    <div><label class="label" for="name">Nama</label><input id="name" name="name" value="{{ old('name', $user->name ?? '') }}" class="input" required maxlength="100"></div>
    <div><label class="label" for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" class="input" required maxlength="150"></div>
    <div><label class="label" for="password">Password</label><input id="password" name="password" type="password" class="input" @required(!isset($user)) minlength="6" autocomplete="new-password"><p class="hint">{{ isset($user) ? 'Kosongkan kalau tidak diganti.' : 'Minimal 6 karakter.' }}</p></div>
    @if($self)
        <input type="hidden" name="role" value="{{ $user->role }}"><p class="p-3.5 rounded-xl bg-sunken text-sm text-muted">Peran dan status akun sendiri tidak bisa diubah, supaya Anda tidak terkunci dari sistem.</p>
    @else
    <fieldset><legend class="label">Peran</legend><div class="grid sm:grid-cols-3 gap-2">
        @foreach([['kasir', 'receipt-text', 'Kasir', 'Terima bayar dan kelola pesanan'], ['admin', 'shield-check', 'Admin', 'Kelola menu, stok, dan akun'], ['owner', 'crown', 'Owner', 'Lihat laporan keuangan']] as [$v, $icon, $l, $d])
        <label class="hover-icon block p-3.5 rounded-xl border-2 border-line cursor-pointer has-[:checked]:border-brand has-[:checked]:bg-brand-soft has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-brand"><input type="radio" name="role" value="{{ $v }}" class="sr-only" required @checked($role === $v)><x-icon :name="$icon" class="!w-6 !h-6 text-brand" /><span class="block font-semibold mt-2">{{ $l }}</span><span class="block text-sm text-muted">{{ $d }}</span></label>
        @endforeach
    </div></fieldset>
    <x-switch name="is_active" :checked="old('is_active', $user->is_active ?? true)">Akun bisa dipakai masuk</x-switch>
    @endif
    <div class="flex gap-2"><button class="btn-primary"><x-icon name="save" />Simpan</button><a href="{{ route('admin.users.index') }}" class="btn-secondary">Batal</a></div>
</form>
@endsection
