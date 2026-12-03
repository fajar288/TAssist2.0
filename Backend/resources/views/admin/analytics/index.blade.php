@extends('layout.admin')

@section('title', 'Dashboard Analitik - TAssist Admin')
@section('page-title', 'Dashboard Analitik')
@section('page-subtitle', 'Pantau risiko keterlambatan bimbingan tugas akhir dan performa pembimbingan')

@section('content')
<div class="space-y-6">

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-admin.card padding="p-5" class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center theme-badge-info flex-shrink-0" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium theme-text-muted">Bimbingan Aktif</p>
                <p class="theme-text-main text-2xl font-bold mt-0.5">{{ $totalAktif }}</p>
                <p class="text-xs theme-text-muted mt-1">{{ $totalSelesai }} bimbingan selesai</p>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center theme-badge-danger flex-shrink-0" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-[var(--color-error-text)]">Status Berisiko</p>
                <p class="text-[var(--color-error-text)] text-2xl font-bold mt-0.5">{{ $atRiskCount }}</p>
                <p class="text-xs theme-text-muted mt-1">Skor &ge; 70 (Perlu Intervensi)</p>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center theme-badge-warning flex-shrink-0" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-[var(--color-warning-text)]">Perlu Perhatian</p>
                <p class="text-[var(--color-warning-text)] text-2xl font-bold mt-0.5">{{ $perluPerhatianCount }}</p>
                <p class="text-xs theme-text-muted mt-1">Skor 40 sampai 69 (Waspada)</p>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center theme-badge-success flex-shrink-0" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-[var(--color-success-text)]">Status Aman</p>
                <p class="text-[var(--color-success-text)] text-2xl font-bold mt-0.5">{{ $amanCount }}</p>
                <p class="text-xs theme-text-muted mt-1">Skor 0 sampai 39 (Sesuai Jadwal)</p>
            </div>
        </x-admin.card>
    </div>

    {{-- Alur Bimbingan --}}
    <x-admin.card padding="p-5" class="space-y-4">
        <h2 class="text-base font-bold theme-text-main">Alur Tahapan Bimbingan (Supervision Funnel)</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <div class="p-4 rounded-xl theme-bg-variant border theme-border text-center">
                <p class="text-xs theme-text-muted font-semibold">Permohonan</p>
                <p class="text-xl font-bold theme-text-main mt-1">{{ $totalPermohonan }}</p>
            </div>
            <div class="p-4 rounded-xl theme-badge-info text-center">
                <p class="text-xs font-semibold">Diterima</p>
                <p class="text-xl font-bold theme-text-main mt-1">{{ $totalDiterima }}</p>
            </div>
            <div class="p-4 rounded-xl theme-badge-gold text-center">
                <p class="text-xs font-semibold">Bimbingan Aktif</p>
                <p class="text-xl font-bold theme-text-main mt-1">{{ $totalAktif }}</p>
            </div>
            <div class="p-4 rounded-xl theme-badge-danger text-center">
                <p class="text-xs font-semibold">Sedang Berisiko</p>
                <p class="text-xl font-bold mt-1">{{ $atRiskCount }}</p>
            </div>
            <div class="p-4 rounded-xl theme-badge-success text-center col-span-2 sm:col-span-1">
                <p class="text-xs font-semibold">Selesai</p>
                <p class="text-xl font-bold mt-1">{{ $totalSelesai }}</p>
            </div>
        </div>
    </x-admin.card>

    {{-- 2 Columns: Risk Distribution per Prodi & Revision Cycle --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-admin.card padding="p-5" class="space-y-4">
            <h2 class="text-base font-bold theme-text-main">Distribusi Risiko per Program Studi</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="tassist-table-head text-xs font-semibold">
                            <th class="py-3 px-3">Program Studi</th>
                            <th class="py-3 px-3 text-center text-[var(--color-success-text)]">Aman</th>
                            <th class="py-3 px-3 text-center text-[var(--color-warning-text)]">Perhatian</th>
                            <th class="py-3 px-3 text-center text-[var(--color-error-text)]">Berisiko</th>
                            <th class="py-3 px-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y theme-border">
                        @forelse($distribution as $prodiName => $counts)
                            <tr class="tassist-table-row">
                                <td class="py-3 px-3 font-medium theme-text-main">{{ $prodiName }}</td>
                                <td class="py-3 px-3 text-center font-bold text-[var(--color-success-text)]">{{ $counts['aman'] }}</td>
                                <td class="py-3 px-3 text-center font-bold text-[var(--color-warning-text)]">{{ $counts['perlu_perhatian'] }}</td>
                                <td class="py-3 px-3 text-center font-bold text-[var(--color-error-text)]">{{ $counts['berisiko'] }}</td>
                                <td class="py-3 px-3 text-right font-bold theme-text-main">{{ $counts['total'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-admin.empty-state
                                        title="Belum ada data distribusi prodi"
                                        description="Statistik risiko per program studi akan muncul setelah skor risiko dihitung."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="space-y-4">
            <h2 class="text-base font-bold theme-text-main">Rata-rata Siklus Revisi per Dosen Pembimbing</h2>
            <div class="overflow-x-auto max-h-72 overflow-y-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="tassist-table-head text-xs font-semibold sticky top-0">
                            <th class="py-3 px-3">Dosen</th>
                            <th class="py-3 px-3 text-center">Anotasi Selesai</th>
                            <th class="py-3 px-3 text-right">Rata-rata Durasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y theme-border">
                        @forelse($revisionCycles as $item)
                            <tr class="tassist-table-row">
                                <td class="py-3 px-3">
                                    <p class="font-medium theme-text-main">{{ $item['nama'] }}</p>
                                    <p class="text-xs theme-text-muted">NID: {{ $item['nid'] ?: '-' }}</p>
                                </td>
                                <td class="py-3 px-3 text-center font-bold theme-text-main">{{ $item['resolved'] }}</td>
                                <td class="py-3 px-3 text-right">
                                    <x-admin.status-badge
                                        :variant="$item['avg_days'] > 7 ? 'warning' : 'neutral'"
                                        :label="$item['avg_days'] . ' hari'"
                                    />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">
                                    <x-admin.empty-state
                                        title="Belum ada catatan revisi selesai"
                                        description="Durasi siklus revisi muncul setelah dosen menyelesaikan anotasi dokumen."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.card>
    </div>

    {{-- Daftar Bimbingan Berisiko --}}
    <x-admin.card padding="p-5" class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold theme-text-main">Daftar Bimbingan Berisiko &amp; Perlu Perhatian</h2>
                <p class="text-xs theme-text-muted mt-0.5">Diurutkan berdasarkan skor risiko tertinggi dan sinyal pemicu utamanya</p>
            </div>
            <a href="{{ route('admin.risiko.index') }}" class="inline-flex items-center justify-center px-4 py-2 min-h-[44px] theme-secondary-btn text-xs font-semibold whitespace-nowrap">
                Kelola Ambang Batas &amp; Bobot Sinyal
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="py-3 px-3">Mahasiswa</th>
                        <th class="py-3 px-3">Dosen Pembimbing</th>
                        <th class="py-3 px-3 text-center">Skor Risiko</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3">Sinyal Pemicu Terbesar</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($atRiskList as $row)
                        @php
                            $signals = is_string($row->sinyal) ? json_decode($row->sinyal, true) : $row->sinyal;
                            $topSignal = collect($signals)->sortByDesc('kontribusi')->first();
                        @endphp
                        <tr class="tassist-table-row">
                            <td class="py-3 px-3">
                                <p class="font-semibold theme-text-main">{{ $row->nama_mahasiswa }}</p>
                                <p class="text-xs theme-text-muted">{{ $row->nim }} &bull; {{ $row->prodi }}</p>
                            </td>
                            <td class="py-3 px-3">
                                <p class="font-medium theme-text-main">{{ $row->nama_dosen }}</p>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="text-lg font-bold {{ $row->skor >= 70 ? 'text-[var(--color-error-text)]' : 'text-[var(--color-warning-text)]' }}">
                                    {{ $row->skor }}
                                </span>
                                <span class="text-[11px] theme-text-muted block">/ 100</span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <x-admin.status-badge :status="$row->level" />
                            </td>
                            <td class="py-3 px-3">
                                @if($topSignal)
                                    <p class="text-xs font-semibold theme-text-main">{{ $topSignal['deskripsi'] }}</p>
                                    <p class="text-xs theme-text-muted">Kontribusi: +{{ $topSignal['kontribusi'] }} poin (bobot {{ round($topSignal['bobot'] * 100) }}%)</p>
                                @else
                                    <span class="text-xs theme-text-muted">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right">
                                <a href="{{ route('admin.analytics.trend', $row->bimbingan_id) }}"
                                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 min-h-[44px] theme-secondary-btn text-xs font-semibold whitespace-nowrap">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                    </svg>
                                    Riwayat Tren
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-admin.empty-state
                                    title="Tidak ada bimbingan berisiko saat ini"
                                    description="Seluruh bimbingan aktif saat ini berada pada status aman."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.card>

</div>
@endsection
