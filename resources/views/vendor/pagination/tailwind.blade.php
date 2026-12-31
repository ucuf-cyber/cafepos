@if($paginator->hasPages())
<nav class="flex items-center justify-between gap-3" aria-label="Halaman">
    <p class="text-sm text-muted num">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</p>
    <div class="flex gap-2">
        <a @if(!$paginator->onFirstPage()) href="{{ $paginator->previousPageUrl() }}" @else aria-disabled="true" @endif class="btn-secondary btn-sm aria-disabled:opacity-40 aria-disabled:pointer-events-none"><x-icon name="chevron-left" />Sebelumnya</a>
        <a @if($paginator->hasMorePages()) href="{{ $paginator->nextPageUrl() }}" @else aria-disabled="true" @endif class="btn-secondary btn-sm aria-disabled:opacity-40 aria-disabled:pointer-events-none">Berikutnya<x-icon name="chevron-right" /></a>
    </div>
</nav>
@endif
