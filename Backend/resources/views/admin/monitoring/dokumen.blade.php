@extends('layout.admin')

@section('title', 'Monitoring Dokumen - TAssist Admin')
@section('page-title', 'Monitoring Dokumen TA')
@section('page-subtitle', 'Pantau dokumen dan versi revisi tugas akhir mahasiswa')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('admin.monitoring.dokumen') }}" class="flex flex-wrap items-center gap-3">
        <select name="jenis_dokumen" onchange="this.form.submit()" class="min-w-[180px] px-4 py-3 rounded-2xl border theme-input text-sm outline-none">
            <option value="">Semua Jenis</option>
            <option value="proposal" {{ request('jenis_dokumen') === 'proposal' ? 'selected' : '' }}>Proposal</option>
            <option value="bab1" {{ request('jenis_dokumen') === 'bab1' ? 'selected' : '' }}>Bab 1</option>
            <option value="bab2" {{ request('jenis_dokumen') === 'bab2' ? 'selected' : '' }}>Bab 2</option>
            <option value="bab3" {{ request('jenis_dokumen') === 'bab3' ? 'selected' : '' }}>Bab 3</option>
            <option value="bab4" {{ request('jenis_dokumen') === 'bab4' ? 'selected' : '' }}>Bab 4</option>
            <option value="bab5" {{ request('jenis_dokumen') === 'bab5' ? 'selected' : '' }}>Bab 5</option>
            <option value="full" {{ request('jenis_dokumen') === 'full' ? 'selected' : '' }}>Full Draft</option>
            <option value="revisi" {{ request('jenis_dokumen') === 'revisi' ? 'selected' : '' }}>Revisi</option>
        </select>

        @if(request('jenis_dokumen'))
            <a href="{{ route('admin.monitoring.dokumen') }}" class="px-4 py-3 rounded-2xl border theme-border text-sm theme-text-muted hover:bg-[var(--color-hover)] transition">
                Reset Filter
            </a>
        @endif
    </form>

    <div class="rounded-[24px] overflow-hidden border theme-border theme-card">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="theme-bg-card border-b theme-border">
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Judul Dokumen</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Mahasiswa &amp; Dosen</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Jenis</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Versi Terbaru</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Status Versi</th>
                        <th class="px-5 py-4 text-right text-xs font-semibold theme-text-muted">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border-soft">
                    @forelse($dokumen as $d)
                        @php
                            $versi = $d->versiTerbaru;
                            $statusVersi = $versi?->status_versi ?? 'belum_ada';
                            $badgeClass = match($statusVersi) {
                                'disetujui'    => 'bg-[var(--color-success-bg)] text-[var(--color-success-text)]',
                                'perlu_revisi' => 'bg-[var(--color-error-bg)] text-[var(--color-error-text)]',
                                default        => 'bg-[var(--color-primary-soft)] text-[var(--color-accent)]',
                            };
                        @endphp
                        <tr class="hover:bg-[var(--color-hover)] transition">
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold theme-text-main">{{ $d->judul_dokumen }}</p>
                                <p class="text-xs theme-text-muted truncate max-w-xs">{{ $d->deskripsi ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-sm font-medium theme-text-main">{{ $d->bimbingan?->mahasiswa?->user?->nama ?? '-' }}</p>
                                <p class="text-xs theme-text-muted">Pembimbing: {{ $d->bimbingan?->dosen?->user?->nama ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm theme-text-main uppercase">{{ $d->jenis_dokumen }}</td>
                            <td class="px-5 py-4 text-sm theme-text-main">
                                @if($versi)
                                    <span class="font-semibold">v{{ $versi->nomor_versi }}</span>
                                    <span class="block text-xs theme-text-muted">{{ $versi->fileName() }}</span>
                                @else
                                    <span class="text-xs theme-text-muted">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold capitalize {{ $badgeClass }}">
                                    {{ str_replace('_', ' ', $statusVersi) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if($versi && isset($signedFileUrls[$d->dokumen_id]))
                                    <a href="{{ $signedFileUrls[$d->dokumen_id] }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border theme-border text-xs font-semibold theme-text-main hover:bg-[var(--color-hover)] transition">
                                        Buka File
                                    </a>
                                @else
                                    <span class="text-xs theme-text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm theme-text-muted">
                                Belum ada dokumen TA yang diunggah.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($dokumen->hasPages())
            <div class="px-5 py-4 border-t theme-border">
                {{ $dokumen->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
