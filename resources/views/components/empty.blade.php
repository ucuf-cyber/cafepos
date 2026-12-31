@props(['icon' => 'coffee'])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center px-6 py-12 text-muted']) }}>
    <x-icon :name="$icon" class="!w-10 !h-10 mb-3 opacity-60" style="stroke-width:1.5" />
    <div class="max-w-xs">{{ $slot }}</div>
</div>
