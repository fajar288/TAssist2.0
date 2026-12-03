@extends('layout.admin')

@section('title', 'Monitoring Progres - TAssist Admin')
@section('page-title', 'Monitoring Progres TA')
@section('page-subtitle', 'Pantau persentase progres dan kelengkapan checklist mahasiswa')

@section('content')
<div class="space-y-5">
    <x-admin.filter-bar :action="route('admin.monitoring.progres')">
        <div class="w-full sm:w-auto sm:min-w-[200px]">
            <label for="filterProgresStatus" class="sr-only">Filter status progres</label>
            <select id="filterProgresStatus" name="status_progress" onchange="this.form.submit()" class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                <option value="">Semua Status</option>
                <option value="on_track" {{ request('status_progress') === 'on_track' ? 'selected' : '' }}>Sesuai Jadwal</option>
                <option value="perlu_perhatian" {{ request('status_progress') === 'perlu_perhatian' ? 'selected' : '' }}>Perlu Perhatian</option>
                <option value="terlambat" {{ request('status_progress') === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
            </select>
        </div>

        @if(request('status_progress'))
            <a href="{{ route('admin.monitoring.progres') }}" class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-medium">
                Atur Ulang Filter
            </a>
        @endif
    </x-admin.filter-bar>

    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="px-5 py-4">Mahasiswa &amp; Dosen</th>
                        <th class="px-5 py-4">Progres</th>
                        <th class="px-5 py-4">Checklist</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Catatan</th>
                        <th class="px-5 py-4">Terakhir Diperbarui</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($progres as $p)
                        @php
                            $pct = min(100, max(0, (float) ($p->persentase ?? 0)));
                            $totalChecklist = $p->checklistProgress->count();
                            $doneChecklist = $p->checklistProgress->where('is_selesai', true)->count();
                        @endphp
                        <tr class="tassist-table-row">
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold theme-text-main">{{ $p->bimbingan?->mahasiswa?->user?->nama ?? '-' }}</p>
                                <p class="text-xs theme-text-muted">Pembimbing: {{ $p->bimbingan?->dosen?->user?->nama ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 min-w-[160px]">
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="font-semibold theme-text-main">{{ number_format($pct, 0) }}%</span>
                                </div>
                                <div class="h-2 rounded-full overflow-hidden tassist-progress-track">
                                    <div class="h-full rounded-full tassist-progress-fill" style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-sm theme-text-main whitespace-nowrap">
                                {{ $doneChecklist }} / {{ $totalChecklist }} item
                            </td>
                            <td class="px-5 py-4">
                                <x-admin.status-badge :status="$p->status_progress ?? 'on_track'" />
                            </td>
                            <td class="px-5 py-4 text-xs theme-text-muted max-w-xs">{{ $p->catatan ?: '-' }}</td>
                            <td class="px-5 py-4 text-xs theme-text-muted whitespace-nowrap">
                                {{ $p->updated_at?->format('d M Y H:i') ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-admin.empty-state
                                    title="Belum ada data progres TA"
                                    description="Perkembangan checklist bimbingan mahasiswa akan tampil di sini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$progres" label="progres" />
    </x-admin.card>
</div>
@endsection
