@extends('layout.dosen')

@section('title', 'Detail Mahasiswa Bimbingan - Portal Dosen TAssist')

@section('content')
@php
    $mahasiswa = $bimbingan->mahasiswa;
    $user = $mahasiswa?->user;
    $taTitle = $mahasiswa?->judul_ta ?: ($bimbingan->permohonan?->topik_ta ?: $mahasiswa?->topik_ta);
    $progressValue = $latestProgress ? (float) $latestProgress->persentase : 0;
@endphp

<div class="space-y-6">
    <x-admin.card padding="p-5 sm:p-6">
        <div class="flex flex-col xl:flex-row xl:items-start xl:justify-between gap-4">
            <div>
                <a href="{{ route('dosen.mahasiswa-bimbingan.index') }}"
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm text-[var(--color-primary)] font-semibold hover:underline mb-3 py-1">
                    &larr; Kembali ke mahasiswa bimbingan
                </a>

                <div class="mb-2">
                    <x-admin.status-badge variant="gold" label="Detail Mahasiswa" />
                </div>

                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
                    Detail Mahasiswa Bimbingan
                </h1>

                <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
                    Ringkasan profil mahasiswa, progres terbaru, jadwal, dokumen, dan akses pengelolaan bimbingan.
                </p>
            </div>

            <div class="flex-shrink-0">
                <x-admin.status-badge :status="$bimbingan->status_bimbingan" :label="$bimbingan->status_bimbingan === 'aktif' ? 'Bimbingan Aktif' : ucfirst($bimbingan->status_bimbingan)" />
            </div>
        </div>
    </x-admin.card>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <x-admin.card padding="p-5 sm:p-6">
                <div class="flex items-start gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-[#082E6B] border border-[#D4A64A] text-white flex items-center justify-center font-bold text-lg flex-shrink-0">
                        {{ strtoupper(substr($user->nama ?? 'M', 0, 1)) }}
                    </div>

                    <div class="min-w-0">
                        <h2 class="text-xl font-bold theme-text-main">{{ $user->nama ?? '-' }}</h2>
                        <p class="text-sm theme-text-muted mt-0.5 break-all">{{ $user->email ?? '-' }}</p>
                        <p class="text-xs sm:text-sm theme-text-muted mt-1.5">
                            {{ $mahasiswa->nim ?? '-' }}
                            &bull; {{ $mahasiswa->prodi ?? '-' }}
                            &bull; Angkatan {{ $mahasiswa->angkatan ?? '-' }}
                        </p>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Mulai Bimbingan</p>
                        <p class="mt-1 font-semibold theme-text-main">
                            {{ optional($bimbingan->tanggal_mulai)->format('d M Y') ?? '-' }}
                        </p>
                    </div>

                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Status Bimbingan</p>
                        <p class="mt-1 font-semibold theme-text-main">
                            {{ ucfirst($bimbingan->status_bimbingan) }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border theme-border theme-bg-variant p-4">
                    <p class="text-xs font-semibold theme-text-muted">Judul / Topik TA</p>
                    <p class="mt-1 theme-text-main font-semibold leading-relaxed">
                        {{ $taTitle ?: '-' }}
                    </p>
                </div>
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-4">
                    <div>
                        <h2 class="font-bold text-lg theme-text-main">Progres Terbaru</h2>
                        <p class="text-xs sm:text-sm theme-text-muted mt-0.5">Pembaruan progres terakhir dari bimbingan mahasiswa.</p>
                    </div>

                    <div class="text-left md:text-right">
                        <p class="text-3xl font-bold theme-text-main">{{ $progressValue }}%</p>
                        <p class="text-xs theme-text-muted">{{ $latestProgress->status_progress ?? 'Belum ada progres' }}</p>
                    </div>
                </div>

                @if($latestProgress)
                    <div class="w-full h-2.5 rounded-full overflow-hidden tassist-progress-track">
                        <div class="h-full tassist-progress-fill rounded-full" style="width: {{ min(100, max(0, $progressValue)) }}%"></div>
                    </div>

                    @if($latestProgress->catatan)
                        <div class="mt-4 rounded-xl border theme-border theme-bg-variant p-4">
                            <p class="text-xs font-semibold theme-text-muted">Catatan Progres</p>
                            <p class="mt-1 text-sm theme-text-main leading-relaxed">{{ $latestProgress->catatan }}</p>
                        </div>
                    @endif

                    <p class="mt-3 text-xs theme-text-muted">
                        Pembaruan terakhir: {{ optional($latestProgress->updated_at)->format('d M Y H:i') ?? '-' }}
                    </p>

                    <div class="mt-5">
                        <div class="flex items-center justify-between gap-4 mb-3">
                            <h3 class="font-bold text-sm sm:text-base theme-text-main">Checklist Terbaru</h3>
                            <a href="{{ route('dosen.progress-checklist.show', $bimbingan->bimbingan_id) }}"
                               class="text-xs sm:text-sm font-semibold text-[var(--color-primary)] hover:underline py-1">
                                Kelola
                            </a>
                        </div>

                        <div class="space-y-3">
                            @forelse($latestChecklist as $checklist)
                                <div class="flex items-start justify-between gap-3 p-4 rounded-xl border theme-border theme-bg-variant">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm theme-text-main">{{ $checklist->nama_item }}</p>
                                        @if($checklist->catatan)
                                            <p class="text-xs sm:text-sm theme-text-muted mt-1 leading-relaxed">{{ $checklist->catatan }}</p>
                                        @endif
                                    </div>
                                    <x-admin.status-badge
                                        :variant="$checklist->is_selesai ? 'success' : 'warning'"
                                        :label="$checklist->is_selesai ? 'Selesai' : 'Berjalan'"
                                    />
                                </div>
                            @empty
                                <x-admin.empty-state
                                    title="Belum ada checklist"
                                    description="Checklist akan muncul setelah target ditambahkan pada progres terbaru."
                                />
                            @endforelse
                        </div>
                    </div>
                @else
                    <x-admin.empty-state
                        title="Belum ada data progres"
                        description="Progres akan tampil setelah dosen membuat pembaruan progres."
                    />
                @endif
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <div class="mb-4">
                    <h2 class="font-bold text-lg theme-text-main">Jadwal Terbaru</h2>
                    <p class="text-xs sm:text-sm theme-text-muted mt-0.5">Agenda bimbingan terbaru bersama mahasiswa ini.</p>
                </div>

                <div class="space-y-3">
                    @forelse($recentJadwal as $jadwal)
                        <div class="p-4 rounded-xl border theme-border theme-bg-variant">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-sm theme-text-main">
                                        {{ optional($jadwal->tanggal)->format('d M Y') ?? $jadwal->tanggal }}
                                    </p>
                                    <p class="text-xs sm:text-sm theme-text-muted mt-0.5">
                                        {{ substr($jadwal->waktu_mulai, 0, 5) }} - {{ substr($jadwal->waktu_selesai, 0, 5) }}
                                        &bull; {{ ucfirst($jadwal->mode) }}
                                    </p>
                                </div>
                                <x-admin.status-badge :status="$jadwal->status_konfirmasi ?? 'menunggu'" />
                            </div>

                            @if($jadwal->catatan)
                                <p class="text-xs sm:text-sm theme-text-muted mt-2.5 leading-relaxed">
                                    {{ $jadwal->catatan }}
                                </p>
                            @endif
                        </div>
                    @empty
                        <x-admin.empty-state
                            title="Belum ada jadwal bimbingan"
                            description="Jadwal pertemuan dengan mahasiswa ini akan tampil di sini."
                        />
                    @endforelse
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="font-bold text-lg theme-text-main mb-4">Ringkasan</h2>
                <div class="space-y-3">
                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs theme-text-muted">Total Jadwal</p>
                        <p class="text-2xl font-bold mt-1 theme-text-main">{{ $bimbingan->jadwal_bimbingan_count }}</p>
                    </div>
                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs theme-text-muted">Total Dokumen</p>
                        <p class="text-2xl font-bold mt-1 theme-text-main">{{ $bimbingan->dokumen_t_a_count }}</p>
                    </div>
                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs theme-text-muted">Riwayat Progres</p>
                        <p class="text-2xl font-bold mt-1 theme-text-main">{{ $bimbingan->progres_t_a_count }}</p>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="font-bold text-lg theme-text-main mb-4">Dokumen Terbaru</h2>
                <div class="space-y-3">
                    @forelse($recentDokumen as $dokumen)
                        <a href="{{ route('dosen.dokumen.show', $dokumen->dokumen_id) }}"
                           class="block p-3.5 rounded-xl border theme-border theme-bg-variant hover:border-[var(--color-primary)] transition">
                            <p class="font-semibold text-sm theme-text-main">{{ $dokumen->judul_dokumen ?? '-' }}</p>
                            <p class="text-xs theme-text-muted mt-0.5">{{ $dokumen->jenis_dokumen ?? '-' }}</p>
                        </a>
                    @empty
                        <x-admin.empty-state
                            title="Belum ada dokumen"
                            description="Dokumen yang diunggah mahasiswa akan muncul di sini."
                        />
                    @endforelse
                </div>
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="font-bold text-lg theme-text-main mb-4">Aksi Berikutnya</h2>
                <div class="space-y-2.5">
                    <a href="{{ route('dosen.jadwal.create', ['bimbingan_id' => $bimbingan->bimbingan_id]) }}"
                       class="flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                        Buat Jadwal Bimbingan
                    </a>

                    <a href="{{ route('dosen.jadwal.index') }}"
                       class="flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Lihat Semua Jadwal
                    </a>

                    <a href="{{ route('dosen.dokumen.index', ['bimbingan_id' => $bimbingan->bimbingan_id]) }}"
                       class="flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Lihat Dokumen &amp; Feedback
                    </a>

                    <a href="{{ route('dosen.progress-checklist.show', $bimbingan->bimbingan_id) }}"
                       class="flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Kelola Progres &amp; Checklist
                    </a>
                </div>
            </x-admin.card>
        </div>
    </div>
</div>
@endsection
