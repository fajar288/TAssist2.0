@extends('layout.dosen')

@section('title', 'Progres & Checklist - Portal Dosen TAssist')

@section('content')
<div class="space-y-6">
    <x-admin.card padding="p-5 sm:p-6">
        <x-admin.status-badge variant="gold" label="Progres" class="mb-3" />
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
            Progres &amp; Checklist Bimbingan
        </h1>
        <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
            Pantau persentase progres tugas akhir mahasiswa bimbingan dan kelola daftar checklist per tahapan.
        </p>
    </x-admin.card>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-admin.card padding="p-5">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Total Bimbingan</p>
            <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-1.5">{{ $stats['total_bimbingan'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Mahasiswa bimbingan</p>
        </x-admin.card>

        <a href="{{ route('dosen.progress-checklist.index', ['status' => 'aktif']) }}" class="block group focus-visible:outline-none">
            <x-admin.card padding="p-5" class="h-full transition group-hover:border-[var(--color-primary)]">
                <p class="text-xs sm:text-sm theme-text-muted font-medium">Bimbingan Aktif</p>
                <p class="text-2xl sm:text-3xl font-bold text-[var(--color-primary)] mt-1.5">{{ $stats['aktif'] }}</p>
                <p class="text-xs theme-text-muted mt-2">Klik untuk filter aktif</p>
            </x-admin.card>
        </a>

        <x-admin.card padding="p-5">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Rata-rata Progres</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-success-text)] mt-1.5">{{ $stats['rata_progress'] }}%</p>
            <p class="text-xs theme-text-muted mt-2">Capaian bimbingan</p>
        </x-admin.card>

        <x-admin.card padding="p-5">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Total Checklist</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-gold)] mt-1.5">{{ $stats['total_checklist'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Item terdaftar</p>
        </x-admin.card>
    </div>

    <x-admin.filter-bar :action="route('dosen.progress-checklist.index')">
        <div class="relative flex-1 min-w-[220px]">
            <label for="searchProgressDosen" class="sr-only">Cari mahasiswa atau topik</label>
            <input id="searchProgressDosen"
                   type="search"
                   name="search"
                   value="{{ $search }}"
                   placeholder="Cari nama mahasiswa, NIM, prodi, atau judul TA..."
                   class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
        </div>

        <div class="w-full sm:w-auto sm:min-w-[190px]">
            <label for="statusProgressDosen" class="sr-only">Filter status bimbingan</label>
            <select id="statusProgressDosen" name="status" class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                <option value="">Semua Status</option>
                <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="dibatalkan" {{ $status === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </div>

        <button type="submit" class="px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
            Filter
        </button>

        @if($search || $status)
            <a href="{{ route('dosen.progress-checklist.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                Atur Ulang
            </a>
        @endif
    </x-admin.filter-bar>

    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="p-5 sm:p-6 border-b theme-border">
            <h2 class="font-bold text-lg theme-text-main">Daftar Progres Mahasiswa</h2>
            <p class="text-xs sm:text-sm theme-text-muted mt-1">
                Pilih mahasiswa untuk memperbarui persentase progres atau mengelola checklist item.
            </p>
        </div>

        <div class="p-4 sm:p-5 space-y-4">
            @forelse($bimbingan as $item)
                @php
                    $mahasiswa = $item->mahasiswa;
                    $user = $mahasiswa?->user;
                    $progress = $item->progresAktif;
                    $progressValue = $progress ? (float) $progress->persentase : 0;
                    $checklist = $progress ? $progress->checklistProgress : collect();
                    $totalChecklist = $checklist->count();
                    $selesaiChecklist = $checklist->where('is_selesai', true)->count();
                    $taTitle = $mahasiswa?->judul_ta ?: ($item->permohonan?->topik_ta ?: $mahasiswa?->topik_ta);
                @endphp

                <div class="rounded-xl border theme-border p-4 sm:p-5 hover:bg-[var(--color-hover)] transition">
                    <div class="flex flex-col xl:flex-row xl:items-start xl:justify-between gap-5">
                        <div class="flex items-start gap-4 flex-1 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-[#082E6B] border border-[#D4A64A] text-white flex items-center justify-center font-bold text-sm flex-shrink-0">
                                {{ strtoupper(substr($user->nama ?? 'M', 0, 1)) }}
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-bold text-base theme-text-main">{{ $user->nama ?? '-' }}</h3>
                                    <x-admin.status-badge :status="$item->status_bimbingan" />
                                    @if($progress?->status_progress)
                                        <x-admin.status-badge variant="info" :label="ucfirst(str_replace('_', ' ', $progress->status_progress))" />
                                    @endif
                                </div>

                                <p class="text-xs sm:text-sm theme-text-muted mt-1">
                                    {{ $mahasiswa->nim ?? '-' }}
                                    &bull; {{ $mahasiswa->prodi ?? '-' }}
                                    &bull; Angkatan {{ $mahasiswa->angkatan ?? '-' }}
                                </p>

                                <p class="text-sm theme-text-main font-medium mt-2.5 leading-relaxed">
                                    {{ $taTitle ?: 'Judul / topik TA belum dicantumkan.' }}
                                </p>

                                <div class="mt-3.5 grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                                        <div class="flex items-center justify-between text-xs font-semibold">
                                            <span class="theme-text-muted">Persentase Progres</span>
                                            <span class="text-[var(--color-primary)]">{{ number_format($progressValue, 0) }}%</span>
                                        </div>
                                        <div class="mt-2 h-2 rounded-full overflow-hidden tassist-progress-track">
                                            <div class="h-full rounded-full tassist-progress-fill" style="width: {{ max(0, min(100, $progressValue)) }}%"></div>
                                        </div>
                                    </div>

                                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                                        <p class="text-xs font-semibold theme-text-muted">Checklist Selesai</p>
                                        <p class="text-sm font-bold theme-text-main mt-1">
                                            {{ $selesaiChecklist }} / {{ $totalChecklist }} item
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="xl:w-52 flex flex-col gap-2 flex-shrink-0">
                            <a href="{{ route('dosen.progress-checklist.show', $item->bimbingan_id) }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                                Kelola Progres
                            </a>

                            <a href="{{ route('dosen.mahasiswa-bimbingan.show', $item->bimbingan_id) }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                                Detail Mahasiswa
                            </a>

                            <a href="{{ route('dosen.dokumen.index', ['bimbingan_id' => $item->bimbingan_id]) }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                                Dokumen TA
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <x-admin.empty-state
                    title="Belum ada data progres bimbingan"
                    description="Tidak ada mahasiswa bimbingan yang cocok dengan filter pencarian saat ini." />
            @endforelse
        </div>

        <x-admin.pagination :paginator="$bimbingan" label="bimbingan" />
    </x-admin.card>
</div>
@endsection
