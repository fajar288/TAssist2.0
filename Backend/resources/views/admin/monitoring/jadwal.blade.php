@extends('layout.admin')

@section('title', 'Monitoring Jadwal - TAssist Admin')
@section('page-title', 'Monitoring Jadwal Bimbingan')
@section('page-subtitle', 'Pantau agenda pertemuan bimbingan mahasiswa dan dosen')

@section('content')
<div class="space-y-5">
    <x-admin.filter-bar :action="route('admin.monitoring.jadwal')">
        <div class="w-full sm:w-auto sm:min-w-[200px]">
            <label for="filterJadwalStatus" class="sr-only">Filter status jadwal</label>
            <select id="filterJadwalStatus" name="status" onchange="this.form.submit()" class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                <option value="">Semua Status</option>
                <option value="menunggu" {{ request('status') === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                <option value="dikonfirmasi" {{ request('status') === 'dikonfirmasi' ? 'selected' : '' }}>Dikonfirmasi</option>
                <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
            </select>
        </div>

        @if(request('status'))
            <a href="{{ route('admin.monitoring.jadwal') }}" class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-medium">
                Atur Ulang Filter
            </a>
        @endif
    </x-admin.filter-bar>

    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="px-5 py-4">Mahasiswa &amp; Dosen</th>
                        <th class="px-5 py-4">Tanggal &amp; Waktu</th>
                        <th class="px-5 py-4">Mode</th>
                        <th class="px-5 py-4">Pengaju</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($jadwal as $j)
                        <tr class="tassist-table-row">
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold theme-text-main">{{ $j->bimbingan?->mahasiswa?->user?->nama ?? '-' }}</p>
                                <p class="text-xs theme-text-muted">Pembimbing: {{ $j->bimbingan?->dosen?->user?->nama ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <p class="text-sm font-medium theme-text-main">{{ $j->tanggal?->format('d M Y') ?? '-' }}</p>
                                <p class="text-xs theme-text-muted">{{ $j->waktu_mulai ?? '-' }} - {{ $j->waktu_selesai ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm theme-text-main capitalize">{{ $j->mode ?: '-' }}</td>
                            <td class="px-5 py-4">
                                <p class="text-sm theme-text-main">{{ $j->pengaju?->nama ?? '-' }}</p>
                                <p class="text-xs theme-text-muted capitalize">{{ $j->pengaju?->role ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <x-admin.status-badge :status="$j->status_konfirmasi" />
                            </td>
                            <td class="px-5 py-4 text-xs theme-text-muted max-w-xs">{{ $j->catatan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-admin.empty-state
                                    title="Belum ada jadwal bimbingan tercatat"
                                    description="Jadwal pertemuan yang diajukan mahasiswa maupun dosen akan muncul di sini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$jadwal" label="jadwal" />
    </x-admin.card>
</div>
@endsection
