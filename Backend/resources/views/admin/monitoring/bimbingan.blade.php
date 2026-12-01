@extends('layout.admin')

@section('title', 'Monitoring Bimbingan - TAssist Admin')
@section('page-title', 'Monitoring Bimbingan')
@section('page-subtitle', 'Pantau status bimbingan tugas akhir dan capaian progres mahasiswa')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('admin.monitoring.bimbingan') }}" class="flex flex-wrap items-center gap-3">
        <select name="status" onchange="this.form.submit()" class="min-w-[180px] px-4 py-3 rounded-2xl border theme-input text-sm outline-none">
            <option value="">Semua Status</option>
            <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
            <option value="dibatalkan" {{ request('status') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
        </select>

        @if(request('status'))
            <a href="{{ route('admin.monitoring.bimbingan') }}" class="px-4 py-3 rounded-2xl border theme-border text-sm theme-text-muted hover:bg-[var(--color-hover)] transition">
                Reset Filter
            </a>
        @endif
    </form>

    <div class="rounded-[24px] overflow-hidden border theme-border theme-card">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="theme-bg-card border-b theme-border">
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Mahasiswa</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Dosen Pembimbing</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Tanggal Mulai</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Progres Terkini</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border-soft">
                    @forelse($bimbingan as $b)
                        @php
                            $badgeClass = match($b->status_bimbingan) {
                                'selesai'    => 'bg-[var(--color-primary-soft)] text-[var(--color-accent)]',
                                'dibatalkan' => 'bg-[var(--color-error-bg)] text-[var(--color-error-text)]',
                                default      => 'bg-[var(--color-success-bg)] text-[var(--color-success-text)]',
                            };
                            $pct = min(100, max(0, (float) ($b->progresAktif?->persentase ?? 0)));
                        @endphp
                        <tr class="hover:bg-[var(--color-hover)] transition">
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold theme-text-main">{{ $b->mahasiswa?->user?->nama ?? '-' }}</p>
                                <p class="text-xs theme-text-muted">{{ $b->mahasiswa?->nim ?? '-' }} &bull; {{ $b->mahasiswa?->prodi ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-sm font-medium theme-text-main">{{ $b->dosen?->user?->nama ?? '-' }}</p>
                                <p class="text-xs theme-text-muted">{{ $b->dosen?->nid ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm theme-text-muted whitespace-nowrap">
                                {{ $b->tanggal_mulai?->format('d M Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-4 min-w-[180px]">
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="theme-text-muted">{{ $b->progresAktif?->status_progress ?? 'Belum ada progres' }}</span>
                                    <span class="font-semibold theme-text-main">{{ number_format($pct, 0) }}%</span>
                                </div>
                                <div class="h-2 rounded-full overflow-hidden bg-[var(--color-border-soft)]">
                                    <div class="h-full rounded-full bg-[var(--color-primary)]" style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold capitalize {{ $badgeClass }}">
                                    {{ $b->status_bimbingan }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm theme-text-muted">
                                Belum ada data bimbingan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($bimbingan->hasPages())
            <div class="px-5 py-4 border-t theme-border">
                {{ $bimbingan->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
