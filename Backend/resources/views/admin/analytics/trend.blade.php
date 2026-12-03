@extends('layout.admin')

@section('title', 'Tren Risiko Bimbingan - TAssist Admin')
@section('page-title', 'Riwayat Tren Skor Risiko')
@section('page-subtitle', 'Analisis perkembangan risiko bimbingan mahasiswa')

@section('content')
<div class="space-y-6">

    {{-- Header Card --}}
    <x-admin.card padding="p-5 sm:p-6" class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="mb-2">
                <a href="{{ route('admin.analytics.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--color-primary)] hover:underline py-1">
                    &larr; Kembali ke Analitik Risiko
                </a>
            </div>
            <h2 class="text-lg sm:text-xl font-bold theme-text-main">{{ $bimbingan->mahasiswa?->user?->nama }}</h2>
            <p class="text-xs sm:text-sm theme-text-muted mt-0.5">
                NIM: {{ $bimbingan->mahasiswa?->nim }} &bull; Prodi: {{ $bimbingan->mahasiswa?->prodi }} &bull; Dosen: {{ $bimbingan->dosen?->user?->nama }}
            </p>
            <p class="text-xs theme-text-secondary mt-1.5 font-medium">
                Judul TA: "{{ $bimbingan->mahasiswa?->judul_ta ?: 'Belum ditentukan' }}"
            </p>
        </div>

        @php
            $latest = $snapshots->last();
        @endphp
        @if($latest)
            @php
                $latestCardClass = $latest->skor >= 70
                    ? 'theme-badge-danger'
                    : ($latest->skor >= 40 ? 'theme-badge-warning' : 'theme-badge-success');
            @endphp
            <div class="flex items-center gap-4 p-4 rounded-xl {{ $latestCardClass }} flex-shrink-0">
                <div>
                    <p class="text-xs font-semibold">Skor Terakhir</p>
                    <p class="text-3xl font-bold leading-tight">{{ $latest->skor }}</p>
                </div>
                <div>
                    <x-admin.status-badge :status="$latest->level" />
                    <p class="text-xs mt-1.5 opacity-90">{{ $latest->tanggal_hitung?->format('d M Y') }}</p>
                </div>
            </div>
        @endif
    </x-admin.card>

    {{-- Snapshots Timeline Table --}}
    <x-admin.card padding="p-5 sm:p-6" class="space-y-4">
        <h3 class="text-base font-bold theme-text-main">Catatan Snapshot Harian</h3>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="py-3 px-3">Tanggal Hitung</th>
                        <th class="py-3 px-3 text-center">Skor</th>
                        <th class="py-3 px-3 text-center">Status Level</th>
                        <th class="py-3 px-3">Rincian Sinyal &amp; Kontribusi</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($snapshots->reverse() as $snap)
                        <tr class="tassist-table-row">
                            <td class="py-3.5 px-3 font-semibold theme-text-main whitespace-nowrap">
                                {{ $snap->tanggal_hitung?->format('d F Y') }}
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="text-base font-bold {{ $snap->skor >= 70 ? 'text-[var(--color-error-text)]' : ($snap->skor >= 40 ? 'text-[var(--color-warning-text)]' : 'text-[var(--color-success-text)]') }}">
                                    {{ $snap->skor }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <x-admin.status-badge :status="$snap->level" />
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                    @foreach(($snap->sinyal ?? []) as $sig)
                                        <div class="p-2.5 rounded-lg theme-bg-variant border theme-border text-xs">
                                            <div class="flex justify-between items-center gap-2 font-semibold theme-text-main">
                                                <span>{{ $sig['deskripsi'] }}</span>
                                                <span class="text-[var(--color-primary)] font-bold flex-shrink-0">+{{ $sig['kontribusi'] }}</span>
                                            </div>
                                            <div class="text-xs theme-text-muted mt-0.5">
                                                Bobot: {{ round($sig['bobot'] * 100) }}% &bull; Nilai: {{ $sig['nilai'] }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <x-admin.empty-state
                                    title="Belum ada rekaman snapshot risiko"
                                    description="Snapshot harian untuk bimbingan ini akan tercatat setelah perhitungan risiko berjalan."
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
