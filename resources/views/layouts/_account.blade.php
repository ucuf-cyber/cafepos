<div class="flex items-center gap-3 p-4 border-t border-white/10">
    <div class="w-10 h-10 rounded-full bg-white/10 grid place-items-center font-display font-bold text-accent shrink-0">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? '?', 0, 1)) }}</div>
    <div class="min-w-0 flex-1">
        <div class="text-sm font-semibold truncate">{{ auth()->user()->name ?? '' }}</div>
        <div class="text-xs text-white/60 truncate">{{ auth()->user()->email ?? '' }}</div>
    </div>
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button class="grid place-items-center w-11 h-11 rounded-xl text-white/75 hover:text-white hover:bg-white/10" aria-label="Keluar" title="Keluar" data-testid="logout-btn"><x-icon name="log-out" /></button>
    </form>
</div>
