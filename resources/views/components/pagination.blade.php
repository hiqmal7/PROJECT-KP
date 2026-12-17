@props([
    'paginator' => null,
    'showInfo' => true,
])

@if ($paginator)
    <nav role="navigation" aria-label="Navigasi Halaman" class="no-print">
        {{-- Mobile: Previous/Next only --}}
        <div class="flex gap-2 items-center justify-between sm:hidden">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-ink-400 bg-surface border border-ink-200 cursor-not-allowed rounded-lg leading-5" aria-disabled="true">
                    <i data-lucide="chevron-left" class="h-4 w-4"></i>
                    <span>Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" data-page="{{ $paginator->currentPage() - 1 }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-ink-700 bg-surface border border-ink-300 rounded-lg leading-5 hover:bg-ink-50 hover:text-ink-900 hover:border-ink-400 focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-accent-500 active:bg-ink-100 transition-all duration-150 pagination-link" aria-label="Halaman sebelumnya">
                    <i data-lucide="chevron-left" class="h-4 w-4"></i>
                    <span>Sebelumnya</span>
                </a>
            @endif

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" data-page="{{ $paginator->currentPage() + 1 }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-ink-700 bg-surface border border-ink-300 rounded-lg leading-5 hover:bg-ink-50 hover:text-ink-900 hover:border-ink-400 focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-accent-500 active:bg-ink-100 transition-all duration-150 pagination-link" aria-label="Halaman selanjutnya">
                    <span>Selanjutnya</span>
                    <i data-lucide="chevron-right" class="h-4 w-4"></i>
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-ink-400 bg-surface border border-ink-200 cursor-not-allowed rounded-lg leading-5" aria-disabled="true">
                    <span>Selanjutnya</span>
                    <i data-lucide="chevron-right" class="h-4 w-4"></i>
                </span>
            @endif
        </div>

        {{-- Desktop: Info + Full Navigation --}}
        <div class="hidden sm:flex sm:flex-1 sm:flex-wrap sm:gap-3 sm:items-center {{ $showInfo ? 'sm:justify-between' : 'sm:justify-end' }}">
            {{-- Info --}}
            @if ($showInfo)
                <div class="flex items-center gap-2">
                    <p class="text-sm text-slate-500 leading-5">
                        Menampilkan
                        @if ($paginator->firstItem())
                            <span class="font-semibold text-ink-900">{{ $paginator->firstItem() }}</span>
                            sampai
                            <span class="font-semibold text-ink-900">{{ $paginator->lastItem() }}</span>
                        @else
                            <span class="font-semibold text-ink-900">{{ $paginator->count() }}</span>
                        @endif
                        dari
                        <span class="font-semibold text-ink-900">{{ $paginator->total() }}</span>
                        data
                    </p>
                </div>
            @endif
            {{-- Navigation --}}
            <div class="inline-flex items-center gap-1 rounded-lg border border-ink-200 bg-surface overflow-hidden shadow-sm">
                {{-- Previous Page --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Halaman sebelumnya" class="inline-flex items-center px-3 py-2 text-sm font-medium text-ink-400 cursor-not-allowed">
                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" data-page="{{ $paginator->currentPage() - 1 }}" class="inline-flex items-center px-3 py-2 text-sm font-medium text-ink-600 hover:text-ink-900 hover:bg-ink-50 focus:outline-none focus:bg-ink-50 pagination-link" aria-label="Halaman sebelumnya">
                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                    </a>
                @endif

                {{-- Page Numbers --}}
                @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="inline-flex items-center px-3 py-2 text-sm font-semibold text-white bg-accent-600 border border-accent-600">
                            {{ $page }}
                        </span>
                    @else
                        <a href="{{ $url }}" data-page="{{ $page }}" class="inline-flex items-center px-3 py-2 text-sm font-medium text-ink-600 hover:text-ink-900 hover:bg-ink-50 focus:outline-none focus:bg-ink-50 pagination-link" aria-label="Halaman {{ $page }}">
                            {{ $page }}
                        </a>
                    @endif
                @endforeach

                {{-- Next Page --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" data-page="{{ $paginator->currentPage() + 1 }}" class="inline-flex items-center px-3 py-2 text-sm font-medium text-ink-600 hover:text-ink-900 hover:bg-ink-50 focus:outline-none focus:bg-ink-50 pagination-link" aria-label="Halaman selanjutnya">
                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Halaman selanjutnya" class="inline-flex items-center px-3 py-2 text-sm font-medium text-ink-400 cursor-not-allowed">
                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif