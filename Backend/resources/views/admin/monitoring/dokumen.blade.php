@extends('layout.admin')

@section('title', 'Monitoring Dokumen - TAssist Admin')
@section('page-title', 'Monitoring Dokumen TA')
@section('page-subtitle', 'Pantau dokumen dan versi revisi tugas akhir mahasiswa')

@section('content')
<div class="space-y-5">
    <x-admin.filter-bar :action="route('admin.monitoring.dokumen')">
        <div class="w-full sm:w-auto sm:min-w-[200px]">
            <label for="filterJenisDokumen" class="sr-only">Filter jenis dokumen</label>
            <select id="filterJenisDokumen" name="jenis_dokumen" onchange="this.form.submit()" class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                <option value="">Semua Jenis</option>
                <option value="proposal" {{ request('jenis_dokumen') === 'proposal' ? 'selected' : '' }}>Proposal</option>
                <option value="bab1" {{ request('jenis_dokumen') === 'bab1' ? 'selected' : '' }}>Bab 1</option>
                <option value="bab2" {{ request('jenis_dokumen') === 'bab2' ? 'selected' : '' }}>Bab 2</option>
                <option value="bab3" {{ request('jenis_dokumen') === 'bab3' ? 'selected' : '' }}>Bab 3</option>
                <option value="bab4" {{ request('jenis_dokumen') === 'bab4' ? 'selected' : '' }}>Bab 4</option>
                <option value="bab5" {{ request('jenis_dokumen') === 'bab5' ? 'selected' : '' }}>Bab 5</option>
                <option value="full" {{ request('jenis_dokumen') === 'full' ? 'selected' : '' }}>Naskah Lengkap</option>
                <option value="revisi" {{ request('jenis_dokumen') === 'revisi' ? 'selected' : '' }}>Revisi</option>
            </select>
        </div>

        @if(request('jenis_dokumen'))
            <a href="{{ route('admin.monitoring.dokumen') }}" class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-medium">
                Atur Ulang Filter
            </a>
        @endif
    </x-admin.filter-bar>

    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="px-5 py-4">Judul Dokumen</th>
                        <th class="px-5 py-4">Mahasiswa &amp; Dosen</th>
                        <th class="px-5 py-4">Jenis</th>
                        <th class="px-5 py-4">Versi Terbaru</th>
                        <th class="px-5 py-4">Status Versi</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($dokumen as $d)
                        @php
                            $versi = $d->versiTerbaru;
                            $statusVersi = $versi?->status_versi ?? 'belum_ada';
                        @endphp
                        <tr class="tassist-table-row">
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold theme-text-main">{{ $d->judul_dokumen }}</p>
                                <p class="text-xs theme-text-muted truncate max-w-xs">{{ $d->deskripsi ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-sm font-medium theme-text-main">{{ $d->bimbingan?->mahasiswa?->user?->nama ?? '-' }}</p>
                                <p class="text-xs theme-text-muted">Pembimbing: {{ $d->bimbingan?->dosen?->user?->nama ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm theme-text-main uppercase font-medium">{{ $d->jenis_dokumen }}</td>
                            <td class="px-5 py-4 text-sm theme-text-main">
                                @if($versi)
                                    <span class="font-semibold">v{{ $versi->nomor_versi }}</span>
                                    <span class="block text-xs theme-text-muted">{{ $versi->fileName() }}</span>
                                @else
                                    <span class="text-xs theme-text-muted">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <x-admin.status-badge :status="$statusVersi" />
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if($versi && isset($signedFileUrls[$d->dokumen_id]))
                                    <a href="{{ $signedFileUrls[$d->dokumen_id] }}" target="_blank" rel="noopener noreferrer"
                                       aria-label="Buka berkas {{ $d->judul_dokumen }}"
                                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 min-h-[44px] theme-secondary-btn text-xs font-semibold whitespace-nowrap">
                                        Buka Berkas
                                    </a>
                                @else
                                    <span class="text-xs theme-text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-admin.empty-state
                                    title="Belum ada dokumen TA yang diunggah"
                                    description="Dokumen dan versi revisi yang diunggah mahasiswa akan muncul di sini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$dokumen" label="dokumen" />
    </x-admin.card>
</div>
@endsection
