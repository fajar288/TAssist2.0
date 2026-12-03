@extends('layout.admin')

@section('title', 'Monitoring Bimbingan - TAssist Admin')
@section('page-title', 'Monitoring Bimbingan')
@section('page-subtitle', 'Pantau status bimbingan tugas akhir dan capaian progres mahasiswa')

@section('content')
<div class="space-y-5">
    <x-admin.filter-bar :action="route('admin.monitoring.bimbingan')">
        <div class="w-full sm:w-auto sm:min-w-[200px]">
            <label for="filterBimbinganStatus" class="sr-only">Filter status bimbingan</label>
            <select id="filterBimbinganStatus" name="status" onchange="this.form.submit()" class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                <option value="">Semua Status</option>
                <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="dibatalkan" {{ request('status') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </div>

        @if(request('status'))
            <a href="{{ route('admin.monitoring.bimbingan') }}" class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-medium">
                Atur Ulang Filter
            </a>
        @endif
    </x-admin.filter-bar>

    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="px-5 py-4">Mahasiswa</th>
                        <th class="px-5 py-4">Dosen Pembimbing</th>
                        <th class="px-5 py-4">Tanggal Mulai</th>
                        <th class="px-5 py-4">Progres Terkini</th>
                        <th class="px-5 py-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($bimbingan as $b)
                        @php
                            $pct = min(100, max(0, (float) ($b->progresAktif?->persentase ?? 0)));
                            $statusVariant = match($b->status_bimbingan) {
                                'selesai'    => 'info',
                                'dibatalkan' => 'danger',
                                default      => 'success',
                            };
                        @endphp
                        <tr class="tassist-table-row">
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
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="theme-text-muted">{{ $b->progresAktif?->status_progress ? ucwords(str_replace('_', ' ', $b->progresAktif->status_progress)) : 'Belum ada progres' }}</span>
                                    <span class="font-semibold theme-text-main">{{ number_format($pct, 0) }}%</span>
                                </div>
                                <div class="h-2 rounded-full overflow-hidden tassist-progress-track">
                                    <div class="h-full rounded-full tassist-progress-fill" style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <x-admin.status-badge :variant="$statusVariant" :label="ucfirst($b->status_bimbingan)" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty-state
                                    title="Belum ada data bimbingan"
                                    description="Pasangan mahasiswa dan dosen pembimbing aktif akan tampil di sini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$bimbingan" label="bimbingan" />
    </x-admin.card>
</div>
@endsection
