@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-4 border-t border-line px-5 py-3">
        <p class="text-xs text-muted">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
        </p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn btn-ghost btn-icon btn-sm opacity-40"><i data-lucide="chevron-left"></i></span>
            @else
                <a data-live href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-ghost btn-icon btn-sm" aria-label="Sebelumnya"><i data-lucide="chevron-left"></i></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-1 text-xs text-muted">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="grid size-8 place-items-center rounded-lg bg-brand text-xs font-medium text-white">{{ $page }}</span>
                        @else
                            <a data-live href="{{ $url }}" class="grid size-8 place-items-center rounded-lg text-xs text-neutral-600 hover:bg-neutral-100">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a data-live href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-ghost btn-icon btn-sm" aria-label="Berikutnya"><i data-lucide="chevron-right"></i></a>
            @else
                <span class="btn btn-ghost btn-icon btn-sm opacity-40"><i data-lucide="chevron-right"></i></span>
            @endif
        </div>
    </nav>
@endif
