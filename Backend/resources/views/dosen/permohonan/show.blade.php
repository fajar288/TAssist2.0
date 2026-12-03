@extends('layout.dosen')

@section('title', 'Detail Permohonan - Portal Dosen TAssist')

@section('content')
<div class="space-y-6">
    <x-admin.card padding="p-5 sm:p-6">
        <div class="flex flex-col xl:flex-row xl:items-start xl:justify-between gap-4">
            <div>
                <a href="{{ route('dosen.permohonan.index') }}"
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm text-[var(--color-primary)] font-semibold hover:underline mb-3 py-1">
                    &larr; Kembali ke daftar permohonan
                </a>

                <div class="mb-2">
                    <x-admin.status-badge variant="gold" label="Detail Permohonan" />
                </div>

                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
                    Detail Permohonan Bimbingan
                </h1>

                <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
                    Periksa data mahasiswa dan topik TA sebelum menerima atau menolak permohonan bimbingan.
                </p>
            </div>

            <div class="flex-shrink-0">
                <x-admin.status-badge :status="$permohonan->status ?? 'menunggu'" />
            </div>
        </div>
    </x-admin.card>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <x-admin.card padding="p-5 sm:p-6">
                <div class="mb-5">
                    <h2 class="font-bold text-lg theme-text-main">Informasi Permohonan</h2>
                    <p class="text-xs sm:text-sm theme-text-muted mt-0.5">Data utama permohonan yang diajukan mahasiswa.</p>
                </div>

                <div class="space-y-4">
                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs font-semibold theme-text-muted">Topik TA</p>
                        <p class="mt-1.5 theme-text-main font-semibold leading-relaxed">
                            {{ $permohonan->topik_ta ?? '-' }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="rounded-xl border theme-border theme-bg-variant p-4">
                            <p class="text-xs font-semibold theme-text-muted">Tanggal Pengajuan</p>
                            <p class="mt-1.5 theme-text-main font-semibold">
                                {{ optional($permohonan->tanggal_pengajuan)->format('d M Y') ?? '-' }}
                            </p>
                        </div>

                        <div class="rounded-xl border theme-border theme-bg-variant p-4">
                            <p class="text-xs font-semibold theme-text-muted">Status</p>
                            <p class="mt-1.5 theme-text-main font-semibold">
                                {{ ucfirst($permohonan->status) }}
                            </p>
                        </div>
                    </div>

                    @if($permohonan->file_proposal)
                        <div class="rounded-xl border theme-border theme-bg-variant p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold theme-text-muted">Lampiran Proposal (PDF)</p>
                                <p class="mt-1 theme-text-main font-semibold text-sm truncate">
                                    {{ basename($permohonan->file_proposal) }}
                                </p>
                            </div>
                            <a href="{{ app(\App\Services\SignedUrlService::class)->proposalFileUrl($permohonan->permohonan_id) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] rounded-xl theme-badge-info text-xs font-semibold whitespace-nowrap">
                                Unduh Proposal
                            </a>
                        </div>
                    @endif

                    @if($permohonan->catatan_respons)
                        <div class="rounded-xl border theme-border theme-bg-variant p-4">
                            <p class="text-xs font-semibold theme-text-muted">Catatan Respons</p>
                            <p class="mt-1.5 text-sm theme-text-main leading-relaxed">
                                {{ $permohonan->catatan_respons }}
                            </p>
                        </div>
                    @endif

                    @if($permohonan->bimbingan)
                        <div class="rounded-xl border theme-alert-success p-4">
                            <p class="text-xs font-semibold">Data Bimbingan</p>
                            <p class="mt-1 text-sm font-semibold">
                                Bimbingan aktif sejak {{ optional($permohonan->bimbingan->tanggal_mulai)->format('d M Y') ?? '-' }}
                            </p>
                        </div>
                    @endif
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="font-bold text-lg theme-text-main mb-4">Data Mahasiswa</h2>

                <div class="flex items-center gap-3.5 mb-5">
                    <div class="w-12 h-12 rounded-xl bg-[#082E6B] border border-[#D4A64A] text-white flex items-center justify-center font-bold text-base flex-shrink-0">
                        {{ strtoupper(substr($permohonan->mahasiswa->user->nama ?? 'M', 0, 1)) }}
                    </div>

                    <div class="min-w-0">
                        <p class="font-bold theme-text-main truncate">
                            {{ $permohonan->mahasiswa->user->nama ?? '-' }}
                        </p>
                        <p class="text-xs sm:text-sm theme-text-muted truncate">
                            {{ $permohonan->mahasiswa->user->email ?? '-' }}
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                        <p class="text-xs theme-text-muted font-semibold">NIM</p>
                        <p class="font-semibold text-sm theme-text-main mt-0.5">{{ $permohonan->mahasiswa->nim ?? '-' }}</p>
                    </div>

                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                        <p class="text-xs theme-text-muted font-semibold">Program Studi</p>
                        <p class="font-semibold text-sm theme-text-main mt-0.5">{{ $permohonan->mahasiswa->prodi ?? '-' }}</p>
                    </div>

                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                        <p class="text-xs theme-text-muted font-semibold">Angkatan</p>
                        <p class="font-semibold text-sm theme-text-main mt-0.5">{{ $permohonan->mahasiswa->angkatan ?? '-' }}</p>
                    </div>
                </div>
            </x-admin.card>

            @if($permohonan->status === 'menunggu')
                <x-admin.card padding="p-5 sm:p-6">
                    <h2 class="font-bold text-lg theme-text-main mb-1.5">Aksi Permohonan</h2>
                    <p class="text-xs sm:text-sm theme-text-muted mb-4">
                        Terima untuk mengaktifkan bimbingan, atau tolak dengan alasan yang jelas.
                    </p>

                    <form method="POST"
                          action="{{ route('dosen.permohonan.terima', $permohonan->permohonan_id) }}"
                          onsubmit="return confirm('Terima permohonan bimbingan ini?')"
                          class="mb-4">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="w-full px-4 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                            Terima Permohonan
                        </button>
                    </form>

                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="font-semibold text-sm theme-text-main mb-3">Tolak Permohonan</p>

                        <form method="POST"
                              action="{{ route('dosen.permohonan.tolak', $permohonan->permohonan_id) }}"
                              class="space-y-3">
                            @csrf
                            @method('PUT')

                            <label for="catatan_tolak_detail" class="sr-only">Alasan penolakan</label>
                            <textarea id="catatan_tolak_detail"
                                      name="catatan_respons"
                                      rows="4"
                                      required
                                      placeholder="Tulis alasan penolakan..."
                                      class="w-full px-3.5 py-2.5 rounded-xl border theme-input text-sm"></textarea>

                            <button type="submit" class="w-full px-4 py-2.5 min-h-[44px] tassist-danger-btn text-sm font-semibold">
                                Tolak Permohonan
                            </button>
                        </form>
                    </div>
                </x-admin.card>
            @else
                <x-admin.card padding="p-5 sm:p-6">
                    <h2 class="font-bold text-lg theme-text-main mb-1.5">Status Aksi</h2>
                    <p class="text-sm theme-text-muted">
                        Permohonan ini sudah diproses, sehingga tidak tersedia aksi lanjutan.
                    </p>
                </x-admin.card>
            @endif
        </div>
    </div>
</div>
@endsection
