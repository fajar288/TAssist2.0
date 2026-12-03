@props([
    'size' => 'md',
])

@php
    $boxClass = match ($size) {
        'lg' => 'w-14 h-14 rounded-2xl',
        'sm' => 'w-9 h-9 rounded-xl',
        default => 'w-10 h-10 rounded-xl',
    };
    $svgClass = match ($size) {
        'lg' => 'w-8 h-8',
        'sm' => 'w-5 h-5',
        default => 'w-6 h-6',
    };
@endphp

<div {{ $attributes->merge(['class' => "{$boxClass} flex items-center justify-center flex-shrink-0 bg-[#082E6B] border border-[#D4A64A]"]) }} aria-hidden="true">
    <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" viewBox="0 0 32 32" fill="none">
        {{-- Top academic cap bar in Academic Gold --}}
        <path d="M16 5L4 10.5L16 16L28 10.5L16 5Z" fill="#D4A64A" />
        {{-- Monogram T base in crisp white --}}
        <path d="M9 17.5H23V20.5H17.6V27H14.4V20.5H9V17.5Z" fill="#FFFFFF" />
        {{-- Tassel detail in Gold --}}
        <path d="M25.5 11.7V18.5" stroke="#D4A64A" stroke-width="1.8" stroke-linecap="round" />
        <circle cx="25.5" cy="19.5" r="1.4" fill="#D4A64A" />
    </svg>
</div>
