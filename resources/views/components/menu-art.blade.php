@props(['name', 'icon' => null])
@php
    $art = \App\Support\MenuArt::for($name);
    $type = $art['type'] ?? null;
    $uid = 'art' . substr(md5($name . uniqid('', true)), 0, 8);
    // Bidang isi wadah: [path klip, y atas, y bawah]
    $vessel = [
        'cup' => ['M28 48h56v22a24 24 0 0 1-24 24h-8a24 24 0 0 1-24-24z', 52, 94],
        'shot' => ['M38 58h38v18a16 16 0 0 1-16 16h-6a16 16 0 0 1-16-16z', 66, 92],
        'glass' => ['M36 30h48l-6 68a5 5 0 0 1-5 4H47a5 5 0 0 1-5-4z', 38, 102],
        'glass-lemon' => ['M36 30h48l-6 68a5 5 0 0 1-5 4H47a5 5 0 0 1-5-4z', 38, 102],
    ][$type] ?? null;
@endphp
@if(!$type)
    <x-cat-icon :icon="$icon" {{ $attributes->merge(['class' => 'art !w-2/5 !h-2/5 opacity-70']) }} style="stroke-width:1.4" />
@else
<svg viewBox="0 0 120 120" aria-hidden="true" {{ $attributes->merge(['class' => 'art']) }}>
@if($vessel)
    @php [$path, $top, $bottom] = $vessel; @endphp
    <clipPath id="{{ $uid }}"><path d="{{ $path }}"/></clipPath>
    @if(in_array($type, ['cup', 'shot']))
        <g class="steam" fill="none" stroke="currentColor" stroke-opacity=".45" stroke-width="3" stroke-linecap="round">
            @php $sy = $type === 'cup' ? 0 : 12; @endphp
            <path d="M46 {{ 42 + $sy }}c-5-6 5-9 0-16"/><path d="M57 {{ 38 + $sy }}c-5-6 5-9 0-16"/><path d="M68 {{ 42 + $sy }}c-5-6 5-9 0-16"/>
        </g>
        <ellipse cx="57" cy="101" rx="42" ry="5" fill="#0B382C" fill-opacity=".12"/>
        <path d="M20 97h74c0 4-5 6-10 6H30c-5 0-10-2-10-6z" fill="#fff" stroke="var(--art-line)" stroke-width="2.5" stroke-linejoin="round"/>
        <path d="{{ $type === 'cup' ? 'M84 54h6a10 10 0 0 1 0 20h-7' : 'M76 63h5a7 7 0 0 1 0 14h-6' }}" fill="none" stroke="var(--art-line)" stroke-width="5"/>
    @else
        <ellipse cx="60" cy="104" rx="26" ry="4" fill="#0B382C" fill-opacity=".14"/>
        <path d="M66 58 78 12h9" fill="none" stroke="#D6402B" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
    @endif
    <g clip-path="url(#{{ $uid }})">
        <path d="{{ $path }}" fill="#fff" fill-opacity=".72"/>
        {{-- Dari lapisan teratas ke bawah: tiap lapisan menutup sisa di bawahnya --}}
        @php $y = $top; @endphp
        @foreach(array_reverse($art['layers']) as $i => [$color, $pct])
            <path d="M20 {{ round($y, 1) }}q20 {{ $i % 2 ? 4 : -4 }} 40 0t40 0V110H20z" fill="{{ $color }}"/>
            @php $y += ($bottom - $top) * $pct / 100; @endphp
        @endforeach
        @unless(in_array($type, ['cup', 'shot']))
            <g fill="#fff" fill-opacity=".38"><rect x="44" y="42" width="13" height="13" rx="3" transform="rotate(-14 50 48)"/><rect x="61" y="50" width="12" height="12" rx="3" transform="rotate(18 67 56)"/></g>
            <path d="M45 36l5 60" stroke="#fff" stroke-opacity=".5" stroke-width="4" stroke-linecap="round"/>
        @endunless
    </g>
    <path d="{{ $path }}" fill="none" stroke="var(--art-line)" stroke-width="2.5" stroke-linejoin="round"/>
    @if($type === 'glass-lemon')
        <circle cx="37" cy="32" r="14" fill="#F9D648" stroke="#D99A12" stroke-width="2.5"/><path d="M37 22v20M27 32h20M30 25l14 14M44 25 30 39" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/>
    @endif
@elseif($type === 'burger')
    <ellipse cx="60" cy="100" rx="40" ry="5" fill="#0B382C" fill-opacity=".14"/>
    <path d="M24 82h72v6a10 10 0 0 1-10 10H34a10 10 0 0 1-10-10z" fill="#DE9A3E"/>
    <rect x="21" y="69" width="78" height="14" rx="7" fill="#5B2C17"/>
    <path d="M24 62h72l-14 8-8 8-9-8H24z" fill="#F8BE34"/>
    <rect x="25" y="56" width="70" height="8" rx="4" fill="#D6402B"/>
    <path d="M20 53c5-5 9 4 14 0s9 4 13 0 9 4 13 0 9 4 13 0 9 4 14 0 8 1 13 0v5H20z" fill="#5F9E45"/>
    <path d="M24 50c0-18 16-28 36-28s36 10 36 28z" fill="#E8A849"/>
    <g fill="#FFF1CF"><ellipse cx="46" cy="36" rx="3" ry="1.8" transform="rotate(-20 46 36)"/><ellipse cx="61" cy="30" rx="3" ry="1.8"/><ellipse cx="76" cy="37" rx="3" ry="1.8" transform="rotate(20 76 37)"/><ellipse cx="60" cy="42" rx="3" ry="1.8"/></g>
@elseif($type === 'sandwich')
    <ellipse cx="60" cy="98" rx="42" ry="5" fill="#0B382C" fill-opacity=".14"/>
    <path d="M18 80h84v8a7 7 0 0 1-7 7H25a7 7 0 0 1-7-7z" fill="#C98438"/><path d="M22 80h76v5H22z" fill="#F7DFB0"/>
    <path d="M17 73c6-5 9 4 15 0s9 4 14 0 9 4 14 0 9 4 14 0 9 4 14 0 9 3 15 0v8H17z" fill="#5F9E45"/>
    <rect x="21" y="64" width="78" height="10" rx="4" fill="#EFC38F"/><rect x="21" y="67" width="78" height="2.5" fill="#D79C62"/>
    <rect x="24" y="57" width="72" height="8" rx="3" fill="#D6402B"/><path d="M20 52h80l-10 7H30z" fill="#F8BE34"/>
    <path d="M18 52V38a9 9 0 0 1 9-9h66a9 9 0 0 1 9 9v14z" fill="#C98438"/><path d="M22 52V40a7 7 0 0 1 7-7h62a7 7 0 0 1 7 7v12z" fill="#F7DFB0"/>
    <path d="M60 12v22" stroke="var(--art-line)" stroke-width="3" stroke-linecap="round"/><circle cx="60" cy="13" r="5" fill="#5F9E45"/>
@elseif($type === 'croissant')
    <ellipse cx="60" cy="96" rx="44" ry="5" fill="#0B382C" fill-opacity=".14"/>
    <path d="M12 86c-4-28 16-54 48-54s52 26 48 54c-1 6-9 7-13 2-7-9-19-16-35-16s-28 7-35 16c-4 5-12 4-13-2z" fill="#D88D33"/>
    <path d="M37 37c6-3 14-5 23-5s17 2 23 5l-9 36c-4-1-9-1-14-1s-10 0-14 1z" fill="#EBAE57"/>
    <path d="M49 33c7-1 15-1 22 0l-4 39c-5-.4-9-.4-14 0z" fill="#F6CB7F"/>
    <g fill="none" stroke="#A9651C" stroke-width="2.5" stroke-linecap="round"><path d="M37 37l9 36M83 37l-9 36M22 52l12 26M98 52 86 78"/></g>
@elseif($type === 'muffin')
    <ellipse cx="60" cy="102" rx="28" ry="4" fill="#0B382C" fill-opacity=".14"/>
    <path d="M34 62h52l-7 36a4 4 0 0 1-4 3H45a4 4 0 0 1-4-3z" fill="#D6402B"/><path d="M45 64l4 36M55 64l2 37M65 64l-2 37M75 64l-4 36" stroke="#fff" stroke-opacity=".35" stroke-width="3"/>
    <path d="M28 62c-5-10 3-18 9-19 2-13 13-20 24-20s21 8 23 20c7 2 13 10 8 19-2 4-6 5-10 5H38c-4 0-8-1-10-5z" fill="#6A3519"/>
    <g fill="#2E1409"><circle cx="48" cy="42" r="3.5"/><circle cx="62" cy="33" r="3.5"/><circle cx="74" cy="45" r="3.5"/><circle cx="58" cy="53" r="3.5"/><circle cx="41" cy="56" r="3"/><circle cx="80" cy="57" r="3"/></g>
@elseif($type === 'tiramisu')
    <ellipse cx="60" cy="99" rx="46" ry="5" fill="#0B382C" fill-opacity=".14"/>
    <path d="M14 94h92c0 4-5 6-10 6H24c-5 0-10-2-10-6z" fill="#fff" stroke="var(--art-line)" stroke-width="2.5" stroke-linejoin="round"/>
    <rect x="28" y="80" width="64" height="14" fill="#B9762F"/><rect x="28" y="67" width="64" height="13" fill="#FFF3DC"/><rect x="28" y="55" width="64" height="12" fill="#B9762F"/><rect x="28" y="40" width="64" height="15" fill="#FFF3DC"/>
    <path d="M28 41v-4a5 5 0 0 1 5-5h54a5 5 0 0 1 5 5v4c-5 4-8-2-13 0s-8 3-13 0-8 3-13 0-8 2-12 0-8 3-13 0z" fill="#4B2413"/>
    <g fill="#7A4524"><circle cx="38" cy="86" r="2"/><circle cx="56" cy="88" r="2"/><circle cx="76" cy="85" r="2"/><circle cx="46" cy="61" r="2"/><circle cx="68" cy="60" r="2"/></g>
    <path d="M60 32c-1-8 4-13 12-14 1 8-4 13-12 14z" fill="#5F9E45"/>
@else
    <g class="steam" fill="none" stroke="currentColor" stroke-opacity=".4" stroke-width="3" stroke-linecap="round"><path d="M46 28c-5-6 5-9 0-16"/><path d="M60 24c-5-6 5-9 0-16"/><path d="M74 28c-5-6 5-9 0-16"/></g>
    <ellipse cx="60" cy="101" rx="30" ry="4" fill="#0B382C" fill-opacity=".14"/>
    @if($type === 'pasta')
        <path d="M22 62c2-18 18-28 38-28s36 10 38 28z" fill="#F3CB6B"/>
        <g fill="none" stroke="#D79F34" stroke-width="3" stroke-linecap="round"><path d="M30 58c4-14 20-20 32-14s8 16-2 15-8-10 2-10 22 4 26 10"/><path d="M40 60c2-8 8-10 12-8M72 42c8 2 14 8 17 15M46 40c4-2 8-3 13-3"/></g>
        <g fill="#C65A45"><rect x="42" y="42" width="10" height="7" rx="2" transform="rotate(-18 47 45)"/><rect x="70" y="50" width="10" height="7" rx="2" transform="rotate(14 75 53)"/></g><g fill="#5F9E45"><circle cx="60" cy="40" r="2.4"/><circle cx="82" cy="47" r="2.4"/><circle cx="36" cy="54" r="2.4"/></g>
    @else
        <path d="M24 62c2-18 17-28 36-28s34 10 36 28z" fill="#D9923B"/>
        <g fill="#F2C27A"><circle cx="36" cy="53" r="2.4"/><circle cx="44" cy="44" r="2.4"/><circle cx="80" cy="50" r="2.4"/><circle cx="87" cy="57" r="2.4"/><circle cx="52" cy="57" r="2.4"/><circle cx="73" cy="58" r="2.4"/></g>
        <path d="M46 40c4-8 26-10 31 0 4 8-6 13-16 13s-19-5-15-13z" fill="#fff"/><circle cx="62" cy="42" r="6.5" fill="#F8B62D"/>
        <g fill="#D6402B"><rect x="33" y="57" width="9" height="4" rx="2"/><rect x="80" y="43" width="9" height="4" rx="2" transform="rotate(35 84 45)"/></g><g fill="#5F9E45"><circle cx="40" cy="49" r="2.4"/><circle cx="84" cy="55" r="2.4"/></g>
    @endif
    <path d="M16 62h88c0 20-14 36-32 38H48C30 98 16 82 16 62z" fill="#fff" stroke="var(--art-line)" stroke-width="2.5" stroke-linejoin="round"/><path d="M22 72h76" stroke="var(--art-line)" stroke-width="3" stroke-dasharray="6 5"/>
@endif
</svg>
@endif
