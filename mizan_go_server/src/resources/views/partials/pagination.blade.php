@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 border-t border-line px-4 py-2.5" aria-label="Pagination">
        <p class="text-sm text-ink-muted">
            Showing <span class="font-semibold text-ink">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            of <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
        </p>
        <div class="flex items-center gap-1">
            <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" @disabled($paginator->onFirstPage())
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-line text-ink-muted hover:bg-canvas disabled:opacity-40" aria-label="Previous">
                <x-icon name="chevron-left" class="h-4 w-4" />
            </button>
            @foreach (range(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page)
                <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                        class="h-8 min-w-8 rounded-full px-2 text-sm font-semibold {{ $page === $paginator->currentPage() ? 'bg-navy text-white' : 'text-ink-muted hover:bg-canvas' }}">
                    {{ $page }}
                </button>
            @endforeach
            <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" @disabled(! $paginator->hasMorePages())
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-line text-ink-muted hover:bg-canvas disabled:opacity-40" aria-label="Next">
                <x-icon name="chevron-right" class="h-4 w-4" />
            </button>
        </div>
    </nav>
@endif
