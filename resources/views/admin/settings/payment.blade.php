@extends('layouts.app')
@section('title', 'Pembayaran · CaféPos')
@section('header', 'Pembayaran')
@section('subheader', 'Metode yang bisa dipilih pelanggan saat memesan')
@section('content')
<div class="grid lg:grid-cols-2 gap-5 items-start">
    <section class="card p-6">
        <h2 class="card-title mb-3">Metode aktif</h2>
        <form method="POST" action="{{ route('admin.settings.payment.update') }}">
            @csrf
            <div class="divide-y divide-line">
                @foreach([['cash_active', 'banknote', 'Cash'], ['transfer_active', 'landmark', 'Transfer bank'], ['qris_active', 'qr-code', 'QRIS']] as [$name, $icon, $label])
                <x-switch :name="$name" :checked="$setting->$name" class="py-2.5"><span class="grid place-items-center w-11 h-11 rounded-xl bg-brand-soft text-brand"><x-icon :name="$icon" class="!w-6 !h-6" /></span>{{ $label }}</x-switch>
                @endforeach
            </div>
            <button class="btn-primary w-full mt-4"><x-icon name="save" />Simpan</button>
        </form>
    </section>
    <section class="card p-6">
        <h2 class="card-title mb-4">Gambar QRIS</h2>
        @if($setting->qris_image_path)<img src="{{ asset('storage/' . $setting->qris_image_path) }}" alt="QRIS saat ini" class="rounded-xl w-56 mx-auto mb-4 bg-white p-2">
        @else<x-empty icon="qr-code" class="!py-6">Belum ada gambar. Pelanggan yang memilih QRIS akan diminta menghubungi kasir.</x-empty>@endif
        <form method="POST" action="{{ route('admin.settings.qris') }}" enctype="multipart/form-data" class="flex flex-col gap-3">@csrf
            <input type="file" name="qris_image" accept="image/jpeg,image/png,image/webp" class="input" required aria-label="Gambar QRIS">
            <button class="btn-secondary w-full"><x-icon name="upload" />{{ $setting->qris_image_path ? 'Ganti gambar' : 'Unggah gambar' }}</button>
        </form>
    </section>
    <section class="card lg:col-span-2 overflow-hidden">
        <div class="flex justify-between items-center gap-3 p-5 pb-3"><h2 class="card-title">Rekening bank</h2><a href="{{ route('admin.settings.bank-accounts.create') }}" class="btn-primary btn-sm"><x-icon name="plus" />Tambah rekening</a></div>
        @forelse($banks as $b)
        <div class="flex items-center gap-4 px-5 py-3 border-t border-line">
            <span class="hidden sm:grid place-items-center w-11 h-11 rounded-xl bg-sunken text-muted shrink-0"><x-icon name="landmark" /></span>
            <div class="flex-1 min-w-0"><div class="font-semibold num">{{ $b->bank_name }} {{ $b->account_number }}</div><div class="text-sm text-muted truncate">a.n. {{ $b->account_name }}</div></div>
            <span class="{{ $b->is_active ? 'badge-green' : 'badge-gray' }}">{{ $b->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            <a href="{{ route('admin.settings.bank-accounts.edit', $b->id) }}" class="btn-icon btn-ghost btn-sm" aria-label="Edit rekening {{ $b->bank_name }}" title="Edit"><x-icon name="pencil" /></a>
            <form method="POST" action="{{ route('admin.settings.bank-accounts.destroy', $b->id) }}" data-confirm="Hapus rekening {{ $b->bank_name }} {{ $b->account_number }}?">@csrf @method('DELETE')<button class="btn-icon btn-danger btn-sm" aria-label="Hapus rekening {{ $b->bank_name }}" title="Hapus"><x-icon name="trash-2" /></button></form>
        </div>
        @empty <x-empty icon="landmark">Belum ada rekening.</x-empty>
        @endforelse
    </section>
</div>
@endsection
