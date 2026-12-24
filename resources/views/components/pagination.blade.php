@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="flex flex-col items-center justify-between gap-3 border-t border-border-subtle pt-5 sm:flex-row">
        <p class="text-xs text-ink-muted">
            {{ __('lakbay.pagination.showing', [
                'first' => $paginator->firstItem(),
                'last' => $paginator->lastItem(),
                'total' => $paginator->total(),
                'current' => $paginator->currentPage(),
                'total_pages' => $paginator->lastPage(),
            ]) }}
        </p>

        <div class="flex flex-wrap items-center justify-center gap-1 text-xs">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex min-h-10 items-center gap-1 rounded-md border border-border-subtle bg-canvas px-3 font-medium text-ink-muted/60">
                    <i class="ph ph-caret-left text-xs" aria-hidden="true"></i>
                    <span>{{ __('lakbay.pagination.previous') }}</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-10 items-center gap-1 rounded-md border border-border-strong bg-surface px-3 font-medium text-ink hover:border-forest hover:text-forest">
                    <i class="ph ph-caret-left text-xs" aria-hidden="true"></i>
                    <span>{{ __('lakbay.pagination.previous') }}</span>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-disabled="true" class="inline-flex min-h-10 min-w-9 items-center justify-center px-2 text-ink-muted">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-md bg-forest px-3 font-semibold text-white">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="hidden sm:inline-flex min-h-10 min-w-10 items-center justify-center rounded-md border border-border-subtle bg-surface px-3 font-medium text-ink hover:border-forest hover:text-forest" aria-label="{{ __('lakbay.pagination.go_to_page', ['page' => $page]) }}">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-10 items-center gap-1 rounded-md border border-border-strong bg-surface px-3 font-medium text-ink hover:border-forest hover:text-forest">
                    <span>{{ __('lakbay.pagination.next') }}</span>
                    <i class="ph ph-caret-right text-xs" aria-hidden="true"></i>
                </a>
            @else
                <span aria-disabled="true" class="inline-flex min-h-10 items-center gap-1 rounded-md border border-border-subtle bg-canvas px-3 font-medium text-ink-muted/60">
                    <span>{{ __('lakbay.pagination.next') }}</span>
                    <i class="ph ph-caret-right text-xs" aria-hidden="true"></i>
                </span>
            @endif
        </div>
    </nav>
@endif
