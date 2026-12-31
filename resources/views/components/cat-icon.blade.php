@props(['icon' => null])
<x-icon :name="\App\Support\Icon::forCategory($icon)" {{ $attributes }} />
