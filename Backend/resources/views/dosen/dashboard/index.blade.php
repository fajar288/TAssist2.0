@extends('layout.dosen')

@section('title', 'Dashboard Dosen - TAssist')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <x-admin.card padding="p-5 sm:p-6">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-5">
            <div>
                <x-admin.status-badge variant="gold" label="Dashboard Dosen" class="mb-3" />
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
                    Selamat datang, {{ session('dosen_user.nama', 'Dosen') }}
                </h1>
                <p class="text-sm theme-text-muted mt-1.5 max-w-2xl leading-relaxed">
                    Pantau permohonan bimbingan, agenda pertemuan, dokumen tugas akhir, dan progres mahasiswa dari satu tempat.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 flex-shrink-0">
                <a href="{{ route('dosen.permohonan.index') }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] rounded-xl theme-primary-btn text-sm font-semibold">
                    Kelola Permohonan
                </a>

                <a href="{{ route('dosen.progress-checklist.index') }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                    Lihat Progres
                </a>
            </div>
        </div>
    </x-admin.card>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <a href="{{ route('dosen.permohonan.index', ['status' => 'menunggu']) }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs sm:text-sm theme-text-muted font-medium">Permohonan Menunggu</p>
                    <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-1.5">{{ $permohonanMenunggu }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl theme-badge-gold flex items-center justify-center flex-shrink-0" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12M8.25 17.25h12M3.75 6.75h.008v.008H3.75V6.75zM3.75 12h.008v.008H3.75V12zM3.75 17.25h.008v.008H3.75v-.008z" />
                    </svg>
                </div>
            </div>
            <p class="text-xs theme-text-muted mt-3">Permohonan baru yang menunggu keputusan.</p>
        </a>

        <a href="{{ route('dosen.mahasiswa-bimbingan.index', ['status' => 'aktif']) }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs sm:text-sm theme-text-muted font-medium">Mahasiswa Aktif</p>
                    <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-1.5">{{ $mahasiswaAktif }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl theme-badge-info flex items-center justify-center flex-shrink-0" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a8.25 8.25 0 0115 0" />
                    </svg>
                </div>
            </div>
            <p class="text-xs theme-text-muted mt-3">Mahasiswa yang sedang aktif dibimbing.</p>
        </a>

        <a href="{{ route('dosen.jadwal.index', ['status' => 'menunggu']) }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs sm:text-sm theme-text-muted font-medium">Jadwal Menunggu</p>
                    <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-1.5">{{ $jadwalMenunggu }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl theme-badge-warning flex items-center justify-center flex-shrink-0" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3.75 8.25h16.5M5.25 5.25h13.5A1.5 1.5 0 0120.25 6.75v12A1.5 1.5 0 0118.75 20.25H5.25A1.5 1.5 0 013.75 18.75v-12A1.5 1.5 0 015.25 5.25z" />
                    </svg>
                </div>
            </div>
            <p class="text-xs theme-text-muted mt-3">Agenda bimbingan yang perlu dikonfirmasi.</p>
        </a>

        <x-admin.card padding="p-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs sm:text-sm theme-text-muted font-medium">Notifikasi Baru</p>
                    <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-1.5">{{ $notifikasiBelumDibaca }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl theme-badge-success flex items-center justify-center flex-shrink-0" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022 23.848 23.848 0 005.455 1.31m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                </div>
            </div>
            <p class="text-xs theme-text-muted mt-3">Pembaruan aktivitas bimbingan terbaru.</p>
        </x-admin.card>
    </div>

    {{-- Recent Activity Columns --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <x-admin.card padding="p-5 sm:p-6">
            <div class="flex items-center justify-between gap-4 mb-4">
                <div>
                    <h2 class="font-bold text-base sm:text-lg theme-text-main">Permohonan Terbaru</h2>
                    <p class="text-xs sm:text-sm theme-text-muted mt-0.5">Pengajuan pembimbing terbaru dari mahasiswa.</p>
                </div>

                <a href="{{ route('dosen.permohonan.index') }}" class="text-xs sm:text-sm font-semibold text-[var(--color-primary)] hover:underline py-2 whitespace-nowrap">
                    Lihat semua
                </a>
            </div>

            <div class="space-y-3">
                @forelse($recentPermohonan as $permohonan)
                    @php
                        $status = strtolower($permohonan->status ?? 'menunggu');
                    @endphp
                    <a href="{{ route('dosen.permohonan.show', $permohonan->permohonan_id) }}"
                       class="block rounded-xl border theme-border p-4 hover:bg-[var(--color-hover)] hover:border-[var(--color-primary)] transition">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm theme-text-main truncate">
                                    {{ $permohonan->mahasiswa->user->nama ?? '-' }}
                                </p>
                                <p class="text-xs sm:text-sm theme-text-muted mt-1 line-clamp-2">
                                    {{ $permohonan->topik_ta ?? '-' }}
                                </p>
                            </div>
                            <x-admin.status-badge :status="$status" />
                        </div>
                    </a>
                @empty
                    <x-admin.empty-state
                        title="Belum ada permohonan terbaru"
                        description="Permohonan pembimbing yang masuk akan tampil di sini."
                    />
                @endforelse
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5 sm:p-6">
            <div class="flex items-center justify-between gap-4 mb-4">
                <div>
                    <h2 class="font-bold text-base sm:text-lg theme-text-main">Jadwal Terbaru</h2>
                    <p class="text-xs sm:text-sm theme-text-muted mt-0.5">Agenda pertemuan bimbingan dengan mahasiswa.</p>
                </div>

                <a href="{{ route('dosen.jadwal.index') }}" class="text-xs sm:text-sm font-semibold text-[var(--color-primary)] hover:underline py-2 whitespace-nowrap">
                    Lihat semua
                </a>
            </div>

            <div class="space-y-3">
                @forelse($recentJadwal as $jadwal)
                    @php
                        $status = strtolower($jadwal->status_konfirmasi ?? 'menunggu');
                    @endphp
                    <a href="{{ route('dosen.jadwal.show', $jadwal->jadwal_id) }}"
                       class="block rounded-xl border theme-border p-4 hover:bg-[var(--color-hover)] hover:border-[var(--color-primary)] transition">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm theme-text-main truncate">
                                    {{ $jadwal->bimbingan->mahasiswa->user->nama ?? '-' }}
                                </p>
                                <p class="text-xs sm:text-sm theme-text-muted mt-1">
                                    {{ optional($jadwal->tanggal)->format('d M Y') ?? '-' }}
                                    &bull; {{ substr($jadwal->waktu_mulai, 0, 5) }} - {{ substr($jadwal->waktu_selesai, 0, 5) }}
                                </p>
                                <p class="text-xs theme-text-muted mt-0.5">
                                    Mode: {{ ucfirst($jadwal->mode) }}
                                </p>
                            </div>
                            <x-admin.status-badge :status="$status" />
                        </div>
                    </a>
                @empty
                    <x-admin.empty-state
                        title="Belum ada jadwal terbaru"
                        description="Jadwal pertemuan yang dijadwalkan atau diajukan akan tampil di sini."
                    />
                @endforelse
            </div>
        </x-admin.card>
    </div>
</div>
@endsection
