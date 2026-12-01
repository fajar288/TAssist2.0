@extends('layout.admin')

@section('title', 'Monitoring Permohonan - TAssist Admin')
@section('page-title', 'Monitoring Permohonan')
@section('page-subtitle', 'Pantau seluruh pengajuan pembimbing Tugas Akhir mahasiswa')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('admin.monitoring.permohonan') }}" class="flex flex-wrap items-center gap-3">
        <select name="status" onchange="this.form.submit()" class="min-w-[180px] px-4 py-3 rounded-2xl border theme-input text-sm outline-none">
            <option value="">Semua Status</option>
            <option value="menunggu" {{ request('status') === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
            <option value="diterima" {{ request('status') === 'diterima' ? 'selected' : '' }}>Diterima</option>
            <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
        </select>

        @if(request('status'))
            <a href="{{ route('admin.monitoring.permohonan') }}" class="px-4 py-3 rounded-2xl border theme-border text-sm theme-text-muted hover:bg-[var(--color-hover)] transition">
                Reset Filter
            </a>
        @endif
    </form>

    <div class="rounded-[24px] overflow-hidden border theme-border theme-card">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="theme-bg-card border-b theme-border">
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Mahasiswa</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Dosen Tujuan</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Topik TA</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Tanggal Pengajuan</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Status</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Catatan Respons</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border-soft">
                    @forelse($permohonan as $p)
                        @php
                            $badgeClass = match($p->status) {
                                'diterima' => 'bg-[var(--color-success-bg)] text-[var(--color-success-text)]',
                                'ditolak'  => 'bg-[var(--color-error-bg)] text-[var(--color-error-text)]',
                                default    => 'bg-[rgba(255,185,0,0.15)] text-[#FFB900]',
                            };
                        @endphp
                        <tr class="hover:bg-[var(--color-hover)] transition">
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold theme-text-main">{{ $p->mahasiswa?->user?->nama ?? '-' }}</p>
                                <p class="text-xs theme-text-muted">{{ $p->mahasiswa?->nim ?? '-' }} &bull; {{ $p->mahasiswa?->prodi ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-sm font-medium theme-text-main">{{ $p->dosen?->user?->nama ?? '-' }}</p>
                                <p class="text-xs theme-text-muted">{{ $p->dosen?->nid ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm theme-text-main max-w-xs">{{ $p->topik_ta ?: '-' }}</td>
                            <td class="px-5 py-4 text-sm theme-text-muted whitespace-nowrap">
                                {{ $p->tanggal_pengajuan?->format('d M Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold capitalize {{ $badgeClass }}">
                                    {{ $p->status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs theme-text-muted max-w-xs">{{ $p->catatan_respons ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm theme-text-muted">
                                Belum ada data permohonan bimbingan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($permohonan->hasPages())
            <div class="px-5 py-4 border-t theme-border">
                {{ $permohonan->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
