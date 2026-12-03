@props([
    'padding' => 'p-5 sm:p-6',
])

<div {{ $attributes->merge(['class' => "rounded-2xl border theme-card {$padding}"]) }}>
    {{ $slot }}
</div>
