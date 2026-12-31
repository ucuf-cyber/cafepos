<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :scripts="array_filter(explode(',', trim($__env->yieldPushContent('modules'))))" />
    @stack('head')
</head>
<body>
<div x-data="{ nav: false }" @keydown.escape.window="nav = false" class="flex min-h-screen">
    <aside class="no-print hidden lg:flex flex-col w-60 shrink-0 h-screen sticky top-0 bg-side text-white">
        <div class="px-5 py-5"><x-logo class="text-xl" /></div>
        <nav class="flex-1 px-3 py-2 space-y-1 overflow-y-auto" aria-label="Navigasi utama">@include('layouts._sidebar')</nav>
        @include('layouts._account')
    </aside>

    <div x-show="nav" x-cloak class="lg:hidden fixed inset-0 z-50">
        <div x-show="nav" x-transition.opacity.duration.200ms class="absolute inset-0 bg-black/60" @click="nav = false"></div>
        <aside x-show="nav" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="-translate-x-full" x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="-translate-x-full"
            class="relative flex flex-col h-full w-72 max-w-[85vw] bg-side text-white">
            <div class="px-5 py-4 flex justify-between items-center">
                <x-logo class="text-xl" />
                <button @click="nav = false" class="grid place-items-center w-11 h-11 rounded-xl hover:bg-white/10" aria-label="Tutup menu"><x-icon name="x" /></button>
            </div>
            <nav class="flex-1 px-3 py-2 space-y-1 overflow-y-auto" aria-label="Navigasi utama">@include('layouts._sidebar')</nav>
            @include('layouts._account')
        </aside>
    </div>

    <main class="flex-1 flex flex-col min-w-0">
        <header class="no-print sticky top-0 z-30 bg-bg/95 backdrop-blur-sm border-b border-line">
            <div class="flex items-center gap-2 px-4 md:px-8 min-h-[72px]">
                <button class="lg:hidden btn-icon btn-ghost -ml-2" @click="nav = true" aria-label="Buka menu" data-testid="menu-toggle"><x-icon name="menu" class="!w-6 !h-6" /></button>
                <div class="min-w-0 flex-1 py-3">
                    <h1 class="text-xl md:text-2xl font-bold truncate">@yield('header', 'Dashboard')</h1>
                    @hasSection('subheader')<p class="text-sm text-muted truncate hidden sm:block">@yield('subheader')</p>@endif
                </div>
                @if(in_array(auth()->user()->role ?? '', ['kasir', 'admin']))
                <div x-data="notifBell('{{ route('notifications.index') }}', '{{ route('notifications.read') }}')" class="relative" @click.outside="open = false" @keydown.escape="open = false">
                    <button type="button" @click="toggle()" class="btn-icon btn-ghost relative" :class="ringing && 'is-ringing'" :aria-expanded="open" aria-label="Notifikasi" data-testid="notif-bell">
                        <x-icon name="bell" class="!w-[22px] !h-[22px]" />
                        <span x-show="unread" x-cloak x-text="unread > 9 ? '9+' : unread" class="pop absolute top-1 right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-bad text-surface text-[11px] font-bold grid place-items-center"></span>
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right class="card absolute right-0 mt-2 w-[min(22rem,calc(100vw-2rem))] shadow-xl overflow-hidden">
                        <div class="px-4 py-3 font-semibold border-b border-line">Notifikasi</div>
                        <div class="max-h-96 overflow-y-auto divide-y divide-line">
                            <template hidden x-for="n in items" :key="n.id">
                                <a :href="n.url" class="block px-4 py-3 hover:bg-sunken" :class="!n.is_read && 'bg-brand-soft/50'">
                                    <div class="text-sm font-semibold" x-text="n.title"></div>
                                    <div class="text-sm text-muted" x-text="n.message"></div>
                                    <div class="text-xs text-muted mt-1" x-text="n.time"></div>
                                </a>
                            </template>
                            <div x-show="!items.length" class="px-4 py-8 text-center text-sm text-muted">Belum ada notifikasi</div>
                        </div>
                    </div>
                </div>
                @endif
                <x-theme-toggle class="btn-icon btn-ghost -mr-2" />
            </div>
        </header>
        <div class="flex-1 w-full max-w-[1440px] px-4 md:px-8 py-6">
            @if($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-bad-soft text-bad flex gap-3" role="alert">
                <x-icon name="circle-alert" class="mt-0.5" />
                <div class="text-sm font-medium">@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
            </div>
            @endif
            @yield('content')
        </div>
    </main>
</div>

<dialog id="confirm-dialog" class="card p-6 w-[min(26rem,calc(100vw-2rem))] text-ink" aria-labelledby="confirm-text">
    <div class="flex gap-4">
        <div class="grid place-items-center w-11 h-11 rounded-full bg-bad-soft text-bad shrink-0"><x-icon name="triangle-alert" /></div>
        <p id="confirm-text" data-text class="font-medium pt-2.5"></p>
    </div>
    <div class="flex justify-end gap-2 mt-6">
        <button type="button" class="btn-secondary" onclick="this.closest('dialog').close()">Batal</button>
        <button type="button" class="btn bg-bad text-surface hover:opacity-90" data-yes><span>Hapus</span></button>
    </div>
</dialog>
@include('layouts._flash')
@stack('scripts')
</body>
</html>
