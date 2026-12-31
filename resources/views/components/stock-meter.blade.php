@props(['menu'])
@php
    // Penuh = 4x batas minimum; garis tegak menandai batas minimum
    $max = max(1, $menu->stock_alert_min * 4, $menu->stock_qty);
    $color = ['habis' => 'bg-bad', 'kritis' => 'bg-bad', 'menipis' => 'bg-accent', 'aman' => 'bg-brand'][$menu->stock_status];
@endphp
<div class="relative h-2 rounded-full bg-sunken" role="img" aria-label="Stok {{ $menu->stock_qty }}, batas minimum {{ $menu->stock_alert_min }}">
    <div class="h-full rounded-full grow-x {{ $color }}" style="width: {{ round($menu->stock_qty / $max * 100, 1) }}%"></div>
    <div class="absolute -top-0.5 -bottom-0.5 w-0.5 bg-ink/40" style="left: {{ round($menu->stock_alert_min / $max * 100, 1) }}%"></div>
</div>
