@props(['name', 'checked' => false, 'form' => null])
{{-- Input tersembunyi mengirim 0 saat dimatikan; tanpa ini "nonaktif" tidak pernah tersimpan --}}
<label {{ $attributes->merge(['class' => 'flex items-center justify-between gap-4 min-h-[44px] cursor-pointer']) }}>
    <span class="flex items-center gap-3 font-medium">{{ $slot }}</span>
    <input type="hidden" @if($form) form="{{ $form }}" @endif name="{{ $name }}" value="0">
    <input type="checkbox" @if($form) form="{{ $form }}" @endif name="{{ $name }}" value="1" class="peer sr-only" role="switch" @checked($checked)>
    <span class="relative w-12 h-7 shrink-0 rounded-full bg-line transition-colors peer-checked:bg-brand peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand after:absolute after:left-1 after:top-1 after:h-5 after:w-5 after:rounded-full after:bg-surface after:transition-transform peer-checked:after:translate-x-5" aria-hidden="true"></span>
</label>
