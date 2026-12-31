@props(['status'])
@php
    [$class, $icon, $label] = [
        'menunggu_konfirmasi' => ['badge-amber', 'clock', 'Menunggu'],
        'dikonfirmasi' => ['badge-blue', 'circle-check', 'Dikonfirmasi'],
        'diproses' => ['badge-blue', 'chef-hat', 'Diproses'],
        'siap' => ['badge-green', 'hand-platter', 'Siap'],
        'selesai' => ['badge-gray', 'check-check', 'Selesai'],
        'dibatalkan' => ['badge-red', 'ban', 'Dibatalkan'],
    ][$status] ?? ['badge-gray', 'info', $status];
@endphp
<span {{ $attributes->merge(['class' => $class]) }}><x-icon :name="$icon" />{{ $label }}</span>
