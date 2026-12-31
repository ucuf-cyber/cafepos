@extends('layouts.app')
@section('title', 'Kasir · CaféPos')
@section('header', 'Kasir')
@section('subheader', 'Terima pembayaran dan pantau pesanan sampai selesai')
@push('modules', 'resources/js/pages/kasir.js')
@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $columns = [
        ['pending', 'Menunggu bayar', 'clock', $pending, 'Belum ada pesanan baru. Pesanan masuk akan muncul di sini.'],
        ['process', 'Diproses', 'chef-hat', $active->whereIn('status', ['dikonfirmasi', 'diproses']), 'Tidak ada pesanan di dapur.'],
        ['ready', 'Siap diantar', 'hand-platter', $active->where('status', 'siap'), 'Tidak ada pesanan yang siap diantar.'],
    ];
@endphp
<div x-data="kasirDash({{ Js::from(['checkUrl' => route('kasir.orders.check'), 'lastId' => $lastId, 'version' => $version]) }})">
    <div class="flex items-center gap-2 mb-5">
        <div class="relative flex-1 max-w-md"><x-icon name="search" class="absolute left-3.5 top-3 text-muted pointer-events-none" /><input type="search" x-model="q" class="input !pl-11" placeholder="Cari meja, nomor, atau menu" aria-label="Cari pesanan"></div>
        <button type="button" @click="toggleSound()" class="btn-secondary" :aria-pressed="sound" aria-label="Bunyi pesanan baru"><span x-show="sound"><x-icon name="volume-2" /></span><span x-show="!sound" x-cloak class="text-muted"><x-icon name="volume-x" /></span><span class="hidden sm:inline" x-text="sound ? 'Bunyi aktif' : 'Bunyi mati'"></span></button>
        <span x-show="offline" x-cloak class="badge-red"><x-icon name="circle-alert" />Koneksi terputus</span>
    </div>

    <div id="board">
        <div class="flex gap-2 overflow-x-auto no-scrollbar mb-4 xl:hidden -mx-4 px-4" role="group" aria-label="Status pesanan">
            @foreach($columns as [$key, $title, $icon, $list, $empty])
            <button type="button" @click="tab = '{{ $key }}'" :aria-pressed="tab === '{{ $key }}'" class="chip" data-testid="tab-{{ $key }}"><x-icon :name="$icon" />{{ $title }} <span class="num opacity-75">{{ $list->count() }}</span></button>
            @endforeach
        </div>
        <div class="grid xl:grid-cols-3 gap-5 items-start">
            @foreach($columns as [$key, $title, $icon, $list, $empty])
            <section class="xl:!block xl:bg-sunken/70 xl:rounded-3xl xl:p-4" :class="tab === '{{ $key }}' ? 'block' : 'hidden'" aria-label="{{ $title }}">
                <h2 class="hidden xl:flex items-center gap-2 text-lg font-bold mb-4 px-1"><x-icon :name="$icon" class="text-brand" />{{ $title }}<span class="ml-auto num text-muted">{{ $list->count() }}</span></h2>
                <div class="grid md:grid-cols-2 xl:grid-cols-1 gap-4 items-start rise">
                    @forelse($list as $o) @include('kasir._ticket') @empty <x-empty :icon="$icon" class="md:col-span-2 xl:col-span-1 !py-10">{{ $empty }}</x-empty> @endforelse
                </div>
            </section>
            @endforeach
        </div>

        <section class="card mt-6 overflow-hidden">
            <h2 class="card-title px-5 pt-5 pb-3"><x-icon name="history" class="text-brand" />Riwayat hari ini <span class="text-muted text-base font-medium num">{{ $done->count() }}</span></h2>
            @if($done->isEmpty())<x-empty icon="receipt-text" class="!py-8">Pesanan yang selesai atau batal hari ini akan tercatat di sini.</x-empty>
            @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Pesanan</th><th>Meja</th><th>Metode</th><th class="!text-right">Total</th><th>Status</th><th>Jam</th><th><span class="sr-only">Struk</span></th></tr></thead>
                <tbody>
                @foreach($done as $o)
                <tr>
                    <td class="font-semibold num">{{ $o->order_number }}</td><td>{{ $o->table->table_number }}</td><td><x-pay-badge :method="$o->payment_method" /></td>
                    <td class="num text-right whitespace-nowrap">{{ $rp($o->total_amount) }}</td><td><x-status-badge :status="$o->status" /></td><td class="num">{{ $o->updated_at->format('H:i') }}</td>
                    <td class="text-right"><a href="{{ route('kasir.orders.show', $o->id) }}" class="btn-ghost btn-sm"><x-icon name="receipt-text" />Struk</a></td>
                </tr>
                @endforeach
                </tbody>
            </table></div>
            @endif
        </section>
    </div>

    {{-- Terima pembayaran --}}
    <div x-show="pay" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-label="Terima pembayaran" @keydown.escape.window="pay = null">
        <div class="absolute inset-0 bg-black/60" x-show="pay" x-transition.opacity @click="pay = null"></div>
        <form x-show="pay" x-transition method="POST" :action="`{{ url('/kasir/orders') }}/${pay?.id}/confirm`" class="relative bg-surface w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl p-6">
            @csrf @method('PATCH')
            <div class="flex justify-between items-start"><div><h2 class="text-xl font-bold">Terima pembayaran</h2><p class="text-muted text-sm">Meja <span x-text="pay?.table"></span>, <span x-text="pay?.number"></span></p></div>
                <button type="button" @click="pay = null" class="btn-icon btn-ghost -mr-2 -mt-2" aria-label="Tutup"><x-icon name="x" /></button></div>
            <p class="text-4xl font-bold my-5" x-text="rupiah(pay?.total)"></p>
            <div x-show="pay?.method === 'cash'">
                <label class="label" for="received">Uang diterima (untuk hitung kembalian)</label>
                <input id="received" x-ref="received" inputmode="numeric" class="input num text-lg" :value="cash ? cash.toLocaleString('id-ID') : ''" @input="received = $event.target.value; $event.target.value = cash ? cash.toLocaleString('id-ID') : ''" placeholder="0">
                <div class="flex flex-wrap gap-2 mt-2"><template x-for="(n, i) in quickCash" :key="n"><button type="button" class="chip !px-3" @click="received = String(n)" x-text="i === 0 ? 'Uang pas' : n.toLocaleString('id-ID')"></button></template></div>
                <div class="flex justify-between items-center mt-4 p-4 rounded-xl" :class="cash && change < 0 ? 'bg-bad-soft text-bad' : 'bg-good-soft text-good'"><span class="font-semibold" x-text="cash && change < 0 ? 'Kurang' : 'Kembalian'"></span><span class="font-bold text-xl num" x-text="rupiah(cash ? Math.abs(change) : 0)"></span></div>
            </div>
            <p x-show="pay?.method === 'transfer'" class="flex gap-3 p-4 rounded-xl bg-info-soft text-info font-medium"><x-icon name="landmark" />Cek mutasi rekening sebelum mengonfirmasi.</p>
            <p x-show="pay?.method === 'qris'" class="flex gap-3 p-4 rounded-xl bg-info-soft text-info font-medium"><x-icon name="qr-code" />Cek mutasi QRIS sebelum mengonfirmasi.</p>
            <button class="btn-primary w-full mt-5 !min-h-[52px]" :disabled="pay?.method === 'cash' && cash > 0 && change < 0" data-testid="pay-submit"><x-icon name="check" />Konfirmasi dan proses</button>
        </form>
    </div>

    {{-- Batalkan --}}
    <div x-show="cancel" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-label="Batalkan pesanan" @keydown.escape.window="cancel = null">
        <div class="absolute inset-0 bg-black/60" x-show="cancel" x-transition.opacity @click="cancel = null"></div>
        <form x-show="cancel" x-transition method="POST" :action="`{{ url('/kasir/orders') }}/${cancel?.id}/cancel`" class="relative bg-surface w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl p-6">
            @csrf @method('PATCH')
            <h2 class="text-xl font-bold">Batalkan pesanan <span x-text="cancel?.number"></span>?</h2>
            <p class="text-muted text-sm mt-1">Kalau pembayaran sudah diterima, stok dikembalikan dan omzet dikurangi.</p>
            <fieldset class="mt-4 space-y-2"><legend class="label">Alasan</legend>
                @foreach(['Pelanggan membatalkan', 'Stok tidak tersedia', 'Pembayaran tidak diterima', 'Lainnya'] as $r)
                <label class="flex items-center gap-3 min-h-[44px] px-3.5 rounded-xl border border-line cursor-pointer has-[:checked]:border-brand has-[:checked]:bg-brand-soft"><input type="radio" name="reason" value="{{ $r }}" required class="form-radio text-brand border-line bg-surface focus:ring-brand/40">{{ $r }}</label>
                @endforeach
            </fieldset>
            <div class="grid grid-cols-2 gap-2 mt-5"><button type="button" @click="cancel = null" class="btn-secondary">Kembali</button><button class="btn bg-bad text-surface hover:opacity-90" data-testid="cancel-submit"><x-icon name="ban" />Batalkan</button></div>
        </form>
    </div>
</div>
@endsection
