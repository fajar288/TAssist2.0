@extends('layout.dosen')

@section('title', 'Jadwal Bimbingan - Portal Dosen TAssist')

@section('content')
<div class="space-y-6">
    <x-admin.card padding="p-5 sm:p-6">
        <div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-5">
            <div>
                <x-admin.status-badge variant="gold" label="Jadwal" class="mb-3" />
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
                    Jadwal Bimbingan
                </h1>
                <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
                    Kelola jadwal bimbingan, konfirmasi pengajuan mahasiswa, atau buat jadwal baru untuk mahasiswa aktif.
                </p>
            </div>

            <a href="{{ route('dosen.jadwal.create') }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold whitespace-nowrap">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Buat Jadwal
            </a>
        </div>
    </x-admin.card>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('dosen.jadwal.index') }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Semua</p>
            <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-1.5">{{ $stats['semua'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Total jadwal bimbingan</p>
        </a>

        <a href="{{ route('dosen.jadwal.index', ['status' => 'menunggu']) }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Menunggu</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-warning-text)] mt-1.5">{{ $stats['menunggu'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Perlu konfirmasi</p>
        </a>

        <a href="{{ route('dosen.jadwal.index', ['status' => 'dikonfirmasi']) }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Dikonfirmasi</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-success-text)] mt-1.5">{{ $stats['dikonfirmasi'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Jadwal disetujui</p>
        </a>

        <a href="{{ route('dosen.jadwal.index', ['status' => 'ditolak']) }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Ditolak</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-error-text)] mt-1.5">{{ $stats['ditolak'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Jadwal tidak disetujui</p>
        </a>
    </div>

    <x-admin.filter-bar :action="route('dosen.jadwal.index')">
        <div class="relative flex-1 min-w-[220px]">
            <label for="searchJadwalDosen" class="sr-only">Cari jadwal bimbingan</label>
            <input id="searchJadwalDosen"
                   type="search"
                   name="search"
                   value="{{ $search }}"
                   placeholder="Cari nama, NIM, prodi, judul TA, atau catatan..."
                   class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
        </div>

        <div class="w-full sm:w-auto sm:min-w-[180px]">
            <label for="statusJadwalDosen" class="sr-only">Filter status jadwal</label>
            <select id="statusJadwalDosen" name="status" class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                <option value="">Semua Status</option>
                <option value="menunggu" {{ $status === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                <option value="dikonfirmasi" {{ $status === 'dikonfirmasi' ? 'selected' : '' }}>Dikonfirmasi</option>
                <option value="ditolak" {{ $status === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            </select>
        </div>

        <button type="submit" class="px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
            Filter
        </button>

        @if($search || $status)
            <a href="{{ route('dosen.jadwal.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                Atur Ulang
            </a>
        @endif
    </x-admin.filter-bar>

    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="p-5 sm:p-6 border-b theme-border">
            <h2 class="font-bold text-lg theme-text-main">Daftar Jadwal</h2>
            <p class="text-xs sm:text-sm theme-text-muted mt-1">
                Jadwal bimbingan dari dosen maupun mahasiswa yang membutuhkan konfirmasi.
            </p>
        </div>

        <div class="p-4 sm:p-5 space-y-4">
            @forelse($jadwal as $item)
                @php
                    $mahasiswa = $item->bimbingan?->mahasiswa;
                    $user = $mahasiswa?->user;
                    $canKonfirmasi = $item->status_konfirmasi === 'menunggu'
                        && (int) $item->pengaju_user_id !== (int) session('dosen_user.user_id');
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
                                    <x-admin.status-badge :status="$item->status_konfirmasi ?? 'menunggu'" />
                                </div>

                                <p class="text-xs sm:text-sm theme-text-muted mt-1">
                                    {{ $mahasiswa->nim ?? '-' }}
                                    &bull; {{ $mahasiswa->prodi ?? '-' }}
                                    &bull; Pengaju: {{ $item->pengaju->nama ?? '-' }} ({{ $item->pengaju->role ?? '-' }})
                                </p>

                                <div class="mt-3.5 grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                                        <p class="text-xs theme-text-muted font-semibold">Tanggal</p>
                                        <p class="text-sm font-semibold mt-1 theme-text-main">
                                            {{ optional($item->tanggal)->format('d M Y') ?? '-' }}
                                        </p>
                                    </div>

                                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                                        <p class="text-xs theme-text-muted font-semibold">Waktu</p>
                                        <p class="text-sm font-semibold mt-1 theme-text-main">
                                            {{ substr($item->waktu_mulai, 0, 5) }} - {{ substr($item->waktu_selesai, 0, 5) }}
                                        </p>
                                    </div>

                                    <div class="rounded-xl border theme-border theme-bg-variant p-3.5">
                                        <p class="text-xs theme-text-muted font-semibold">Mode</p>
                                        <p class="text-sm font-semibold mt-1 theme-text-main">
                                            {{ ucfirst($item->mode) }}
                                        </p>
                                    </div>
                                </div>

                                @if($item->catatan)
                                    <div class="mt-3 rounded-xl border theme-border theme-bg-variant p-3.5">
                                        <p class="text-xs theme-text-muted font-semibold">Catatan</p>
                                        <p class="text-sm theme-text-main mt-1 leading-relaxed">{{ $item->catatan }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="xl:w-52 flex flex-col gap-2 flex-shrink-0">
                            <a href="{{ route('dosen.jadwal.show', $item->jadwal_id) }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                                Detail
                            </a>

                            @if($canKonfirmasi)
                                <details class="rounded-xl border theme-input-border theme-bg-surface">
                                    <summary class="px-4 py-2.5 min-h-[44px] flex items-center justify-center text-sm font-semibold theme-text-main">
                                        Konfirmasi
                                    </summary>

                                    <form method="POST"
                                          action="{{ route('dosen.jadwal.konfirmasi', $item->jadwal_id) }}"
                                          class="p-3 pt-2 space-y-2.5 border-t theme-border">
                                        @csrf
                                        @method('PUT')

                                        <label for="mode_konfirm_{{ $item->jadwal_id }}" class="sr-only">Mode bimbingan</label>
                                        <select id="mode_konfirm_{{ $item->jadwal_id }}" name="mode" required class="w-full px-3 py-2 min-h-[44px] rounded-xl border theme-input text-sm">
                                            <option value="">Pilih Mode</option>
                                            <option value="online" {{ $item->mode === 'online' ? 'selected' : '' }}>Online</option>
                                            <option value="offline" {{ $item->mode === 'offline' ? 'selected' : '' }}>Offline</option>
                                        </select>

                                        <label for="catatan_konfirm_{{ $item->jadwal_id }}" class="sr-only">Catatan opsional</label>
                                        <textarea id="catatan_konfirm_{{ $item->jadwal_id }}" name="catatan" rows="2" placeholder="Catatan opsional..." class="w-full px-3 py-2 rounded-xl border theme-input text-sm"></textarea>

                                        <button type="submit" class="w-full px-4 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                                            Terima
                                        </button>
                                    </form>
                                </details>

                                <details class="rounded-xl border theme-input-border theme-bg-surface">
                                    <summary class="px-4 py-2.5 min-h-[44px] flex items-center justify-center text-sm font-semibold theme-text-main">
                                        Tolak
                                    </summary>

                                    <form method="POST"
                                          action="{{ route('dosen.jadwal.tolak', $item->jadwal_id) }}"
                                          class="p-3 pt-2 space-y-2.5 border-t theme-border">
                                        @csrf
                                        @method('PUT')

                                        <label for="catatan_tolak_{{ $item->jadwal_id }}" class="sr-only">Alasan penolakan</label>
                                        <textarea id="catatan_tolak_{{ $item->jadwal_id }}" name="catatan" rows="3" required placeholder="Tulis alasan penolakan..." class="w-full px-3 py-2 rounded-xl border theme-input text-sm"></textarea>

                                        <button type="submit" class="w-full px-4 py-2.5 min-h-[44px] tassist-danger-btn text-sm font-semibold">
                                            Kirim Penolakan
                                        </button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <x-admin.empty-state
                    title="Belum ada jadwal bimbingan"
                    description="Jadwal yang dibuat dosen atau diajukan mahasiswa akan tampil di sini."
                />
            @endforelse
        </div>

        <x-admin.pagination :paginator="$jadwal" label="jadwal" />
    </x-admin.card>
</div>
@endsection
