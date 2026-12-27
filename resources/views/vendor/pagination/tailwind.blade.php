@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex items-center justify-between">
        <div class="flex flex-1 justify-between sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="relative inline-flex items-center rounded-lg border border-border-subtle bg-white px-4 py-2 text-sm font-medium leading-5 text-slate-400 cursor-default">
                    &laquo; Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="relative inline-flex items-center rounded-lg border border-border-subtle bg-white px-4 py-2 text-sm font-medium leading-5 text-ink-primary transition hover:bg-surface-canvas focus:outline-none focus:ring-2 focus:ring-brand-primary">
                    &laquo; Sebelumnya
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="relative ml-3 inline-flex items-center rounded-lg border border-border-subtle bg-white px-4 py-2 text-sm font-medium leading-5 text-ink-primary transition hover:bg-surface-canvas focus:outline-none focus:ring-2 focus:ring-brand-primary">
                    Berikutnya &raquo;
                </a>
            @else
                <span class="relative ml-3 inline-flex items-center rounded-lg border border-border-subtle bg-white px-4 py-2 text-sm font-medium leading-5 text-slate-400 cursor-default">
                    Berikutnya &raquo;
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs leading-5 text-ink-secondary tabular-nums">
                    Menampilkan
                    @if ($paginator->firstItem())
                        <span class="font-semibold text-ink-primary">{{ $paginator->firstItem() }}</span>
                        sampai
                        <span class="font-semibold text-ink-primary">{{ $paginator->lastItem() }}</span>
                    @else
                        {{ $paginator->count() }}
                    @endif
                    dari
                    <span class="font-semibold text-ink-primary">{{ $paginator->total() }}</span>
                    hasil
                </p>
            </div>

            <div>
                <span class="relative z-0 inline-flex rounded-lg shadow-xs rtl:flex-row-reverse">
                    {{-- Previous Page Link --}}
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="Halaman sebelumnya">
                            <span class="relative inline-flex items-center rounded-l-lg border border-border-subtle bg-white px-2 py-2 text-sm font-medium leading-5 text-slate-300 cursor-default" aria-hidden="true">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="relative inline-flex items-center rounded-l-lg border border-border-subtle bg-white px-2 py-2 text-sm font-medium leading-5 text-ink-secondary transition hover:bg-surface-canvas hover:text-ink-primary focus:z-10 focus:outline-none focus:ring-2 focus:ring-brand-primary" aria-label="Halaman sebelumnya">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @endif

                    {{-- Pagination Elements --}}
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true">
                                <span class="relative -ml-px inline-flex items-center border border-border-subtle bg-white px-3.5 py-2 text-xs font-medium leading-4 text-ink-secondary cursor-default">{{ $element }}</span>
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page">
                                        <span class="relative -ml-px inline-flex items-center border border-brand-primary bg-brand-mint/70 px-3.5 py-2 text-xs font-bold leading-4 text-brand-dark cursor-default tabular-nums">{{ $page }}</span>
                                    </span>
                                @else
                                    <a href="{{ $url }}" class="relative -ml-px inline-flex items-center border border-border-subtle bg-white px-3.5 py-2 text-xs font-medium leading-4 text-ink-primary transition hover:bg-surface-canvas focus:z-10 focus:outline-none focus:ring-2 focus:ring-brand-primary tabular-nums" aria-label="Ke halaman {{ $page }}">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="relative -ml-px inline-flex items-center rounded-r-lg border border-border-subtle bg-white px-2 py-2 text-sm font-medium leading-5 text-ink-secondary transition hover:bg-surface-canvas hover:text-ink-primary focus:z-10 focus:outline-none focus:ring-2 focus:ring-brand-primary" aria-label="Halaman berikutnya">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="Halaman berikutnya">
                            <span class="relative -ml-px inline-flex items-center rounded-r-lg border border-border-subtle bg-white px-2 py-2 text-sm font-medium leading-5 text-slate-300 cursor-default" aria-hidden="true">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
