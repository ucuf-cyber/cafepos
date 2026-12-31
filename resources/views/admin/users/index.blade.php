@extends('layouts.app')
@section('title', 'Pengguna · CaféPos')
@section('header', 'Pengguna')
@section('subheader', 'Akun yang bisa masuk ke sistem')
@section('content')
@php $roles = ['owner' => ['crown', 'Owner'], 'admin' => ['shield-check', 'Admin'], 'kasir' => ['receipt-text', 'Kasir']]; @endphp
<div class="flex justify-end mb-5"><a href="{{ route('admin.users.create') }}" class="btn-primary" data-testid="add-user"><x-icon name="plus" />Tambah pengguna</a></div>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="table">
    <thead><tr><th>Nama</th><th>Peran</th><th>Status</th><th class="!text-right">Aksi</th></tr></thead>
    <tbody>
    @foreach($users as $u)
    <tr>
        <td><div class="flex items-center gap-3"><span class="grid place-items-center w-10 h-10 rounded-full bg-brand-soft text-brand font-display font-bold shrink-0">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span><div><div class="font-semibold">{{ $u->name }}@if($u->id === auth()->id()) <span class="text-muted font-normal">(Anda)</span>@endif</div><div class="text-muted">{{ $u->email }}</div></div></div></td>
        <td><span class="badge-gray"><x-icon :name="$roles[$u->role][0]" />{{ $roles[$u->role][1] }}</span></td>
        <td><span class="{{ $u->is_active ? 'badge-green' : 'badge-gray' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
        <td><div class="flex justify-end gap-1">
            <a href="{{ route('admin.users.edit', $u->id) }}" class="btn-ghost btn-sm"><x-icon name="pencil" />Edit</a>
            @if($u->id !== auth()->id())<form method="POST" action="{{ route('admin.users.destroy', $u->id) }}" data-confirm="Hapus akun {{ $u->name }}?">@csrf @method('DELETE')<button class="btn-icon btn-danger btn-sm" aria-label="Hapus {{ $u->name }}" title="Hapus"><x-icon name="trash-2" /></button></form>@endif
        </div></td>
    </tr>
    @endforeach
    </tbody>
</table></div></div>
@endsection
