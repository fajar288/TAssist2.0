@extends('layout.dosen')

@section('title', 'Mahasiswa Bimbingan - Portal Dosen TAssist')

@section('content')
<div class="space-y-6">
    <x-admin.card padding="p-5 sm:p-6">
        <x-admin.status-badge variant="gold" label="Mahasiswa" class="mb-3" />
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
            Mahasiswa Bimbingan
        </h1>
        <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
            Pantau seluruh mahasiswa bimbingan, cek progres terbaru, dan buka detail bimbingan.
        </p>
    </x-admin.card>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-admin.card padding="p-5">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Total Bimbingan</p>
            <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-1.5">{{ $stats['semua'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Semua mahasiswa bimbingan</p>
        </x-admin.card>

        <a href="{{ route('dosen.mahasiswa-bimbingan.index', ['status' => 'aktif']) }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Bimbingan Aktif</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-success-text)] mt-1.5">{{ $stats['aktif'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Sedang berjalan</p>
        </a>

        <x-admin.card padding="p-5">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Rata-rata Progres</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-primary)] mt-1.5">{{ $stats['rata_progress'] }}%</p>
            <p class="text-xs theme-text-muted mt-2">Dari pembaruan progres terbaru</p>
        </x-admin.card>
    </div>

    <x-admin.filter-bar :action="route('dosen.mahasiswa-bimbingan.index')">
        <div class="relative flex-1 min-w-[220px]">
            <label for="searchMhsDosen" class="sr-only">Cari mahasiswa bimbingan</label>
            <input id="searchMhsDosen"
                   type="search"
                   name="search"
                   value="{{ $search }}"
                   placeholder="Cari nama, NIM, prodi, judul TA, atau topik..."
                   class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
        </div>

        <div class="w-full sm:w-auto sm:min-w-[180px]">
            <label for="statusMhsDosen" class="sr-only">Filter status bimbingan</label>
            <select id="statusMhsDosen" name="status" class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                <option value="">Semua Status</option>
                <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="dibatalkan" {{ $status === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </div>

        <button type="submit" class="px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
            Cari
        </button>

        @if($search || $status)
            <a href="{{ route('dosen.mahasiswa-bimbingan.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                Atur Ulang
            </a>
        @endif
    </x-admin.filter-bar>

    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="p-5 sm:p-6 border-b theme-border">
            <h2 class="font-bold text-lg theme-text-main">Daftar Mahasiswa</h2>
            <p class="text-xs sm:text-sm theme-text-muted mt-1">
                Pilih Detail Mahasiswa untuk melihat ringkasan bimbingan, jadwal, dokumen, dan progres.
            </p>
        </div>

        <div class="p-4 sm:p-5 space-y-4">
            @forelse($bimbingan as $item)
                @php
                    $mahasiswa = $item->mahasiswa;
                    $user = $mahasiswa?->user;
                    $progress = $item->progresAktif;
                    $progressValue = $progress ? (float) $progress->persentase : 0;
                    $taTitle = $mahasiswa?->judul_ta ?: ($item->permohonan?->topik_ta ?: $mahasiswa?->topik_ta);
                @endphp

                <div class="rounded-xl border theme-border p-4 sm:p-5 hover:bg-[var(--color-hover)] transition">
                    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-5">
                        <div class="flex items-start gap-4 flex-1 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-[#082E6B] border border-[#D4A64A] text-white flex items-center justify-center font-bold text-sm flex-shrink-0">
                                {{ strtoupper(substr($user->nama ?? 'M', 0, 1)) }}
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-bold text-base theme-text-main">{{ $user->nama ?? '-' }}</h3>
                                    <x-admin.status-badge :status="$item->status_bimbingan" />
                                </div>

                                <p class="text-xs sm:text-sm theme-text-muted mt-1">
                                    {{ $mahasiswa->nim ?? '-' }}
                                    &bull; {{ $mahasiswa->prodi ?? '-' }}
                                    &bull; Angkatan {{ $mahasiswa->angkatan ?? '-' }}
                                </p>

                                <div class="mt-3.5 rounded-xl border theme-border theme-bg-variant p-4">
                                    <p class="text-xs font-semibold theme-text-muted">Judul / Topik TA</p>
                                    <p class="mt-1 text-sm theme-text-main font-medium line-clamp-2">
                                        {{ $taTitle ?: '-' }}
                                    </p>
                                </div>

                                <p class="text-xs theme-text-muted mt-3">
                                    Mulai bimbingan: {{ optional($item->tanggal_mulai)->format('d M Y') ?? '-' }}
                                </p>
                            </div>
                        </div>

                        <div class="xl:w-72 flex-shrink-0">
                            <div class="rounded-xl border theme-border theme-bg-variant p-4 mb-3">
                                <div class="flex items-center justify-between text-xs mb-2">
                                    <span class="theme-text-muted font-semibold">Progres</span>
                                    <span class="font-bold theme-text-main">{{ $progressValue }}%</span>
                                </div>

                                <div class="w-full h-2 rounded-full overflow-hidden tassist-progress-track">
                                    <div class="h-full tassist-progress-fill rounded-full" style="width: {{ min(100, max(0, $progressValue)) }}%"></div>
                                </div>

                                <p class="text-xs theme-text-muted mt-2">
                                    {{ $progress->status_progress ?? 'Belum ada progres' }}
                                </p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 gap-2">
                                <a href="{{ route('dosen.mahasiswa-bimbingan.show', $item->bimbingan_id) }}"
                                   class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                                    Detail Mahasiswa
                                </a>

                                <a href="{{ route('dosen.progress-checklist.show', $item->bimbingan_id) }}"
                                   class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                                    Kelola Progres
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <x-admin.empty-state
                    title="Belum ada mahasiswa bimbingan"
                    description="Mahasiswa akan muncul di daftar ini setelah permohonan bimbingan diterima."
                />
            @endforelse
        </div>

        <x-admin.pagination :paginator="$bimbingan" label="mahasiswa bimbingan" />
    </x-admin.card>
</div>
@endsection
