@extends('layout.dosen')

@section('title', 'Dokumen & Feedback - Portal Dosen TAssist')

@section('content')
<div class="space-y-6">
    <x-admin.card padding="p-5 sm:p-6">
        <x-admin.status-badge variant="gold" label="Dokumen" class="mb-3" />
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
            Dokumen &amp; Feedback
        </h1>
        <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
            Periksa dokumen tugas akhir mahasiswa bimbingan, buka berkas terbaru, dan berikan umpan balik per versi.
        </p>
    </x-admin.card>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-admin.card padding="p-5">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Total Dokumen</p>
            <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-1.5">{{ $stats['total_dokumen'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Dokumen mahasiswa</p>
        </x-admin.card>

        <x-admin.card padding="p-5">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Total Versi</p>
            <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-1.5">{{ $stats['total_versi'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Riwayat unggahan versi</p>
        </x-admin.card>

        <x-admin.card padding="p-5">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Feedback Saya</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-success-text)] mt-1.5">{{ $stats['feedback_saya'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Komentar yang diberikan</p>
        </x-admin.card>

        <x-admin.card padding="p-5">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Belum Feedback</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-warning-text)] mt-1.5">{{ $stats['dokumen_belum_feedback'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Perlu ditinjau</p>
        </x-admin.card>
    </div>

    <x-admin.filter-bar :action="route('dosen.dokumen.index')">
        <div class="relative flex-1 min-w-[220px]">
            <label for="searchDokumenDosen" class="sr-only">Cari dokumen</label>
            <input id="searchDokumenDosen"
                   type="search"
                   name="search"
                   value="{{ $search }}"
                   placeholder="Cari judul dokumen, jenis, nama, NIM, atau prodi..."
                   class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
        </div>

        <div class="w-full sm:w-auto sm:min-w-[220px]">
            <label for="bimbinganDokumenDosen" class="sr-only">Filter mahasiswa bimbingan</label>
            <select id="bimbinganDokumenDosen" name="bimbingan_id" class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                <option value="">Semua Mahasiswa</option>
                @foreach($bimbinganList as $bimbingan)
                    @php
                        $mahasiswa = $bimbingan->mahasiswa;
                        $user = $mahasiswa?->user;
                    @endphp
                    <option value="{{ $bimbingan->bimbingan_id }}" {{ (string) $bimbinganId === (string) $bimbingan->bimbingan_id ? 'selected' : '' }}>
                        {{ $user->nama ?? '-' }} - {{ $mahasiswa->nim ?? '-' }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
            Filter
        </button>

        @if($search || $bimbinganId)
            <a href="{{ route('dosen.dokumen.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                Atur Ulang
            </a>
        @endif
    </x-admin.filter-bar>

    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="p-5 sm:p-6 border-b theme-border">
            <h2 class="font-bold text-lg theme-text-main">Daftar Dokumen</h2>
            <p class="text-xs sm:text-sm theme-text-muted mt-1">
                Dokumen tugas akhir yang diunggah oleh mahasiswa bimbingan Anda.
            </p>
        </div>

        <div class="p-4 sm:p-5 space-y-4">
            @forelse($dokumen as $item)
                @php
                    $bimbingan = $item->bimbingan;
                    $mahasiswa = $bimbingan?->mahasiswa;
                    $user = $mahasiswa?->user;
                    $versiTerbaru = $item->versiTerbaru;
                    $totalVersi = $item->versiDokumen->count();
                    $totalFeedback = $item->versiDokumen->sum(fn($v) => $v->feedbackDokumen->count());
                    $feedbackSaya = $item->versiDokumen->sum(fn($v) => $v->feedbackDokumen->where('dosen_id', session('dosen_user.dosen_id'))->count());
                @endphp

                <div class="rounded-xl border theme-border p-4 sm:p-5 hover:bg-[var(--color-hover)] transition">
                    <div class="flex flex-col xl:flex-row xl:items-start xl:justify-between gap-5">
                        <div class="flex items-start gap-4 flex-1 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-[#082E6B] border border-[#D4A64A] text-white flex items-center justify-center font-bold text-sm flex-shrink-0">
                                {{ strtoupper(substr($item->jenis_dokumen ?? 'D', 0, 1)) }}
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-bold text-base theme-text-main">{{ $item->judul_dokumen ?? '-' }}</h3>
                                    <x-admin.status-badge variant="info" :label="$item->jenis_dokumen ?? '-'" />
                                </div>

                                <p class="text-xs sm:text-sm theme-text-muted mt-1">
                                    {{ $user->nama ?? '-' }}
                                    &bull; {{ $mahasiswa->nim ?? '-' }}
                                    &bull; {{ $mahasiswa->prodi ?? '-' }}
                                </p>

                                @if($item->deskripsi)
                                    <p class="text-xs sm:text-sm theme-text-muted mt-2.5 line-clamp-2">
                                        {{ $item->deskripsi }}
                                    </p>
                                @endif

                                <div class="mt-3.5 grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                                        <p class="text-xs theme-text-muted font-semibold">Total Versi</p>
                                        <p class="text-sm font-bold mt-1 theme-text-main">{{ $totalVersi }}</p>
                                    </div>

                                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                                        <p class="text-xs theme-text-muted font-semibold">Total Feedback</p>
                                        <p class="text-sm font-bold mt-1 theme-text-main">{{ $totalFeedback }}</p>
                                    </div>

                                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                                        <p class="text-xs theme-text-muted font-semibold">Feedback Saya</p>
                                        <p class="text-sm font-bold mt-1 theme-text-main">{{ $feedbackSaya }}</p>
                                    </div>
                                </div>

                                @if($versiTerbaru)
                                    <p class="text-xs theme-text-muted mt-3">
                                        Versi terbaru: v{{ $versiTerbaru->nomor_versi }}
                                        &bull; {{ optional($versiTerbaru->uploaded_at)->format('d M Y H:i') ?? '-' }}
                                        &bull; Status: {{ ucfirst(str_replace('_', ' ', $versiTerbaru->status_versi ?? '-')) }}
                                    </p>
                                @else
                                    <p class="text-xs theme-text-muted mt-3">Belum ada versi dokumen.</p>
                                @endif
                            </div>
                        </div>

                        <div class="xl:w-52 flex flex-col gap-2 flex-shrink-0">
                            <a href="{{ route('dosen.dokumen.show', $item->dokumen_id) }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                                Tinjau Dokumen
                            </a>

                            @if($versiTerbaru)
                                <a href="{{ $signedFileUrls[$versiTerbaru->versi_id] ?? route('dokumen.file', $versiTerbaru->versi_id) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                                    Buka Berkas Terbaru
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <x-admin.empty-state
                    title="Belum ada dokumen"
                    description="Dokumen yang diunggah mahasiswa bimbingan akan muncul di halaman ini."
                />
            @endforelse
        </div>

        <x-admin.pagination :paginator="$dokumen" label="dokumen" />
    </x-admin.card>
</div>
@endsection
