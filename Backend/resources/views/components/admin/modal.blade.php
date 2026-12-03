@props([
    'id',
    'title',
    'maxWidth' => 'max-w-2xl',
])

<div
    id="{{ $id }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    onclick="if (event.target === this) window.closeAdminModal('{{ $id }}')"
    class="tassist-modal hidden fixed inset-0 z-50 bg-[#091322]/70 flex items-center justify-center p-4 overflow-y-auto"
>
    <div class="w-full {{ $maxWidth }} rounded-3xl p-6 sm:p-8 border theme-panel max-h-[90vh] overflow-y-auto my-auto">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h2 id="{{ $id }}-title" class="theme-text-main text-lg sm:text-xl font-bold leading-snug">{{ $title }}</h2>

            <button
                type="button"
                onclick="window.closeAdminModal('{{ $id }}')"
                aria-label="Tutup dialog {{ $title }}"
                class="w-11 h-11 rounded-xl border theme-icon-button flex items-center justify-center flex-shrink-0"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{ $slot }}
    </div>
</div>
