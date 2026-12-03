@props([
    'paginator',
    'label' => 'data',
])

@if($paginator->total() > 0)
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 sm:px-5 py-4 theme-bg-variant border-t theme-border">
        <p class="text-xs sm:text-sm theme-text-muted">
            Menampilkan {{ $paginator->firstItem() ?? 0 }} sampai {{ $paginator->lastItem() ?? 0 }}
            dari {{ $paginator->total() }} {{ $label }}
        </p>

        @if($paginator->hasPages())
            <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-1.5">
                @if($paginator->onFirstPage())
                    <span aria-disabled="true" class="w-11 h-11 rounded-xl border theme-border theme-text-muted opacity-40 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" aria-label="Halaman sebelumnya" class="w-11 h-11 rounded-xl border theme-input-border theme-bg-surface theme-text-main hover:bg-[var(--color-primary-soft)] hover:text-[var(--color-primary)] flex items-center justify-center transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </a>
                @endif

                @foreach($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
                    <a href="{{ $url }}"
                       @if($page == $paginator->currentPage()) aria-current="page" @endif
                       class="min-w-[44px] h-11 px-3 rounded-xl text-sm flex items-center justify-center transition
                       {{ $page == $paginator->currentPage()
                           ? 'theme-primary-btn font-semibold'
                           : 'border theme-border theme-bg-surface theme-text-main hover:bg-[var(--color-primary-soft)] hover:text-[var(--color-primary)]' }}">
                        {{ $page }}
                    </a>
                @endforeach

                @if($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" aria-label="Halaman berikutnya" class="w-11 h-11 rounded-xl border theme-input-border theme-bg-surface theme-text-main hover:bg-[var(--color-primary-soft)] hover:text-[var(--color-primary)] flex items-center justify-center transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                @else
                    <span aria-disabled="true" class="w-11 h-11 rounded-xl border theme-border theme-text-muted opacity-40 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </span>
                @endif
            </nav>
        @endif
    </div>
@endif
