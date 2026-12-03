@extends('layout.admin')

@section('title', 'Dashboard - TAssist Admin')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Selamat datang, ' . session('admin_user.nama', 'Administrator'))

@section('content')
<div class="space-y-6">

    {{-- Ringkasan Utama --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-admin.card padding="p-5" class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center tassist-stat-icon flex-shrink-0" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m0 0a4 4 0 118 0"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs sm:text-sm theme-text-muted font-medium">Total Mahasiswa</p>
                <p class="theme-text-main text-2xl font-bold mt-0.5">{{ $totalMahasiswa }}</p>
                @if($mahasiswaBulanIni > 0)
                    <p class="text-xs mt-1 text-[var(--color-success-text)] font-medium">+{{ $mahasiswaBulanIni }} bulan ini</p>
                @endif
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center tassist-stat-icon flex-shrink-0" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A8 8 0 1118.88 6.196M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs sm:text-sm theme-text-muted font-medium">Total Dosen</p>
                <p class="theme-text-main text-2xl font-bold mt-0.5">{{ $totalDosen }}</p>
                @if($dosenBulanIni > 0)
                    <p class="text-xs mt-1 text-[var(--color-success-text)] font-medium">+{{ $dosenBulanIni }} bulan ini</p>
                @endif
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center theme-badge-success flex-shrink-0" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs sm:text-sm theme-text-muted font-medium">Slot Tersedia</p>
                <p class="theme-text-main text-2xl font-bold mt-0.5">{{ $availableSlots }}</p>
                <p class="text-xs mt-1 theme-text-muted">dari total kuota dosen</p>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center tassist-stat-icon-gold flex-shrink-0" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs sm:text-sm theme-text-muted font-medium">Permohonan Menunggu</p>
                <p class="theme-text-main text-2xl font-bold mt-0.5">{{ $permohonanMenunggu }}</p>
                @if($permohonanMingguIni > 0)
                    <p class="text-xs mt-1 text-[var(--color-gold)] font-medium">+{{ $permohonanMingguIni }} minggu ini</p>
                @endif
            </div>
        </x-admin.card>
    </div>

    {{-- Grafik & Aksi Cepat --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <x-admin.card padding="p-5" class="xl:col-span-2">
            <div class="mb-5">
                <h2 class="theme-text-main text-base font-bold">Jumlah Permohonan Bimbingan per Bulan</h2>
                <p class="text-xs mt-0.5 theme-text-muted">Perbandingan total pengajuan dan permohonan diterima dalam 6 bulan terakhir</p>
            </div>
            <div class="relative w-full">
                <canvas id="submissionChart" height="110" aria-label="Grafik permohonan bimbingan 6 bulan terakhir" role="img"></canvas>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5">
            <h2 class="theme-text-main text-base mb-4 font-bold">Aksi Cepat</h2>

            <div class="space-y-2.5">
                <a href="{{ route('admin.mahasiswa.index') }}"
                   class="w-full min-h-[44px] flex items-center gap-3 p-3 rounded-xl theme-bg-variant border theme-border hover:border-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] transition">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center theme-badge-info flex-shrink-0" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                        </svg>
                    </div>
                    <span class="theme-text-main text-sm flex-1 font-medium">Kelola Data Mahasiswa</span>
                </a>

                <a href="{{ route('admin.dosen.index') }}"
                   class="w-full min-h-[44px] flex items-center gap-3 p-3 rounded-xl theme-bg-variant border theme-border hover:border-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] transition">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center theme-badge-info flex-shrink-0" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A8 8 0 1118.88 6.196"/>
                        </svg>
                    </div>
                    <span class="theme-text-main text-sm flex-1 font-medium">Kelola Data Dosen</span>
                </a>

                <a href="{{ route('admin.supervisor-quota.index') }}"
                   class="w-full min-h-[44px] flex items-center gap-3 p-3 rounded-xl theme-bg-variant border theme-border hover:border-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] transition">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center theme-badge-success flex-shrink-0" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                    </div>
                    <span class="theme-text-main text-sm flex-1 font-medium">Atur Kuota Pembimbing</span>
                </a>

                <a href="{{ route('admin.informasi-ta.index') }}"
                   class="w-full min-h-[44px] flex items-center gap-3 p-3 rounded-xl theme-bg-variant border theme-border hover:border-[var(--color-gold)] hover:bg-[var(--color-gold-bg)] transition">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center theme-badge-gold flex-shrink-0" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z"/>
                        </svg>
                    </div>
                    <span class="theme-text-main text-sm flex-1 font-medium">Terbitkan Informasi TA</span>
                </a>
            </div>
        </x-admin.card>
    </div>

    {{-- Mahasiswa Terbaru + Aktivitas Terbaru --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <x-admin.card padding="p-5" class="xl:col-span-2">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h2 class="theme-text-main text-base font-bold">Mahasiswa Terbaru</h2>
                <a href="{{ route('admin.mahasiswa.index') }}" class="text-xs font-semibold text-[var(--color-primary)] hover:underline py-2">
                    Lihat Semua
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="tassist-table-head text-xs font-semibold">
                            <th class="px-3 py-2.5">Nama</th>
                            <th class="px-3 py-2.5">Prodi</th>
                            <th class="px-3 py-2.5">Dosen Pembimbing</th>
                            <th class="px-3 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y theme-border">
                        @forelse($recentMahasiswa as $m)
                            @php
                                $bimbingan = $m->bimbinganAktif;
                                $dosenNama = $bimbingan?->dosen?->user?->nama ?? null;
                            @endphp
                            <tr class="tassist-table-row text-xs sm:text-sm">
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-lg bg-[#082E6B] border border-[#D4A64A] flex items-center justify-center text-xs text-white font-bold flex-shrink-0">
                                            {{ strtoupper(substr($m->user?->nama ?? 'M', 0, 1)) }}
                                        </div>
                                        <span class="theme-text-main font-medium">{{ $m->user?->nama ?? '-' }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 theme-text-muted">{{ $m->prodi }}</td>
                                <td class="px-3 py-3 theme-text-muted">{{ $dosenNama ?? 'Belum ditetapkan' }}</td>
                                <td class="px-3 py-3">
                                    <x-admin.status-badge
                                        :variant="$bimbingan ? 'info' : 'neutral'"
                                        :label="$bimbingan ? 'Aktif' : 'Belum'"
                                    />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <x-admin.empty-state
                                        title="Belum ada mahasiswa terdaftar"
                                        description="Tambahkan data mahasiswa melalui menu Mahasiswa."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5">
            <div class="flex items-center gap-2 mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 text-[var(--color-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
                <h2 class="theme-text-main text-base font-bold">Aktivitas Terbaru</h2>
            </div>

            <div class="space-y-3.5">
                @forelse($recentActivity as $activity)
                    @php
                        $dotColor = match ($activity['tone'] ?? 'info') {
                            'success' => 'var(--color-success-text)',
                            'danger'  => 'var(--color-error-text)',
                            'warning' => 'var(--color-warning-text)',
                            default   => 'var(--color-primary)',
                        };
                    @endphp
                    <div class="flex items-start gap-3">
                        <div class="w-2.5 h-2.5 rounded-full mt-1.5 flex-shrink-0" style="background-color: {{ $dotColor }};" aria-hidden="true"></div>
                        <div class="flex-1 min-w-0">
                            <p class="theme-text-main text-xs sm:text-sm font-medium">{{ $activity['title'] }}</p>
                            <p class="text-xs theme-text-muted truncate">{{ $activity['desc'] }}</p>
                            <p class="text-xs mt-0.5 text-[var(--color-primary)] font-medium">
                                {{ $activity['time']?->diffForHumans() ?? '-' }}
                            </p>
                        </div>
                    </div>
                @empty
                    <x-admin.empty-state
                        title="Belum ada aktivitas"
                        description="Aktivitas pendaftaran, permohonan, dan pembaruan kuota akan muncul di sini."
                    />
                @endforelse
            </div>
        </x-admin.card>
    </div>

    {{-- Kuota Dosen Pembimbing --}}
    <x-admin.card padding="p-5">
        <div class="flex items-center justify-between gap-3 mb-5">
            <h2 class="theme-text-main text-base font-bold">Kuota Dosen Pembimbing</h2>
            <a href="{{ route('admin.supervisor-quota.index') }}" class="text-xs font-semibold text-[var(--color-primary)] hover:underline py-2">
                Kelola Kuota
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            @forelse($dosenQuota as $d)
                @php
                    $quotaTone = $d['isFull']
                        ? 'var(--color-error-text)'
                        : ($d['pct'] > 70 ? 'var(--color-warning-text)' : 'var(--color-success-text)');
                @endphp
                <div class="p-4 rounded-xl theme-bg-variant border theme-border">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-9 h-9 rounded-xl bg-[#082E6B] border border-[#D4A64A] flex items-center justify-center text-xs text-white font-bold flex-shrink-0">
                            {{ $d['initial'] }}
                        </div>

                        <div class="min-w-0">
                            <p class="theme-text-main text-xs sm:text-sm font-semibold truncate">{{ $d['nama'] }}</p>
                            <p class="text-xs theme-text-muted truncate">{{ $d['bidang_keahlian'] }}</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs mb-2">
                        <span class="theme-text-muted">{{ $d['aktif'] }}/{{ $d['kuota'] }} mahasiswa</span>
                        <span class="font-semibold" style="color: {{ $quotaTone }}">{{ $d['pct'] }}%</span>
                    </div>

                    <div class="h-2 rounded-full overflow-hidden tassist-progress-track">
                        <div class="h-full rounded-full transition-all duration-300"
                             style="width: {{ min(100, $d['pct']) }}%; background-color: {{ $quotaTone }}"></div>
                    </div>

                    @if($d['isFull'])
                        <p class="text-xs text-[var(--color-error-text)] mt-2 font-medium">Kuota penuh</p>
                    @else
                        <p class="text-xs theme-text-muted mt-2">Sisa: {{ $d['sisa'] }} slot</p>
                    @endif
                </div>
            @empty
                <div class="col-span-full">
                    <x-admin.empty-state
                        title="Belum ada data dosen"
                        description="Tambahkan dosen pembimbing melalui menu Dosen."
                    />
                </div>
            @endforelse
        </div>
    </x-admin.card>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const chartData = @json($chartData);

    function getThemeVar(name, fallback = '') {
        return getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
    }

    function getChartPalette() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';

        return {
            permohonanBg: isDark ? 'rgba(91, 147, 232, 0.78)' : 'rgba(13, 74, 163, 0.85)',
            permohonanBorder: isDark ? '#5B93E8' : '#0D4AA3',
            diterimaBg: isDark ? 'rgba(212, 166, 74, 0.78)' : 'rgba(138, 93, 10, 0.85)',
            diterimaBorder: isDark ? '#D4A64A' : '#8A5D0A',
            textMuted: getThemeVar('--color-text-muted', isDark ? '#93A3B8' : '#5C6B7D'),
            grid: isDark ? '#243656' : '#DCE2EA',
        };
    }

    function applyChartTheme(chart) {
        const palette = getChartPalette();

        chart.data.datasets[0].backgroundColor = palette.permohonanBg;
        chart.data.datasets[0].borderColor = palette.permohonanBorder;

        chart.data.datasets[1].backgroundColor = palette.diterimaBg;
        chart.data.datasets[1].borderColor = palette.diterimaBorder;

        chart.options.plugins.legend.labels.color = palette.textMuted;
        chart.options.scales.x.ticks.color = palette.textMuted;
        chart.options.scales.x.grid.color = palette.grid;
        chart.options.scales.y.ticks.color = palette.textMuted;
        chart.options.scales.y.grid.color = palette.grid;

        chart.update();
    }

    const ctx = document.getElementById('submissionChart').getContext('2d');
    const initialPalette = getChartPalette();

    const submissionChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartData.map(d => d.label),
            datasets: [
                {
                    label: 'Total Permohonan',
                    data: chartData.map(d => d.permohonan),
                    backgroundColor: initialPalette.permohonanBg,
                    borderColor: initialPalette.permohonanBorder,
                    borderWidth: 1,
                    borderRadius: 6,
                },
                {
                    label: 'Diterima',
                    data: chartData.map(d => d.diterima),
                    backgroundColor: initialPalette.diterimaBg,
                    borderColor: initialPalette.diterimaBorder,
                    borderWidth: 1,
                    borderRadius: 6,
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    labels: {
                        color: initialPalette.textMuted,
                        font: { family: 'Poppins, system-ui, sans-serif', size: 12 }
                    }
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: initialPalette.textMuted,
                        font: { family: 'Poppins, system-ui, sans-serif', size: 11 }
                    },
                    grid: {
                        color: initialPalette.grid
                    }
                },
                y: {
                    ticks: {
                        color: initialPalette.textMuted,
                        font: { family: 'Poppins, system-ui, sans-serif', size: 11 },
                        stepSize: 1
                    },
                    grid: {
                        color: initialPalette.grid
                    },
                    beginAtZero: true
                }
            }
        }
    });

    const themeObserver = new MutationObserver(() => {
        applyChartTheme(submissionChart);
    });

    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme']
    });
</script>
@endpush
