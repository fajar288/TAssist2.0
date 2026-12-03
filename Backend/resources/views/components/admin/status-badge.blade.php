@props([
    'status' => '',
    'variant' => null,
    'label' => null,
])

@php
    $normalized = strtolower(str_replace([' ', '-'], '_', trim((string) $status)));

    $resolvedVariant = $variant ?? match ($normalized) {
        'aktif', 'aman', 'safe', 'resolved', 'diterima', 'disetujui', 'dikonfirmasi', 'selesai', 'published', 'tersedia', 'on_track', 'berlangsung' => 'success',
        'menunggu', 'pending', 'perlu_perhatian', 'attention', 'open', 'draft', 'waspada' => 'warning',
        'nonaktif', 'berisiko', 'at_risk', 'ditolak', 'declined', 'dibatalkan', 'perlu_revisi', 'terlambat', 'penuh' => 'danger',
        'revised', 'terjadwal', 'belum_ada' => 'info',
        'gold', 'unggulan' => 'gold',
        default => 'neutral',
    };

    $badgeClass = match ($resolvedVariant) {
        'success' => 'theme-badge-success',
        'warning' => 'theme-badge-warning',
        'danger'  => 'theme-badge-danger',
        'info'    => 'theme-badge-info',
        'gold'    => 'theme-badge-gold',
        default   => 'theme-badge-neutral',
    };

    $displayLabel = $label ?? ($status !== '' ? ucwords(str_replace('_', ' ', (string) $status)) : '-');
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold whitespace-nowrap {$badgeClass}"]) }}>
    {{ $displayLabel }}
</span>
