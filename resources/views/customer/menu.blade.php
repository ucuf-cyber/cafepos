@extends('layouts.customer')
@section('title', 'Menu Meja ' . $table->table_number)
@push('modules', 'resources/js/pages/customer.js')
@section('content')
@php
    $labelStyle = ['baru' => ['sparkles', 'Baru', 'bg-info-soft text-info'], 'favorit' => ['star', 'Favorit', 'bg-accent text-accent-on'], 'pedas' => ['flame', 'Pedas', 'bg-bad-soft text-bad']];
    $payLabel = ['cash' => ['banknote', 'Cash'], 'transfer' => ['landmark', 'Transfer'], 'qris' => ['qr-code', 'QRIS']];
@endphp
<div x-data="customerMenu({{ Js::from(['token' => $table->qr_token, 'menus' => (object) $menuData, 'methods' => $methods]) }})" class="min-h-screen pb-32">
    <header class="tegel text-white pt-5 pb-14">
        <div class="max-w-6xl mx-auto px-4">
            <div class="flex items-center justify-between">
                <x-logo class="text-lg" />
                <x-theme-toggle class="grid place-items-center w-11 h-11 rounded-xl bg-white/10 hover:bg-white/20" />
            </div>
            <h1 class="text-4xl font-bold mt-5">Meja {{ $table->table_number }}</h1>
            <p class="text-white/75 mt-1">Pilih menu, pesan dari sini, kami antar ke meja.</p>
        </div>
    </header>

    <div class="max-w-6xl mx-auto px-4">
        <div class="relative -mt-7">
            <x-icon name="search" class="absolute left-4 top-[17px] text-muted pointer-events-none" />
            <input type="search" x-model="search" placeholder="Cari kopi, dessert, makanan" aria-label="Cari menu" class="input !min-h-[54px] !pl-12 !rounded-2xl shadow-lg shadow-black/5" data-testid="search-input">
        </div>

        @if($errors->any())
        <div class="mt-4 p-4 rounded-xl bg-bad-soft text-bad font-medium text-sm flex gap-3" role="alert"><x-icon name="circle-alert" /><div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
        @endif

        <a x-show="activeOrder" x-cloak :href="activeOrder?.url" class="mt-4 flex items-center gap-3 p-3.5 rounded-xl bg-brand-soft text-ink font-medium">
            <x-icon name="chef-hat" class="text-brand" /><span class="flex-1">Pesanan <b x-text="activeOrder?.number"></b> masih berjalan</span>
            <span class="flex items-center gap-1 font-semibold text-brand">Lacak<x-icon name="chevron-right" /></span>
        </a>
    </div>

    <div class="sticky top-0 z-20 bg-bg/95 backdrop-blur-sm mt-3">
        <div class="max-w-6xl mx-auto px-4 py-3 flex gap-2 overflow-x-auto no-scrollbar" role="group" aria-label="Kategori">
            <button @click="cat = null" :aria-pressed="cat === null" class="chip" data-testid="cat-all"><x-icon name="utensils" />Semua</button>
            @foreach($categories as $c)
            <button @click="cat = {{ $c->id }}" :aria-pressed="cat === {{ $c->id }}" class="chip" data-testid="cat-{{ $c->id }}"><x-cat-icon :icon="$c->icon" />{{ $c->name }}</button>
            @endforeach
        </div>
    </div>

    <div class="max-w-6xl mx-auto px-4 mt-1 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-4 rise">
        @foreach($menus as $m)
        @php $habis = !$m->is_available || $m->stock_qty <= 0; $photo = $m->images->first()?->path; @endphp
        <article class="menu-card card overflow-hidden flex flex-col relative" style="--i: {{ $loop->index }}" x-show="match({{ $m->id }})" data-testid="menu-card-{{ $m->id }}">
            <button type="button" @click="open({{ $m->id }})" @disabled($habis) class="text-left flex-1 flex flex-col">
                <span class="relative block w-full aspect-[5/4] overflow-hidden {{ $photo ? 'bg-sunken' : \App\Support\MenuArt::tint($m->name, $m->category->icon ?? null) }} {{ $habis ? 'grayscale opacity-50' : '' }}">
                    @if($photo)
                        <img src="{{ asset('storage/' . $photo) }}" alt="" loading="lazy" class="art w-full h-full object-cover">
                    @else
                        <span class="absolute inset-0 grid place-items-center"><x-menu-art :name="$m->name" :icon="$m->category->icon ?? null" class="h-[86%]" /></span>
                    @endif
                </span>
                <span class="flex flex-col flex-1 px-3.5 pt-3">
                    <span class="font-semibold leading-snug">{{ $m->name }}</span>
                    <span class="text-[13px] leading-snug text-muted line-clamp-2 mt-1">{{ $m->description }}</span>
                    @if(!$habis && $m->stock_qty <= $m->stock_alert_min)<span class="text-[13px] font-semibold text-warn mt-1.5">Sisa {{ $m->stock_qty }}</span>@endif
                </span>
            </button>
            <div class="absolute top-2 left-2 flex flex-wrap gap-1 pointer-events-none">
                @if($habis)<span class="badge bg-bad text-surface"><x-icon name="ban" />Habis</span>
                @else
                    @foreach((array) $m->labels as $lab)
                        @isset($labelStyle[$lab])<span class="badge {{ $labelStyle[$lab][2] }}"><x-icon :name="$labelStyle[$lab][0]" />{{ $labelStyle[$lab][1] }}</span>@endisset
                    @endforeach
                @endif
            </div>
            <div class="flex items-center justify-between gap-1 pl-3.5 pr-2 pb-2 pt-1.5 min-h-[56px]">
                <span class="font-bold num whitespace-nowrap">{{ number_format((float) $m->price, 0, ',', '.') }}</span>
                @unless($habis)
                <div class="flex items-center">
                    <template x-if="qtyOf({{ $m->id }}) > 0">
                        <div class="flex items-center">
                            <button type="button" @click="decById({{ $m->id }})" class="grid place-items-center w-9 h-11 rounded-xl hover:bg-sunken" aria-label="Kurangi {{ $m->name }}"><x-icon name="minus" /></button>
                            <span class="pop w-5 text-center font-bold num" x-text="qtyOf({{ $m->id }})"></span>
                        </div>
                    </template>
                    <button type="button" @click="quickAdd({{ $m->id }}, $event)" class="btn-icon btn-primary !w-10 !min-h-[40px]" aria-label="Tambah {{ $m->name }}" data-testid="add-btn-{{ $m->id }}"><x-icon name="plus" /></button>
                </div>
                @endunless
            </div>
        </article>
        @endforeach
    </div>
    <div x-show="visibleCount === 0" x-cloak><x-empty icon="search">Tidak ada menu yang cocok. <button @click="search = ''; cat = null" class="font-semibold text-brand underline underline-offset-4">Tampilkan semua</button></x-empty></div>

    {{-- Bar keranjang --}}
    <div x-show="items.length && !showCart && !detail" x-cloak x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-28" x-transition:leave="transition duration-200" x-transition:leave-end="translate-y-28" class="fixed bottom-4 inset-x-4 z-30">
        <button type="button" @click="showCart = true" :class="bump && 'bump'" @animationend="bump = false" class="w-full max-w-lg mx-auto flex items-center gap-3 rounded-2xl bg-brand text-brand-on pl-4 pr-3 py-3 shadow-xl shadow-black/20" data-testid="cart-bar">
            <x-icon name="shopping-bag" class="!w-6 !h-6" />
            <span class="flex-1 text-left"><span class="block text-sm opacity-80"><span x-text="totalQty"></span> item</span><span class="block font-bold text-lg leading-tight" x-text="rupiah(total)"></span></span>
            <span class="flex items-center gap-1.5 rounded-xl bg-accent text-accent-on font-semibold px-4 h-11">Lihat pesanan<x-icon name="arrow-right" /></span>
        </button>
    </div>

    {{-- Detail menu --}}
    <div x-show="detail" x-cloak class="fixed inset-0 z-40 flex items-end md:items-center justify-center" role="dialog" aria-modal="true" aria-label="Detail menu" @keydown.escape.window="detail = null">
        <div x-show="detail" x-transition.opacity.duration.200ms class="absolute inset-0 bg-black/60" @click="detail = null"></div>
        <div x-show="detail" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full md:translate-y-8 md:opacity-0" x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="translate-y-full md:translate-y-8 md:opacity-0" class="relative bg-surface w-full md:max-w-md rounded-t-3xl md:rounded-3xl max-h-[92vh] flex flex-col overflow-hidden">
            <button @click="detail = null" class="absolute right-3 top-3 z-10 grid place-items-center w-11 h-11 rounded-full bg-surface text-ink shadow" aria-label="Tutup"><x-icon name="x" /></button>
            <template x-if="detail">
                <div class="overflow-y-auto">
                    <div class="relative h-56" :class="detail.photos.length ? 'bg-sunken' : detail.tint">
                        <template x-if="detail.photos.length"><img :src="detail.photos[detail.photo]" :alt="detail.name" class="w-full h-full object-cover"></template>
                        <template x-if="!detail.photos.length"><div class="absolute inset-0 grid place-items-center [&_.art]:h-52" x-html="document.querySelector(`[data-testid=menu-card-${detail.id}] .art`)?.outerHTML"></div></template>
                        <div x-show="detail.photos.length > 1" class="absolute bottom-2 inset-x-0 flex justify-center gap-1">
                            <template x-for="(p, i) in detail.photos" :key="i"><button @click="detail.photo = i" class="grid place-items-center w-8 h-8" :aria-label="'Foto ' + (i + 1)"><span class="w-2.5 h-2.5 rounded-full border border-black/20" :class="detail.photo === i ? 'bg-accent' : 'bg-white'"></span></button></template>
                        </div>
                    </div>
                    <div class="p-5 space-y-5">
                        <div>
                            <h2 class="text-2xl font-bold" x-text="detail.name"></h2>
                            <p class="text-muted mt-1" x-text="detail.description"></p>
                            <p class="font-bold text-lg mt-2" x-text="rupiah(detail.price)"></p>
                        </div>
                        <template x-for="g in detail.variants" :key="g.name">
                            <div>
                                <div class="label" x-text="g.name"></div>
                                <div class="flex flex-wrap gap-2"><template x-for="o in g.options" :key="o"><button type="button" class="chip" :aria-pressed="detail.variant[g.name] === o" @click="detail.variant[g.name] = o" x-text="o"></button></template></div>
                            </div>
                        </template>
                        <div><label class="label" for="item-note">Catatan untuk menu ini</label><input id="item-note" x-model="detail.note" maxlength="200" class="input" placeholder="Misal: gula sedikit"></div>
                    </div>
                </div>
            </template>
            <div class="flex items-center gap-3 p-4 border-t border-line">
                <div class="flex items-center rounded-xl bg-sunken">
                    <button type="button" @click="detail.qty = Math.max(1, detail.qty - 1)" class="grid place-items-center w-11 h-11" aria-label="Kurangi jumlah"><x-icon name="minus" /></button>
                    <span class="w-7 text-center font-bold num" x-text="detail?.qty"></span>
                    <button type="button" @click="detail.qty < left(detail.id) ? detail.qty++ : toast('Stok tidak cukup', 'error')" class="grid place-items-center w-11 h-11" aria-label="Tambah jumlah"><x-icon name="plus" /></button>
                </div>
                <button type="button" @click="addDetail($event)" class="btn-primary flex-1" data-testid="add-detail">Tambah <span x-text="detail && rupiah(detail.price * detail.qty)"></span></button>
            </div>
        </div>
    </div>

    {{-- Keranjang --}}
    <div x-show="showCart" x-cloak class="fixed inset-0 z-40 flex items-end md:items-center justify-center" role="dialog" aria-modal="true" aria-label="Pesanan Anda" @keydown.escape.window="showCart = false">
        <div x-show="showCart" x-transition.opacity.duration.200ms class="absolute inset-0 bg-black/60" @click="showCart = false"></div>
        <div x-show="showCart" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full md:translate-y-8 md:opacity-0" x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="translate-y-full md:translate-y-8 md:opacity-0" class="relative bg-surface w-full md:max-w-lg rounded-t-3xl md:rounded-3xl max-h-[92vh] flex flex-col">
            <div class="flex items-center justify-between pl-5 pr-3 py-3 border-b border-line">
                <h2 class="text-xl font-bold">Pesanan Meja {{ $table->table_number }}</h2>
                <button @click="showCart = false" class="btn-icon btn-ghost" aria-label="Tutup"><x-icon name="x" /></button>
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-6">
                <div class="divide-y divide-line -my-3">
                    <template hidden x-for="(it, idx) in items" :key="it.id + JSON.stringify(it.variant) + it.note">
                        <div class="flex items-center gap-3 py-3">
                            <div class="flex-1 min-w-0">
                                <div class="font-semibold" x-text="it.name"></div>
                                <div class="text-sm text-muted" x-show="variantText(it.variant)" x-text="variantText(it.variant)"></div>
                                <div class="text-sm text-muted italic" x-show="it.note" x-text="it.note"></div>
                                <div class="text-sm font-semibold num mt-0.5" x-text="rupiah(it.price * it.qty)"></div>
                            </div>
                            <div class="flex items-center rounded-xl bg-sunken">
                                <button type="button" @click="dec(idx)" class="grid place-items-center w-11 h-11" :aria-label="'Kurangi ' + it.name"><span x-show="it.qty > 1"><x-icon name="minus" /></span><span x-show="it.qty === 1" class="text-bad"><x-icon name="trash-2" /></span></button>
                                <span class="w-6 text-center font-bold num" x-text="it.qty"></span>
                                <button type="button" @click="inc(idx)" class="grid place-items-center w-11 h-11" :aria-label="'Tambah ' + it.name"><x-icon name="plus" /></button>
                            </div>
                        </div>
                    </template>
                </div>
                <div><label class="label" for="order-note">Catatan pesanan</label><textarea id="order-note" x-model="notes" rows="2" maxlength="1000" class="input resize-none" placeholder="Misal: makanan dan minuman diantar bersamaan"></textarea></div>
                <div>
                    <div class="label">Bayar dengan</div>
                    @if($methods)
                    <div class="grid grid-cols-{{ count($methods) }} gap-2">
                        @foreach($methods as $pm)
                        <button type="button" @click="method = '{{ $pm }}'" :aria-pressed="method === '{{ $pm }}'" class="relative flex flex-col items-center gap-1.5 rounded-xl border-2 border-line py-3.5 font-semibold text-sm aria-pressed:border-brand aria-pressed:bg-brand-soft transition-colors" data-testid="pay-{{ $pm }}">
                            <x-icon :name="$payLabel[$pm][0]" class="!w-7 !h-7" style="stroke-width:1.6" />{{ $payLabel[$pm][1] }}
                            <span x-show="method === '{{ $pm }}'" class="pop absolute top-1.5 right-1.5 text-brand"><x-icon name="circle-check" /></span>
                        </button>
                        @endforeach
                    </div>
                    <p class="hint" x-show="method" x-text="{cash: 'Kasir akan datang ke meja Anda.', transfer: 'Nomor rekening tampil setelah pesanan dikirim.', qris: 'Kode QRIS tampil setelah pesanan dikirim.'}[method]"></p>
                    @else
                    <p class="text-sm text-bad font-medium">Belum ada metode pembayaran yang aktif. Silakan pesan lewat kasir.</p>
                    @endif
                </div>
            </div>
            <form method="POST" action="{{ route('customer.order', $table->qr_token) }}" @submit="sending = true" class="p-5 border-t border-line">
                @csrf
                <input type="hidden" name="payment_method" :value="method">
                <input type="hidden" name="notes" :value="notes">
                <template x-for="(it, idx) in items" :key="idx">
                    <div>
                        <input type="hidden" :name="`items[${idx}][menu_item_id]`" :value="it.id">
                        <input type="hidden" :name="`items[${idx}][quantity]`" :value="it.qty">
                        <input type="hidden" :name="`items[${idx}][notes]`" :value="it.note">
                        <template x-for="[k, v] in Object.entries(it.variant || {})" :key="k"><input type="hidden" :name="`items[${idx}][variant][${k}]`" :value="v"></template>
                    </div>
                </template>
                <div class="flex justify-between items-baseline mb-3"><span class="text-muted">Total</span><span class="font-bold text-2xl" x-text="rupiah(total)"></span></div>
                <button type="submit" :disabled="!method || !items.length || sending" class="btn-primary w-full !min-h-[52px] text-base" data-testid="submit-order">
                    <span x-show="sending"><x-icon name="loader-circle" /></span><span x-text="sending ? 'Mengirim' : method ? 'Kirim pesanan' : 'Pilih cara bayar dulu'"></span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
