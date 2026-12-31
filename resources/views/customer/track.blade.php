@extends('layouts.customer')
@section('title', 'Pesanan ' . $order->order_number)
@push('modules', 'resources/js/pages/customer.js')
@section('content')
@php $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.'); @endphp
<div x-data="trackOrder({{ Js::from([
        'token' => $table->qr_token, 'number' => $order->order_number, 'status' => $order->status, 'paymentStatus' => $order->payment_status, 'reason' => $order->cancellation_reason,
        'statusUrl' => route('customer.status', [$table->qr_token, $order->id]), 'trackUrl' => route('customer.track', [$table->qr_token, $order->id]), 'justPlaced' => (bool) session('order_placed'),
    ]) }})" class="min-h-screen pb-10">
    <header class="tegel text-white pt-5 pb-24">
        <div class="max-w-lg mx-auto px-4 flex items-center justify-between">
            <a href="{{ route('customer.menu', $table->qr_token) }}" class="flex items-center gap-2 min-h-[44px] font-semibold" data-testid="back-menu"><x-icon name="arrow-left" />Menu</a>
            <x-theme-toggle class="grid place-items-center w-11 h-11 rounded-xl bg-white/10 hover:bg-white/20" />
        </div>
        <div class="max-w-lg mx-auto px-4 mt-4 flex items-end justify-between gap-4">
            <div><p class="text-white/75">Meja {{ $table->table_number }}</p><h1 class="text-4xl font-bold">{{ $order->order_number }}</h1></div>
            <div class="text-right"><p class="text-white/75 text-sm">Total</p><p class="text-xl font-bold">{{ $rp($order->total_amount) }}</p></div>
        </div>
    </header>

    <div class="max-w-lg mx-auto px-4 -mt-16 space-y-4">
        <section class="card p-6 text-center" aria-live="polite">
            <template x-if="status !== 'dibatalkan'">
                <div>
                    {{-- Cangkir terisi mengikuti status --}}
                    <svg viewBox="0 0 120 120" class="w-44 h-44 mx-auto" aria-hidden="true">
                        <clipPath id="cup-clip"><path d="M26 48h60v22a26 26 0 0 1-26 26h-8a26 26 0 0 1-26-26z"/></clipPath>
                        <g class="steam text-muted" x-show="step >= 1" x-transition.opacity.duration.700ms fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M46 42c-5-6 5-9 0-16"/><path d="M57 38c-5-6 5-9 0-16"/><path d="M68 42c-5-6 5-9 0-16"/></g>
                        <path d="M18 99h78c0 4-5 6-10 6H28c-5 0-10-2-10-6z" class="fill-sunken stroke-brand" stroke-width="2.5" stroke-linejoin="round"/>
                        <path d="M86 54h6a10 10 0 0 1 0 20h-7" fill="none" class="stroke-brand" stroke-width="5"/>
                        <path d="M26 48h60v22a26 26 0 0 1-26 26h-8a26 26 0 0 1-26-26z" class="fill-sunken"/>
                        <g clip-path="url(#cup-clip)"><g class="pour" :style="`transform: translateY(${(1 - fill) * 44}px)`"><path d="M10 54q12-4 24 0t24 0 24 0 24 0v60H10z" fill="#4A2412"/><path d="M10 54q12-4 24 0t24 0 24 0 24 0v7q-12 4-24 0t-24 0-24 0-24 0z" fill="#C98A3F"/></g></g>
                        <path d="M26 48h60v22a26 26 0 0 1-26 26h-8a26 26 0 0 1-26-26z" fill="none" class="stroke-brand" stroke-width="2.5" stroke-linejoin="round"/>
                    </svg>
                    <h2 class="text-2xl font-bold mt-2" x-text="['Menunggu konfirmasi kasir', 'Sedang disiapkan', 'Pesanan siap', 'Selamat menikmati'][step]"></h2>
                    <p class="text-muted mt-1" x-text="['Pesanan sudah masuk. Kasir akan mengecek pembayaran.', 'Pembayaran diterima. Dapur sedang mengerjakan pesanan Anda.', 'Pesanan segera sampai di meja Anda.', 'Pesanan selesai. Terima kasih sudah mampir.'][step]"></p>
                    <ol class="grid grid-cols-4 mt-7">
                        @foreach([['receipt-text', 'Masuk'], ['chef-hat', 'Diproses'], ['hand-platter', 'Siap'], ['check-check', 'Selesai']] as $i => [$icon, $label])
                        <li class="relative flex flex-col items-center gap-2" :aria-current="step === {{ $i }} ? 'step' : null">
                            @if($i)<span class="absolute top-5 right-1/2 w-full h-1 bg-sunken"><span class="block h-full bg-brand origin-left transition-transform duration-700" :style="`transform: scaleX(${step >= {{ $i }} ? 1 : 0})`"></span></span>@endif
                            <span class="relative z-10 grid place-items-center w-11 h-11 rounded-full transition-colors duration-500" :class="step >= {{ $i }} ? 'bg-brand text-brand-on' : 'bg-sunken text-muted'"><x-icon :name="$icon" /></span>
                            <span class="text-[13px] font-semibold" :class="step >= {{ $i }} ? '' : 'text-muted'">{{ $label }}</span>
                        </li>
                        @endforeach
                    </ol>
                </div>
            </template>
            <template x-if="status === 'dibatalkan'">
                <div class="py-4"><span class="pop inline-grid place-items-center w-20 h-20 rounded-full bg-bad-soft text-bad"><x-icon name="circle-x" class="!w-10 !h-10" /></span><h2 class="text-2xl font-bold mt-4">Pesanan dibatalkan</h2><p class="text-muted mt-1" x-text="reason ? 'Alasan: ' + reason : 'Tanyakan ke kasir untuk detailnya.'"></p></div>
            </template>
        </section>

        <section class="card p-5" x-show="paymentStatus === 'menunggu'" x-transition>
            @if($order->payment_method === 'qris')
                <h2 class="card-title"><x-icon name="qr-code" class="text-brand" />Bayar dengan QRIS</h2>
                @if($hasQris)
                    <img src="{{ route('payment.qris') }}" class="mx-auto my-4 rounded-xl w-60 bg-white p-2" alt="Kode QRIS CaféPos">
                    <p class="text-center text-muted text-sm">Pindai dengan e-wallet atau m-banking, bayar <b class="text-ink">{{ $rp($order->total_amount) }}</b>.</p>
                @else
                    <p class="text-muted mt-2">Kode QRIS belum tersedia di aplikasi. Minta kode QRIS ke kasir.</p>
                @endif
            @elseif($order->payment_method === 'transfer')
                <h2 class="card-title"><x-icon name="landmark" class="text-brand" />Transfer bank</h2>
                <p class="text-muted text-sm mt-1">Transfer <b class="text-ink">{{ $rp($order->total_amount) }}</b> ke salah satu rekening, lalu tunjukkan buktinya ke kasir.</p>
                <div class="divide-y divide-line mt-2">
                @forelse($banks as $b)
                    <div class="flex items-center gap-3 py-3">
                        <div class="flex-1 min-w-0"><div class="text-sm text-muted">{{ $b->bank_name }}, a.n. {{ $b->account_name }}</div><div class="font-bold text-lg num">{{ $b->account_number }}</div></div>
                        <button type="button" class="btn-secondary btn-sm" onclick="copyText({{ Js::from($b->account_number) }}, 'Nomor rekening disalin')"><x-icon name="copy" />Salin</button>
                    </div>
                @empty
                    <p class="py-3 text-muted">Rekening belum diatur. Tanyakan ke kasir.</p>
                @endforelse
                </div>
            @else
                <h2 class="card-title"><x-icon name="banknote" class="text-brand" />Bayar cash</h2>
                <p class="text-muted mt-1">Siapkan <b class="text-ink">{{ $rp($order->total_amount) }}</b>. Kasir akan datang ke meja Anda.</p>
            @endif
            @if($order->payment_method !== 'cash')
            <form method="POST" action="{{ route('customer.paid', [$table->qr_token, $order->id]) }}" class="mt-4">
                @csrf
                @if($order->customer_paid_claim)
                    <div class="flex items-center justify-center gap-2 min-h-[44px] rounded-xl bg-good-soft text-good font-semibold"><x-icon name="circle-check" />Kasir sudah diberi tahu</div>
                @else
                    <button class="btn-primary w-full" data-testid="paid-btn"><x-icon name="check" />Saya sudah bayar</button>
                @endif
            </form>
            @endif
        </section>

        <section class="card p-5">
            <h2 class="card-title mb-2"><x-icon name="receipt-text" class="text-brand" />Rincian pesanan</h2>
            @foreach($order->items as $it)
            <div class="flex justify-between gap-4 py-2.5 border-b border-line last:border-0">
                <div><div class="font-semibold">{{ $it->quantity }}× {{ $it->menu_name }}</div>@if($it->detail_text)<div class="text-sm text-muted">{{ $it->detail_text }}</div>@endif</div>
                <div class="num whitespace-nowrap">{{ $rp($it->subtotal) }}</div>
            </div>
            @endforeach
            @if($order->notes)<p class="flex gap-2 text-sm text-muted mt-3"><x-icon name="sticky-note" />{{ $order->notes }}</p>@endif
        </section>
        <a href="{{ route('customer.menu', $table->qr_token) }}" class="btn-secondary w-full"><x-icon name="plus" />Pesan lagi</a>
    </div>
</div>
@endsection
