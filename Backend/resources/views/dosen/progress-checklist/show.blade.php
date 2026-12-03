@extends('layout.dosen')

@section('title', 'Detail Progres & Checklist - Portal Dosen TAssist')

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
                <a href="{{ route('dosen.progress-checklist.index') }}"
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm text-[var(--color-primary)] font-semibold hover:underline mb-3 py-1">
                    &larr; Kembali ke progres &amp; checklist
                </a>

                <div class="mb-2">
                    <x-admin.status-badge variant="gold" label="Progres & Checklist" />
                </div>

                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
                    Detail Progres &amp; Checklist
                </h1>

                <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
                    Perbarui persentase capaian tugas akhir mahasiswa dan kelola daftar checklist target bimbingan.
                </p>
            </div>

            <div class="flex-shrink-0">
                <x-admin.status-badge :status="$bimbingan->status_bimbingan" />
            </div>
        </div>
    </x-admin.card>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <x-admin.card padding="p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div class="flex items-start gap-4 min-w-0">
                        <div class="w-12 h-12 rounded-xl bg-[#082E6B] border border-[#D4A64A] text-white flex items-center justify-center font-bold text-base flex-shrink-0">
                            {{ strtoupper(substr($user->nama ?? 'M', 0, 1)) }}
                        </div>

                        <div class="min-w-0">
                            <h2 class="text-lg sm:text-xl font-bold theme-text-main">{{ $user->nama ?? '-' }}</h2>
                            <p class="text-xs sm:text-sm theme-text-muted mt-0.5">
                                {{ $mahasiswa->nim ?? '-' }}
                                &bull; {{ $mahasiswa->prodi ?? '-' }}
                                &bull; Angkatan {{ $mahasiswa->angkatan ?? '-' }}
                            </p>
                            <p class="text-sm theme-text-main font-medium mt-2 leading-relaxed">
                                {{ $taTitle ?: 'Judul / topik TA belum dicantumkan.' }}
                            </p>
                        </div>
                    </div>

                    <div class="sm:text-right flex-shrink-0">
                        <p class="text-xs font-semibold theme-text-muted">Progres Saat Ini</p>
                        <p class="text-2xl sm:text-3xl font-bold text-[var(--color-primary)] mt-1">
                            {{ number_format($progressValue, 0) }}%
                        </p>
                    </div>
                </div>

                <div class="mt-4">
                    <div class="h-2.5 rounded-full overflow-hidden tassist-progress-track">
                        <div class="h-full rounded-full tassist-progress-fill" style="width: {{ max(0, min(100, $progressValue)) }}%"></div>
                    </div>
                    <p class="text-xs theme-text-muted mt-2">
                        Status terbaru: <span class="font-semibold theme-text-main">{{ $latestProgress->status_progress ?? 'Belum ada pembaruan' }}</span>
                    </p>
                </div>
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="text-lg font-bold theme-text-main">Perbarui Progres Bimbingan</h2>
                <p class="text-xs sm:text-sm theme-text-muted mt-1">
                    Simpan pembaruan persentase capaian dan status tahapan terbaru mahasiswa.
                </p>

                <form method="POST" action="{{ route('dosen.progress-checklist.progress.store', $bimbingan->bimbingan_id) }}" class="mt-5 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="persentaseProgress" class="block text-sm font-semibold theme-text-main mb-2">
                                Persentase Progres (0 - 100) <span class="text-[var(--color-danger-text)]">*</span>
                            </label>
                            <input id="persentaseProgress"
                                   type="number"
                                   step="0.1"
                                   min="0"
                                   max="100"
                                   name="persentase"
                                   value="{{ old('persentase', $progressValue) }}"
                                   required
                                   class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                        </div>

                        <div>
                            <label for="statusProgressInput" class="block text-sm font-semibold theme-text-main mb-2">
                                Status Tahapan <span class="text-[var(--color-danger-text)]">*</span>
                            </label>
                            <input id="statusProgressInput"
                                   type="text"
                                   name="status_progress"
                                   value="{{ old('status_progress', $latestProgress->status_progress ?? '') }}"
                                   required
                                   placeholder="Contoh: Bab 2 Tinjauan Pustaka Selesai"
                                   class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="catatanProgress" class="block text-sm font-semibold theme-text-main mb-2">
                            Catatan Evaluasi (Opsional)
                        </label>
                        <textarea id="catatanProgress"
                                  name="catatan"
                                  rows="3"
                                  placeholder="Tuliskan catatan perkembangan atau arahan untuk mahasiswa..."
                                  class="w-full px-4 py-3 rounded-xl border theme-input text-sm">{{ old('catatan', '') }}</textarea>
                    </div>

                    <button type="submit" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                        Simpan Pembaruan Progres
                    </button>
                </form>
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="text-lg font-bold theme-text-main">Tambah Item Checklist</h2>
                <p class="text-xs sm:text-sm theme-text-muted mt-1">
                    Tambahkan target pekerjaan spesifik yang harus diselesaikan mahasiswa pada tahap ini.
                </p>

                <form method="POST" action="{{ route('dosen.progress-checklist.checklist.store', $bimbingan->bimbingan_id) }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label for="namaItemBaru" class="block text-sm font-semibold theme-text-main mb-2">
                            Nama Item Checklist <span class="text-[var(--color-danger-text)]">*</span>
                        </label>
                        <input id="namaItemBaru"
                               type="text"
                               name="nama_item"
                               value="{{ old('nama_item') }}"
                               required
                               placeholder="Contoh: Lengkapi rancangan arsitektur sistem"
                               class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                    </div>

                    <div>
                        <label for="catatanChecklistBaru" class="block text-sm font-semibold theme-text-main mb-2">
                            Catatan Checklist (Opsional)
                        </label>
                        <textarea id="catatanChecklistBaru"
                                  name="catatan"
                                  rows="2"
                                  placeholder="Keterangan tambahan target checklist..."
                                  class="w-full px-4 py-3 rounded-xl border theme-input text-sm">{{ old('catatan') }}</textarea>
                    </div>

                    <div class="flex items-center gap-3 min-h-[44px]">
                        <input type="hidden" name="is_selesai" value="0">
                        <input id="isSelesaiBaru"
                               type="checkbox"
                               name="is_selesai"
                               value="1"
                               {{ old('is_selesai') ? 'checked' : '' }}
                               class="w-5 h-5 rounded border theme-border text-[var(--color-primary)]">
                        <label for="isSelesaiBaru" class="text-sm font-medium theme-text-main cursor-pointer">
                            Tandai item ini sudah selesai
                        </label>
                    </div>

                    <button type="submit" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                        Tambah Checklist
                    </button>
                </form>
            </x-admin.card>

            <x-admin.card padding="p-0" class="overflow-hidden">
                <div class="p-5 sm:p-6 border-b theme-border">
                    <h2 class="text-lg font-bold theme-text-main">Daftar Checklist Saat Ini</h2>
                    <p class="text-xs sm:text-sm theme-text-muted mt-1">
                        Perbarui status penyelesaian, ubah keterangan item, atau hapus checklist yang tidak diperlukan.
                    </p>
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    @forelse($latestChecklist as $checklist)
                        <div class="rounded-xl border theme-border theme-bg-variant p-4 sm:p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-admin.status-badge
                                    :variant="$checklist->is_selesai ? 'success' : 'warning'"
                                    :label="$checklist->is_selesai ? 'Selesai' : 'Belum Selesai'" />
                                @if($checklist->tanggal_selesai)
                                    <span class="text-xs theme-text-muted">
                                        Selesai {{ \Carbon\Carbon::parse($checklist->tanggal_selesai)->format('d M Y') }}
                                    </span>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('dosen.progress-checklist.checklist.update', $checklist->checklist_id) }}" class="space-y-3">
                                @csrf
                                @method('PUT')

                                <div>
                                    <label for="checklist_nama_{{ $checklist->checklist_id }}" class="block text-xs font-semibold theme-text-muted mb-1.5">
                                        Nama Item
                                    </label>
                                    <input id="checklist_nama_{{ $checklist->checklist_id }}"
                                           type="text"
                                           name="nama_item"
                                           value="{{ $checklist->nama_item }}"
                                           required
                                           class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                                </div>

                                <div>
                                    <label for="checklist_catatan_{{ $checklist->checklist_id }}" class="block text-xs font-semibold theme-text-muted mb-1.5">
                                        Catatan
                                    </label>
                                    <textarea id="checklist_catatan_{{ $checklist->checklist_id }}"
                                              name="catatan"
                                              rows="2"
                                              class="w-full px-4 py-2.5 rounded-xl border theme-input text-sm">{{ $checklist->catatan }}</textarea>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                                    <div class="flex items-center gap-3 min-h-[44px]">
                                        <input type="hidden" name="is_selesai" value="0">
                                        <input id="checklist_done_{{ $checklist->checklist_id }}"
                                               type="checkbox"
                                               name="is_selesai"
                                               value="1"
                                               {{ $checklist->is_selesai ? 'checked' : '' }}
                                               class="w-5 h-5 rounded border theme-border text-[var(--color-primary)]">
                                        <label for="checklist_done_{{ $checklist->checklist_id }}" class="text-sm font-medium theme-text-main cursor-pointer">
                                            Tandai selesai
                                        </label>
                                    </div>

                                    <button type="submit" class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>

                            <form method="POST"
                                  action="{{ route('dosen.progress-checklist.checklist.destroy', $checklist->checklist_id) }}"
                                  onsubmit="return confirm('Hapus checklist ini?')"
                                  class="pt-2 border-t theme-border flex justify-end">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] tassist-danger-btn text-xs sm:text-sm font-semibold">
                                    Hapus Item
                                </button>
                            </form>
                        </div>
                    @empty
                        <x-admin.empty-state
                            title="Belum ada item checklist"
                            description="Tambahkan item checklist pada formulir di atas untuk mulai memantau target mahasiswa." />
                    @endforelse
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="text-lg font-bold theme-text-main">Ringkasan Progres</h2>

                <div class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between py-2 border-b theme-border">
                        <span class="theme-text-muted">Progres Terbaru</span>
                        <span class="font-bold text-[var(--color-primary)]">{{ number_format($progressValue, 0) }}%</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b theme-border">
                        <span class="theme-text-muted">Total Checklist</span>
                        <span class="font-bold theme-text-main">{{ $checklistSummary['total'] }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b theme-border">
                        <span class="theme-text-muted">Checklist Selesai</span>
                        <span class="font-bold text-[var(--color-success-text)]">{{ $checklistSummary['selesai'] }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="theme-text-muted">Riwayat Pembaruan</span>
                        <span class="font-bold theme-text-main">{{ $progressHistory->count() }}</span>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="text-lg font-bold theme-text-main">Riwayat Progres</h2>

                <div class="mt-4 space-y-3">
                    @forelse($progressHistory as $progress)
                        <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-[var(--color-primary)]">
                                    {{ number_format((float) $progress->persentase, 0) }}%
                                </span>
                                <span class="text-xs theme-text-muted">
                                    {{ optional($progress->updated_at ?? $progress->created_at)->format('d M Y H:i') ?? '-' }}
                                </span>
                            </div>
                            <p class="text-sm font-semibold theme-text-main mt-1">
                                {{ $progress->status_progress ?? '-' }}
                            </p>
                            @if($progress->catatan)
                                <p class="text-xs theme-text-muted mt-1 leading-relaxed">
                                    {{ $progress->catatan }}
                                </p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs sm:text-sm theme-text-muted">
                            Belum ada riwayat pembaruan progres.
                        </p>
                    @endforelse
                </div>
            </x-admin.card>

            <x-admin.card padding="p-5 sm:p-6">
                <h2 class="text-lg font-bold theme-text-main">Akses Cepat</h2>

                <div class="mt-4 space-y-2.5">
                    <a href="{{ route('dosen.mahasiswa-bimbingan.show', $bimbingan->bimbingan_id) }}"
                       class="w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Profil Mahasiswa Bimbingan
                    </a>

                    <a href="{{ route('dosen.jadwal.create', ['bimbingan_id' => $bimbingan->bimbingan_id]) }}"
                       class="w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Buat Jadwal Bimbingan
                    </a>

                    <a href="{{ route('dosen.dokumen.index', ['bimbingan_id' => $bimbingan->bimbingan_id]) }}"
                       class="w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Lihat Dokumen TA
                    </a>
                </div>
            </x-admin.card>
        </div>
    </div>
</div>
@endsection
