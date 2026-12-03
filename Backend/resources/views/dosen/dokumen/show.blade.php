@extends('layout.dosen')

@section('title', 'Detail Dokumen - Portal Dosen TAssist')

@section('content')
@php
    $bimbingan = $dokumen->bimbingan;
    $mahasiswa = $bimbingan?->mahasiswa;
    $user = $mahasiswa?->user;
    $taTitle = $mahasiswa?->judul_ta ?: ($bimbingan?->permohonan?->topik_ta ?: $mahasiswa?->topik_ta);
    $totalVersi = $dokumen->versiDokumen->count();
    $totalFeedback = $dokumen->versiDokumen->sum(fn($v) => $v->feedbackDokumen->count());
    $feedbackSaya = $dokumen->versiDokumen->sum(fn($v) => $v->feedbackDokumen->where('dosen_id', session('dosen_user.dosen_id'))->count());
@endphp

<div class="space-y-6">
    <x-admin.card padding="p-5 sm:p-6">
        <div class="flex flex-col xl:flex-row xl:items-start xl:justify-between gap-4">
            <div>
                <a href="{{ route('dosen.dokumen.index') }}"
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm text-[var(--color-primary)] font-semibold hover:underline mb-3 py-1">
                    &larr; Kembali ke daftar dokumen
                </a>

                <div class="mb-2">
                    <x-admin.status-badge variant="gold" label="Detail Dokumen" />
                </div>

                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
                    {{ $dokumen->judul_dokumen ?? 'Detail Dokumen' }}
                </h1>

                <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
                    Periksa seluruh riwayat versi dokumen mahasiswa, buka berkas melalui tautan aman, dan tambahkan feedback per versi.
                </p>
            </div>

            <div class="flex-shrink-0">
                <x-admin.status-badge variant="info" :label="$dokumen->jenis_dokumen ?? '-'" />
            </div>
        </div>
    </x-admin.card>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="text-lg font-bold theme-text-main">Informasi Dokumen</h2>

                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Judul Dokumen</p>
                        <p class="mt-1 font-semibold theme-text-main">{{ $dokumen->judul_dokumen ?? '-' }}</p>
                    </div>

                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Jenis Dokumen</p>
                        <p class="mt-1 font-semibold theme-text-main">{{ $dokumen->jenis_dokumen ?? '-' }}</p>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border theme-border theme-bg-variant p-4">
                    <p class="text-xs font-semibold theme-text-muted">Tanggal Dibuat</p>
                    <p class="mt-1 font-semibold theme-text-main">
                        {{ optional($dokumen->created_at)->format('d M Y H:i') ?? '-' }}
                    </p>
                </div>

                @if($dokumen->deskripsi)
                    <div class="mt-4 rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Deskripsi</p>
                        <p class="mt-1 text-sm theme-text-main leading-relaxed">{{ $dokumen->deskripsi }}</p>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card padding="p-0" class="overflow-hidden">
                <div class="p-5 sm:p-6 border-b theme-border">
                    <h2 class="text-lg font-bold theme-text-main">Riwayat Versi &amp; Feedback</h2>
                    <p class="text-xs sm:text-sm theme-text-muted mt-1">
                        Setiap versi dapat dibuka dalam tab baru dan diberi catatan komentar atau penanda halaman.
                    </p>
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    @forelse($dokumen->versiDokumen as $versi)
                        @php
                            $fileUrl = $signedFileUrls[$versi->versi_id] ?? app(\App\Services\SignedUrlService::class)->fileUrl($versi->versi_id);
                            $feedbackList = $versi->feedbackDokumen->sortByDesc('created_at');
                        @endphp

                        <div class="rounded-xl border theme-border p-4 sm:p-5 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-bold theme-text-main">Versi {{ $versi->nomor_versi }}</h3>
                                        <x-admin.status-badge :status="$versi->status_versi ?? 'belum_ada'" />
                                    </div>
                                    <p class="text-xs theme-text-muted mt-1">
                                        Diunggah {{ optional($versi->uploaded_at)->format('d M Y H:i') ?? '-' }}
                                        &bull; {{ $feedbackList->count() }} feedback
                                    </p>
                                </div>

                                <a href="{{ $fileUrl }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold flex-shrink-0">
                                    Buka Berkas
                                </a>
                            </div>

                            <div class="space-y-3">
                                @forelse($feedbackList as $feedback)
                                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="text-sm font-semibold theme-text-main">
                                                    {{ $feedback->dosen->user->nama ?? 'Dosen' }}
                                                </p>
                                                @if((int) $feedback->dosen_id === (int) session('dosen_user.dosen_id'))
                                                    <x-admin.status-badge variant="gold" label="Feedback Saya" />
                                                @endif
                                            </div>
                                            <span class="text-xs theme-text-muted">
                                                {{ optional($feedback->created_at)->format('d M Y H:i') ?? '-' }}
                                            </span>
                                        </div>

                                        @if($feedback->halaman || $feedback->posisi_anotasi)
                                            <div class="flex flex-wrap gap-2 mt-2">
                                                @if($feedback->halaman)
                                                    <x-admin.status-badge variant="info" :label="'Halaman ' . $feedback->halaman" />
                                                @endif
                                                @if($feedback->posisi_anotasi)
                                                    <x-admin.status-badge variant="neutral" :label="'Posisi: ' . $feedback->posisi_anotasi" />
                                                @endif
                                            </div>
                                        @endif

                                        <p class="text-sm theme-text-main mt-2.5 leading-relaxed">{{ $feedback->komentar }}</p>
                                    </div>
                                @empty
                                    <div class="rounded-xl border theme-border theme-bg-variant p-4 text-xs sm:text-sm theme-text-muted">
                                        Belum ada feedback pada versi ini.
                                    </div>
                                @endforelse
                            </div>

                            <details class="rounded-xl border theme-border theme-bg-variant p-4" {{ (string) old('versi_id') === (string) $versi->versi_id ? 'open' : '' }}>
                                <summary class="cursor-pointer font-semibold text-sm text-[var(--color-primary)] min-h-[44px] flex items-center">
                                    Tambah Feedback untuk Versi {{ $versi->nomor_versi }}
                                </summary>

                                <form method="POST" action="{{ route('dosen.dokumen.feedback.store') }}" class="mt-4 space-y-4">
                                    @csrf
                                    <input type="hidden" name="versi_id" value="{{ $versi->versi_id }}">

                                    <div>
                                        <label for="komentar_v_{{ $versi->versi_id }}" class="block text-sm font-semibold theme-text-main mb-2">
                                            Komentar Feedback <span class="text-[var(--color-danger-text)]">*</span>
                                        </label>
                                        <textarea id="komentar_v_{{ $versi->versi_id }}"
                                                  name="komentar"
                                                  rows="3"
                                                  required
                                                  placeholder="Tuliskan catatan revisi atau evaluasi dokumen..."
                                                  class="w-full px-4 py-3 rounded-xl border theme-input text-sm">{{ (string) old('versi_id') === (string) $versi->versi_id ? old('komentar') : '' }}</textarea>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label for="halaman_v_{{ $versi->versi_id }}" class="block text-sm font-semibold theme-text-main mb-2">
                                                Halaman (Opsional)
                                            </label>
                                            <input id="halaman_v_{{ $versi->versi_id }}"
                                                   type="number"
                                                   min="1"
                                                   name="halaman"
                                                   value="{{ (string) old('versi_id') === (string) $versi->versi_id ? old('halaman') : '' }}"
                                                   placeholder="Contoh: 12"
                                                   class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                                        </div>

                                        <div>
                                            <label for="posisi_v_{{ $versi->versi_id }}" class="block text-sm font-semibold theme-text-main mb-2">
                                                Posisi Anotasi (Opsional)
                                            </label>
                                            <input id="posisi_v_{{ $versi->versi_id }}"
                                                   type="text"
                                                   name="posisi_anotasi"
                                                   value="{{ (string) old('versi_id') === (string) $versi->versi_id ? old('posisi_anotasi') : '' }}"
                                                   placeholder="Contoh: Paragraf 2 / Bab 3"
                                                   class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                                        </div>
                                    </div>

                                    <button type="submit" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                                        Kirim Feedback
                                    </button>
                                </form>
                            </details>
                        </div>
                    @empty
                        <x-admin.empty-state
                            title="Belum ada versi dokumen"
                            description="Mahasiswa belum mengunggah berkas versi pada dokumen ini." />
                    @endforelse
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="text-lg font-bold theme-text-main">Profil Mahasiswa</h2>

                <div class="mt-4 flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-[#082E6B] border border-[#D4A64A] text-white flex items-center justify-center font-bold text-base flex-shrink-0">
                        {{ strtoupper(substr($user->nama ?? 'M', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold theme-text-main truncate">{{ $user->nama ?? '-' }}</p>
                        <p class="text-xs theme-text-muted truncate">{{ $user->email ?? '-' }}</p>
                    </div>
                </div>

                <div class="mt-4 space-y-3 text-sm">
                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                        <p class="text-xs font-semibold theme-text-muted">NIM &amp; Prodi</p>
                        <p class="mt-1 font-semibold theme-text-main">
                            {{ $mahasiswa->nim ?? '-' }} &bull; {{ $mahasiswa->prodi ?? '-' }}
                        </p>
                        <p class="text-xs theme-text-muted mt-0.5">Angkatan {{ $mahasiswa->angkatan ?? '-' }}</p>
                    </div>

                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                        <p class="text-xs font-semibold theme-text-muted">Judul / Topik TA</p>
                        <p class="mt-1 font-semibold theme-text-main leading-relaxed">{{ $taTitle ?: '-' }}</p>
                    </div>
                </div>

                @if($bimbingan)
                    <a href="{{ route('dosen.mahasiswa-bimbingan.show', $bimbingan->bimbingan_id) }}"
                       class="mt-4 w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Lihat Profil Bimbingan
                    </a>
                @endif
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="text-lg font-bold theme-text-main">Ringkasan Dokumen</h2>

                <div class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between py-2 border-b theme-border">
                        <span class="theme-text-muted">Total Versi</span>
                        <span class="font-bold theme-text-main">{{ $totalVersi }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b theme-border">
                        <span class="theme-text-muted">Total Feedback</span>
                        <span class="font-bold theme-text-main">{{ $totalFeedback }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="theme-text-muted">Feedback Saya</span>
                        <span class="font-bold text-[var(--color-primary)]">{{ $feedbackSaya }}</span>
                    </div>
                </div>
            </x-admin.card>
        </div>
    </div>
</div>
@endsection
