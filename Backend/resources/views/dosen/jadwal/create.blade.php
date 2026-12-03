@extends('layout.dosen')

@section('title', 'Buat Jadwal Bimbingan - Portal Dosen TAssist')

@section('content')
<div class="space-y-6">
    <x-admin.card padding="p-5 sm:p-6">
        <a href="{{ route('dosen.jadwal.index') }}"
           class="inline-flex items-center gap-1.5 text-xs sm:text-sm text-[var(--color-primary)] font-semibold hover:underline mb-3 py-1">
            &larr; Kembali ke daftar jadwal
        </a>

        <div class="mb-2">
            <x-admin.status-badge variant="gold" label="Buat Jadwal" />
        </div>

        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
            Buat Jadwal Bimbingan
        </h1>

        <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
            Ajukan jadwal bimbingan baru kepada mahasiswa bimbingan aktif. Mahasiswa akan menerima notifikasi untuk konfirmasi.
        </p>
    </x-admin.card>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2">
            <x-admin.card padding="p-5 sm:p-6">
                @if($bimbinganAktif->isEmpty())
                    <x-admin.empty-state
                        title="Belum ada mahasiswa bimbingan aktif"
                        description="Jadwal hanya dapat dibuat jika Anda memiliki mahasiswa bimbingan dengan status aktif."
                    />
                @else
                    <div class="mb-5">
                        <h2 class="font-bold text-lg theme-text-main">Form Jadwal Bimbingan</h2>
                        <p class="text-xs sm:text-sm theme-text-muted mt-0.5">
                            Lengkapi tanggal, waktu, mode, dan catatan pertemuan.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('dosen.jadwal.store') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label for="jadwal_bimbingan_id" class="block text-sm mb-1.5 theme-text-main font-medium">
                                Mahasiswa Bimbingan <span class="text-[var(--color-error-text)]">*</span>
                            </label>
                            <select id="jadwal_bimbingan_id" name="bimbingan_id" required class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                                <option value="">Pilih mahasiswa bimbingan</option>
                                @foreach($bimbinganAktif as $bimbingan)
                                    @php
                                        $mahasiswa = $bimbingan->mahasiswa;
                                        $user = $mahasiswa?->user;
                                        $label = ($user->nama ?? '-') . ' - ' . ($mahasiswa->nim ?? '-') . ' - ' . ($mahasiswa->prodi ?? '-');
                                    @endphp
                                    <option value="{{ $bimbingan->bimbingan_id }}" {{ (string) old('bimbingan_id', $selectedBimbinganId) === (string) $bimbingan->bimbingan_id ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="jadwal_tanggal" class="block text-sm mb-1.5 theme-text-main font-medium">
                                Tanggal <span class="text-[var(--color-error-text)]">*</span>
                            </label>
                            <input id="jadwal_tanggal" type="date" name="tanggal" value="{{ old('tanggal') }}" required class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="jadwal_mulai" class="block text-sm mb-1.5 theme-text-main font-medium">
                                    Waktu Mulai <span class="text-[var(--color-error-text)]">*</span>
                                </label>
                                <input id="jadwal_mulai" type="time" name="waktu_mulai" value="{{ old('waktu_mulai') }}" required class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                            </div>

                            <div>
                                <label for="jadwal_selesai" class="block text-sm mb-1.5 theme-text-main font-medium">
                                    Waktu Selesai <span class="text-[var(--color-error-text)]">*</span>
                                </label>
                                <input id="jadwal_selesai" type="time" name="waktu_selesai" value="{{ old('waktu_selesai') }}" required class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                            </div>
                        </div>

                        <div>
                            <label for="jadwal_mode" class="block text-sm mb-1.5 theme-text-main font-medium">
                                Mode Bimbingan <span class="text-[var(--color-error-text)]">*</span>
                            </label>
                            <select id="jadwal_mode" name="mode" required class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                                <option value="">Pilih mode</option>
                                <option value="online" {{ old('mode') === 'online' ? 'selected' : '' }}>Online</option>
                                <option value="offline" {{ old('mode') === 'offline' ? 'selected' : '' }}>Offline</option>
                            </select>
                        </div>

                        <div>
                            <label for="jadwal_catatan" class="block text-sm mb-1.5 theme-text-main font-medium">
                                Catatan
                            </label>
                            <textarea id="jadwal_catatan" name="catatan" rows="4" placeholder="Contoh: Bahas revisi Bab 2 dan bawa dokumen terbaru..." class="w-full px-4 py-2.5 rounded-xl border theme-input text-sm">{{ old('catatan') }}</textarea>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row gap-3 pt-2">
                            <a href="{{ route('dosen.jadwal.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                                Batal
                            </a>
                            <button type="submit" class="px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                                Simpan Jadwal
                            </button>
                        </div>
                    </form>
                @endif
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="font-bold text-lg theme-text-main mb-4">Ringkasan</h2>
                <div class="space-y-3">
                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs theme-text-muted">Mahasiswa Aktif</p>
                        <p class="text-2xl font-bold theme-text-main mt-1">{{ $bimbinganAktif->count() }}</p>
                    </div>

                    <div class="rounded-xl border theme-border theme-bg-variant p-4">
                        <p class="text-xs theme-text-muted">Status Jadwal Baru</p>
                        <p class="font-semibold text-sm theme-text-main mt-1">Menunggu konfirmasi mahasiswa</p>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="font-bold text-lg theme-text-main mb-3">Catatan Penggunaan</h2>
                <div class="space-y-2.5 text-xs sm:text-sm theme-text-muted leading-relaxed">
                    <p>Jadwal yang dibuat dosen tersimpan dengan status menunggu konfirmasi.</p>
                    <p>Mahasiswa menerima notifikasi dan dapat meninjau jadwal dari aplikasi Mobile.</p>
                    <p>Gunakan kolom catatan untuk menuliskan agenda bimbingan secara ringkas.</p>
                </div>
            </x-admin.card>
        </div>
    </div>
</div>
@endsection
