@props([
    'action',
    'method' => 'GET',
])

<form method="{{ $method }}" action="{{ $action }}" {{ $attributes->merge(['class' => 'rounded-2xl border theme-card p-4 sm:p-5']) }}>
    <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3">
        {{ $slot }}
    </div>
</form>
