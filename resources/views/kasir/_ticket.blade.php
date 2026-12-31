@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $ts = ($o->status === 'menunggu_konfirmasi' ? $o->created_at : ($o->payment_confirmed_at ?? $o->created_at))->timestamp;
    $limit = $o->status === 'menunggu_konfirmasi' ? 5 : 15;
    $info = Js::from(['id' => $o->id, 'number' => $o->order_number, 'table' => $o->table->table_number, 'total' => (float) $o->total_amount, 'method' => $o->payment_method, 'claim' => $o->customer_paid_claim]);
    $needle = Js::from(mb_strtolower("meja {$o->table->table_number} {$o->order_number} " . $o->items->pluck('menu_name')->join(' ')));
@endphp
<div x-show="match({{ $needle }})" style="--i: {{ $loop->index }}" class="drop-shadow-sm" data-testid="order-{{ $o->id }}">
<article class="ticket">
    <div class="flex items-start justify-between gap-2">
        <div>
            <div class="font-display text-xl font-bold leading-tight">Meja {{ $o->table->table_number }}</div>
            <a href="{{ route('kasir.orders.show', $o->id) }}" class="text-sm text-muted hover:text-ink underline-offset-4 hover:underline num">{{ $o->order_number }}</a>
        </div>
        <span class="badge" :class="late({{ $ts }}, {{ $limit }}) ? 'bg-bad-soft text-bad' : 'bg-sunken text-muted'"><x-icon name="clock" /><span class="num" x-text="ago({{ $ts }})"></span></span>
    </div>
    <ul class="my-3 py-3 border-y border-dashed border-line space-y-2">
        @foreach($o->items as $it)
        <li class="flex gap-2.5"><span class="font-bold num min-w-[1.75rem]">{{ $it->quantity }}×</span><span class="flex-1"><span class="font-medium">{{ $it->menu_name }}</span>@if($it->detail_text)<span class="block text-sm text-muted">{{ $it->detail_text }}</span>@endif</span></li>
        @endforeach
    </ul>
    @if($o->notes)<p class="flex gap-2 text-sm mb-3 p-2.5 rounded-lg bg-warn-soft text-warn font-medium"><x-icon name="sticky-note" />{{ $o->notes }}</p>@endif
    <div class="flex items-center justify-between gap-2 mb-3">
        <span class="flex flex-wrap gap-1.5"><x-pay-badge :method="$o->payment_method" />@if($o->customer_paid_claim && $o->status === 'menunggu_konfirmasi')<span class="badge-green"><x-icon name="check" />Bilang sudah bayar</span>@endif</span>
        <span class="font-bold num whitespace-nowrap">{{ $rp($o->total_amount) }}</span>
    </div>
    <div class="flex gap-2">
        @if($o->status === 'menunggu_konfirmasi')
            <button type="button" @click="openPay({{ $info }})" class="btn-primary flex-1" data-testid="confirm-{{ $o->id }}"><x-icon name="check" />Terima bayar</button>
        @else
            @php [$next, $icon, $label] = ['dikonfirmasi' => ['diproses', 'chef-hat', 'Mulai proses'], 'diproses' => ['siap', 'hand-platter', 'Tandai siap'], 'siap' => ['selesai', 'check-check', 'Selesai']][$o->status]; @endphp
            <form method="POST" action="{{ route('kasir.orders.status', $o->id) }}" class="flex-1">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $next }}">
                <button class="btn-primary w-full" data-testid="next-{{ $o->id }}"><x-icon :name="$icon" />{{ $label }}</button></form>
        @endif
        <button type="button" @click="cancel = {{ $info }}" class="btn-icon btn-danger" aria-label="Batalkan pesanan {{ $o->order_number }}" title="Batalkan" data-testid="cancel-{{ $o->id }}"><x-icon name="ban" /></button>
    </div>
</article>
</div>
