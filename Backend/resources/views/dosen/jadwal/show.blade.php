@extends('layout.dosen')

@section('title', 'Detail Jadwal - Portal Dosen TAssist')

@section('content')
@php
    $bimbingan = $jadwal->bimbingan;
    $mahasiswa = $bimbingan?->mahasiswa;
    $user = $mahasiswa?->user;
    $taTitle = $mahasiswa?->judul_ta ?: ($bimbingan?->permohonan?->topik_ta ?: $mahasiswa?->topik_ta);
@endphp

<div class="space-y-6">
    <x-admin.card padding="p-5 sm:p-6">
        <div class="flex flex-col xl:flex-row xl:items-start xl:justify-between gap-4">
            <div>
                <a href="{{ route('dosen.jadwal.index') }}"
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm text-[var(--color-primary)] font-semibold hover:underline mb-3 py-1">
                    &larr; Kembali ke daftar jadwal
                </a>

                <div class="mb-2">
                    <x-admin.status-badge variant="gold" label="Detail Jadwal" />
                </div>

                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
                    Detail Jadwal Bimbingan
                </h1>

                <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
                    Lihat detail agenda, data mahasiswa, dan konfirmasi pengajuan jadwal dari mahasiswa.
                </p>
            </div>

            <div class="flex-shrink-0">
                <x-admin.status-badge :status="$jadwal->status_konfirmasi ?? 'menunggu'" />
            </div>
        </div>
    </x-admin.card>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="font-bold text-lg theme-text-main mb-4">Informasi Jadwal</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Tanggal</p>
                        <p class="mt-1 font-semibold theme-text-main">{{ optional($jadwal->tanggal)->format('d M Y') ?? '-' }}</p>
                    </div>

                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Waktu</p>
                        <p class="mt-1 font-semibold theme-text-main">{{ substr($jadwal->waktu_mulai, 0, 5) }} - {{ substr($jadwal->waktu_selesai, 0, 5) }}</p>
                    </div>

                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Mode</p>
                        <p class="mt-1 font-semibold theme-text-main">{{ ucfirst($jadwal->mode) }}</p>
                    </div>

                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Pengaju</p>
                        <p class="mt-1 font-semibold theme-text-main">
                            {{ $jadwal->pengaju->nama ?? '-' }}
                            <span class="theme-text-muted font-normal">({{ $jadwal->pengaju->role ?? '-' }})</span>
                        </p>
                    </div>
                </div>

                @if($jadwal->catatan)
                    <div class="mt-4 rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Catatan</p>
                        <p class="mt-1 text-sm theme-text-main leading-relaxed">{{ $jadwal->catatan }}</p>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="font-bold text-lg theme-text-main mb-4">Data Mahasiswa</h2>

                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 rounded-xl bg-[#082E6B] border border-[#D4A64A] text-white flex items-center justify-center font-bold text-base flex-shrink-0">
                        {{ strtoupper(substr($user->nama ?? 'M', 0, 1)) }}
                    </div>

                    <div class="min-w-0">
                        <p class="font-bold theme-text-main text-base">{{ $user->nama ?? '-' }}</p>
                        <p class="text-xs sm:text-sm theme-text-muted mt-0.5 break-all">{{ $user->email ?? '-' }}</p>
                        <p class="text-xs sm:text-sm theme-text-muted mt-1">
                            {{ $mahasiswa->nim ?? '-' }}
                            &bull; {{ $mahasiswa->prodi ?? '-' }}
                            &bull; Angkatan {{ $mahasiswa->angkatan ?? '-' }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border theme-border theme-bg-variant p-4">
                    <p class="text-xs font-semibold theme-text-muted">Judul / Topik TA</p>
                    <p class="mt-1 text-sm theme-text-main font-semibold leading-relaxed">{{ $taTitle ?: '-' }}</p>
                </div>

                <div class="mt-4">
                    <a href="{{ route('dosen.mahasiswa-bimbingan.show', $bimbingan->bimbingan_id) }}"
                       class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Lihat Detail Mahasiswa
                    </a>
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            @if($canKonfirmasi)
                <x-admin.card padding="p-5 sm:p-6">
                    <h2 class="font-bold text-lg theme-text-main mb-1.5">Konfirmasi Jadwal</h2>
                    <p class="text-xs sm:text-sm theme-text-muted mb-4">
                        Pilih mode final dan tambahkan catatan bila perlu.
                    </p>

                    <form method="POST" action="{{ route('dosen.jadwal.konfirmasi', $jadwal->jadwal_id) }}" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="detail_konfirm_mode" class="block text-sm mb-1.5 theme-text-main font-medium">Pilih Mode <span class="text-[var(--color-error-text)]">*</span></label>
                            <select id="detail_konfirm_mode" name="mode" required class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                                <option value="">Pilih mode</option>
                                <option value="online" {{ $jadwal->mode === 'online' ? 'selected' : '' }}>Online</option>
                                <option value="offline" {{ $jadwal->mode === 'offline' ? 'selected' : '' }}>Offline</option>
                            </select>
                        </div>

                        <div>
                            <label for="detail_konfirm_catatan" class="block text-sm mb-1.5 theme-text-main font-medium">Catatan Opsional</label>
                            <textarea id="detail_konfirm_catatan" name="catatan" rows="3" placeholder="Catatan tambahan..." class="w-full px-4 py-2.5 rounded-xl border theme-input text-sm"></textarea>
                        </div>

                        <button type="submit" class="w-full px-4 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                            Konfirmasi Jadwal
                        </button>
                    </form>
                </x-admin.card>

                <x-admin.card padding="p-5 sm:p-6">
                    <h2 class="font-bold text-lg theme-text-main mb-1.5">Tolak Jadwal</h2>
                    <p class="text-xs sm:text-sm theme-text-muted mb-4">
                        Tulis alasan penolakan agar mahasiswa dapat mengajukan waktu pengganti.
                    </p>

                    <form method="POST" action="{{ route('dosen.jadwal.tolak', $jadwal->jadwal_id) }}" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <label for="detail_tolak_catatan" class="sr-only">Alasan penolakan</label>
                        <textarea id="detail_tolak_catatan" name="catatan" rows="4" required placeholder="Tulis alasan penolakan..." class="w-full px-4 py-2.5 rounded-xl border theme-input text-sm"></textarea>

                        <button type="submit" class="w-full px-4 py-2.5 min-h-[44px] tassist-danger-btn text-sm font-semibold">
                            Tolak Jadwal
                        </button>
                    </form>
                </x-admin.card>
            @else
                <x-admin.card padding="p-5 sm:p-6">
                    <h2 class="font-bold text-lg theme-text-main mb-2">Status Aksi</h2>
                    @if($jadwal->status_konfirmasi !== 'menunggu')
                        <p class="text-sm theme-text-muted leading-relaxed">
                            Jadwal ini sudah diproses, sehingga tidak bisa dikonfirmasi ulang.
                        </p>
                    @elseif((int) $jadwal->pengaju_user_id === (int) session('dosen_user.user_id'))
                        <p class="text-sm theme-text-muted leading-relaxed">
                            Jadwal ini diajukan oleh Anda. Sesuai aturan sistem, dosen tidak dapat mengonfirmasi jadwal yang diajukan sendiri.
                        </p>
                    @else
                        <p class="text-sm theme-text-muted leading-relaxed">
                            Tidak ada aksi tersedia untuk jadwal ini.
                        </p>
                    @endif
                </x-admin.card>
            @endif

            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="font-bold text-lg theme-text-main mb-4">Aksi Cepat</h2>
                <div class="space-y-2.5">
                    <a href="{{ route('dosen.jadwal.create', ['bimbingan_id' => $bimbingan->bimbingan_id]) }}"
                       class="flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                        Buat Jadwal Baru
                    </a>
                    <a href="{{ route('dosen.progress-checklist.show', $bimbingan->bimbingan_id) }}"
                       class="flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Kelola Progres
                    </a>
                    <a href="{{ route('dosen.dokumen.index', ['bimbingan_id' => $bimbingan->bimbingan_id]) }}"
                       class="flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Dokumen &amp; Feedback
                    </a>
                </div>
            </x-admin.card>
        </div>
    </div>
</div>
@endsection
