@props(['method'])
@php [$icon, $label] = ['cash' => ['banknote', 'Cash'], 'transfer' => ['landmark', 'Transfer'], 'qris' => ['qr-code', 'QRIS']][$method] ?? ['wallet', $method]; @endphp
<span {{ $attributes->merge(['class' => 'badge-gray']) }}><x-icon :name="$icon" />{{ $label }}</span>
