@extends('layout.admin')

@section('title', 'Monitoring Jadwal - TAssist Admin')
@section('page-title', 'Monitoring Jadwal Bimbingan')
@section('page-subtitle', 'Pantau agenda pertemuan bimbingan mahasiswa dan dosen')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('admin.monitoring.jadwal') }}" class="flex flex-wrap items-center gap-3">
        <select name="status" onchange="this.form.submit()" class="min-w-[180px] px-4 py-3 rounded-2xl border theme-input text-sm outline-none">
            <option value="">Semua Status</option>
            <option value="menunggu" {{ request('status') === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
            <option value="dikonfirmasi" {{ request('status') === 'dikonfirmasi' ? 'selected' : '' }}>Dikonfirmasi</option>
            <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
        </select>

        @if(request('status'))
            <a href="{{ route('admin.monitoring.jadwal') }}" class="px-4 py-3 rounded-2xl border theme-border text-sm theme-text-muted hover:bg-[var(--color-hover)] transition">
                Reset Filter
            </a>
        @endif
    </form>

    <div class="rounded-[24px] overflow-hidden border theme-border theme-card">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="theme-bg-card border-b theme-border">
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Mahasiswa &amp; Dosen</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Tanggal &amp; Waktu</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Mode</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Pengaju</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Status</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border-soft">
                    @forelse($jadwal as $j)
                        @php
                            $badgeClass = match($j->status_konfirmasi) {
                                'dikonfirmasi', 'selesai' => 'bg-[var(--color-success-bg)] text-[var(--color-success-text)]',
                                'ditolak'                 => 'bg-[var(--color-error-bg)] text-[var(--color-error-text)]',
                                default                   => 'bg-[rgba(255,185,0,0.15)] text-[#FFB900]',
                            };
                        @endphp
                        <tr class="hover:bg-[var(--color-hover)] transition">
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
                                <span class="px-3 py-1 rounded-full text-xs font-semibold capitalize {{ $badgeClass }}">
                                    {{ $j->status_konfirmasi }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs theme-text-muted max-w-xs">{{ $j->catatan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm theme-text-muted">
                                Belum ada jadwal bimbingan tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($jadwal->hasPages())
            <div class="px-5 py-4 border-t theme-border">
                {{ $jadwal->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
