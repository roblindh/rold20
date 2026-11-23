@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="parchment-inset rounded-lg p-3 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
        {{-- Results Summary --}}
        <div class="text-stone-700 text-xs sm:text-sm font-medium">
            Showing
            @if ($paginator->firstItem())
                <span class="font-bold text-stone-900">{{ $paginator->firstItem() }}</span>
                to
                <span class="font-bold text-stone-900">{{ $paginator->lastItem() }}</span>
            @else
                <span class="font-bold text-stone-900">{{ $paginator->count() }}</span>
            @endif
            of
            <span class="font-bold text-stone-900">{{ $paginator->total() }}</span>
            results
        </div>

        {{-- Page Buttons Container --}}
        <div class="flex items-center gap-1 flex-wrap justify-center">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs sm:text-sm font-medium text-stone-400 bg-stone-100/70 border border-amber-900/15 rounded cursor-not-allowed whitespace-nowrap">
                    &larr; Prev
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs sm:text-sm font-semibold text-amber-950 bg-amber-50/80 border border-amber-900/25 rounded hover:bg-amber-800 hover:text-amber-50 hover:border-amber-900 transition whitespace-nowrap shadow-sm" aria-label="{{ __('pagination.previous') }}">
                    &larr; Prev
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <span aria-disabled="true" class="px-2 py-1.5 text-xs sm:text-sm text-stone-500 font-bold">
                        {{ $element }}
                    </span>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex items-center justify-center min-w-[34px] px-2.5 py-1.5 text-xs sm:text-sm font-bold text-amber-50 bg-amber-800 border border-amber-900 rounded shadow-sm">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="inline-flex items-center justify-center min-w-[34px] px-2.5 py-1.5 text-xs sm:text-sm font-semibold text-amber-950 bg-amber-50/80 border border-amber-900/25 rounded hover:bg-amber-800 hover:text-amber-50 hover:border-amber-900 transition shadow-sm" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs sm:text-sm font-semibold text-amber-950 bg-amber-50/80 border border-amber-900/25 rounded hover:bg-amber-800 hover:text-amber-50 hover:border-amber-900 transition whitespace-nowrap shadow-sm" aria-label="{{ __('pagination.next') }}">
                    Next &rarr;
                </a>
            @else
                <span aria-disabled="true" aria-label="{{ __('pagination.next') }}" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs sm:text-sm font-medium text-stone-400 bg-stone-100/70 border border-amber-900/15 rounded cursor-not-allowed whitespace-nowrap">
                    Next &rarr;
                </span>
            @endif
        </div>
    </nav>
@endif
