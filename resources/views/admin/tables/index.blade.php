@extends('layouts.app')
@section('title', 'Meja & QR · CaféPos')
@section('header', 'Meja & QR')
@section('subheader', $tables->count() . ' meja, total ' . $tables->sum('capacity') . ' kursi')
@section('content')
@if(in_array(request()->getHost(), ['localhost', '127.0.0.1']))
<div class="mb-5 p-4 rounded-xl bg-warn-soft text-warn flex gap-3 text-sm font-medium"><x-icon name="smartphone" /><p>QR di bawah mengarah ke {{ request()->getSchemeAndHttpHost() }}, yang tidak bisa dibuka dari HP pelanggan. Buka halaman ini lewat IP atau domain server sebelum mencetak QR.</p></div>
@endif
<div class="flex justify-end mb-5"><a href="{{ route('admin.tables.create') }}" class="btn-primary" data-testid="add-table"><x-icon name="plus" />Tambah meja</a></div>
<div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4 rise">
@forelse($tables as $t)
<article class="card p-4" style="--i: {{ $loop->index }}">
    <div class="flex gap-4">
        <div class="w-28 h-28 p-1.5 rounded-xl bg-white border border-line shrink-0 [&>svg]:w-full [&>svg]:h-full {{ $t->is_active ? '' : 'opacity-40' }}">{!! $qr[$t->id] !!}</div>
        <div class="flex-1 min-w-0">
            <div class="flex justify-between items-start gap-2"><h2 class="text-2xl font-bold truncate">{{ is_numeric($t->table_number) ? 'Meja ' : '' }}{{ $t->table_number }}</h2><span class="{{ $t->is_active ? 'badge-green' : 'badge-gray' }}">{{ $t->is_active ? 'Aktif' : 'Nonaktif' }}</span></div>
            <div class="flex items-center gap-2 text-muted text-sm mt-1"><x-icon name="users" />{{ $t->capacity }} orang</div>
            <div class="flex gap-1 mt-3 -ml-2">
                <a href="{{ $t->qr_url }}" target="_blank" class="btn-icon btn-ghost btn-sm" aria-label="Buka menu meja {{ $t->table_number }}" title="Buka menu"><x-icon name="external-link" /></a>
                <button type="button" onclick="copyText({{ Js::from($t->qr_url) }}, 'Tautan meja disalin')" class="btn-icon btn-ghost btn-sm" aria-label="Salin tautan meja {{ $t->table_number }}" title="Salin tautan"><x-icon name="copy" /></button>
                <a href="{{ route('admin.tables.edit', $t->id) }}" class="btn-icon btn-ghost btn-sm" aria-label="Edit meja {{ $t->table_number }}" title="Edit"><x-icon name="pencil" /></a>
                <form method="POST" action="{{ route('admin.tables.destroy', $t->id) }}" data-confirm="Hapus meja {{ $t->table_number }}? QR yang sudah dicetak tidak akan berfungsi lagi.">@csrf @method('DELETE')<button class="btn-icon btn-ghost btn-sm text-bad" aria-label="Hapus meja {{ $t->table_number }}" title="Hapus"><x-icon name="trash-2" /></button></form>
            </div>
        </div>
    </div>
    <div class="grid grid-cols-2 gap-2 mt-4">
        <a href="{{ route('admin.tables.qr', $t->id) }}" class="btn-secondary btn-sm"><x-icon name="download" />Unduh PNG</a>
        <a href="{{ route('admin.tables.print', $t->id) }}" target="_blank" class="btn-secondary btn-sm"><x-icon name="printer" />Cetak</a>
    </div>
</article>
@empty <x-empty icon="armchair" class="card col-span-full">Belum ada meja. Tambahkan meja untuk membuat QR-nya.</x-empty>
@endforelse
</div>
@endsection
