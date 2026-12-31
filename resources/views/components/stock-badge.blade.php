@props(['menu'])
@php [$class, $icon, $label] = ['habis' => ['badge-red', 'package-x', 'Habis'], 'kritis' => ['badge-amber', 'triangle-alert', 'Kritis'], 'menipis' => ['badge-amber', 'trending-down', 'Menipis'], 'aman' => ['badge-green', 'check', 'Aman']][$menu->stock_status]; @endphp
<span class="{{ $class }}"><x-icon :name="$icon" />{{ $label }}</span>
