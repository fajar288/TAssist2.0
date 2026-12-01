@extends('layout.admin')

@section('title', 'Monitoring Progres - TAssist Admin')
@section('page-title', 'Monitoring Progres TA')
@section('page-subtitle', 'Pantau persentase progres dan kelengkapan checklist mahasiswa')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('admin.monitoring.progres') }}" class="flex flex-wrap items-center gap-3">
        <select name="status_progress" onchange="this.form.submit()" class="min-w-[180px] px-4 py-3 rounded-2xl border theme-input text-sm outline-none">
            <option value="">Semua Status</option>
            <option value="on_track" {{ request('status_progress') === 'on_track' ? 'selected' : '' }}>On Track</option>
            <option value="perlu_perhatian" {{ request('status_progress') === 'perlu_perhatian' ? 'selected' : '' }}>Perlu Perhatian</option>
            <option value="terlambat" {{ request('status_progress') === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
        </select>

        @if(request('status_progress'))
            <a href="{{ route('admin.monitoring.progres') }}" class="px-4 py-3 rounded-2xl border theme-border text-sm theme-text-muted hover:bg-[var(--color-hover)] transition">
                Reset Filter
            </a>
        @endif
    </form>

    <div class="rounded-[24px] overflow-hidden border theme-border theme-card">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="theme-bg-card border-b theme-border">
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Mahasiswa &amp; Dosen</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Progres</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Checklist</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Status</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Catatan</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Terakhir Diperbarui</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border-soft">
                    @forelse($progres as $p)
                        @php
                            $pct = min(100, max(0, (float) ($p->persentase ?? 0)));
                            $totalChecklist = $p->checklistProgress->count();
                            $doneChecklist = $p->checklistProgress->where('is_selesai', true)->count();
                            $badgeClass = match($p->status_progress) {
                                'terlambat'       => 'bg-[var(--color-error-bg)] text-[var(--color-error-text)]',
                                'perlu_perhatian' => 'bg-[rgba(255,185,0,0.15)] text-[#FFB900]',
                                default           => 'bg-[var(--color-success-bg)] text-[var(--color-success-text)]',
                            };
                        @endphp
                        <tr class="hover:bg-[var(--color-hover)] transition">
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold theme-text-main">{{ $p->bimbingan?->mahasiswa?->user?->nama ?? '-' }}</p>
                                <p class="text-xs theme-text-muted">Pembimbing: {{ $p->bimbingan?->dosen?->user?->nama ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 min-w-[160px]">
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-semibold theme-text-main">{{ number_format($pct, 0) }}%</span>
                                </div>
                                <div class="h-2 rounded-full overflow-hidden bg-[var(--color-border-soft)]">
                                    <div class="h-full rounded-full bg-[var(--color-primary)]" style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-sm theme-text-main">
                                {{ $doneChecklist }} / {{ $totalChecklist }} item
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold capitalize {{ $badgeClass }}">
                                    {{ str_replace('_', ' ', $p->status_progress ?? '-') }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs theme-text-muted max-w-xs">{{ $p->catatan ?: '-' }}</td>
                            <td class="px-5 py-4 text-xs theme-text-muted whitespace-nowrap">
                                {{ $p->updated_at?->format('d M Y H:i') ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm theme-text-muted">
                                Belum ada data progres TA.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($progres->hasPages())
            <div class="px-5 py-4 border-t theme-border">
                {{ $progres->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
