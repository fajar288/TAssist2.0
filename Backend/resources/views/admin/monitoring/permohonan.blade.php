@extends('layout.admin')

@section('title', 'Monitoring Permohonan - TAssist Admin')
@section('page-title', 'Monitoring Permohonan')
@section('page-subtitle', 'Pantau seluruh pengajuan pembimbing Tugas Akhir mahasiswa')

@section('content')
<div class="space-y-5">
    <x-admin.filter-bar :action="route('admin.monitoring.permohonan')">
        <div class="w-full sm:w-auto sm:min-w-[200px]">
            <label for="filterPermohonanStatus" class="sr-only">Filter status permohonan</label>
            <select id="filterPermohonanStatus" name="status" onchange="this.form.submit()" class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                <option value="">Semua Status</option>
                <option value="menunggu" {{ request('status') === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                <option value="diterima" {{ request('status') === 'diterima' ? 'selected' : '' }}>Diterima</option>
                <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            </select>
        </div>

        @if(request('status'))
            <a href="{{ route('admin.monitoring.permohonan') }}" class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-medium">
                Atur Ulang Filter
            </a>
        @endif
    </x-admin.filter-bar>

    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="px-5 py-4">Mahasiswa</th>
                        <th class="px-5 py-4">Dosen Tujuan</th>
                        <th class="px-5 py-4">Topik TA</th>
                        <th class="px-5 py-4">Tanggal Pengajuan</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Catatan Respons</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($permohonan as $p)
                        <tr class="tassist-table-row">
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
                                <x-admin.status-badge :status="$p->status" />
                            </td>
                            <td class="px-5 py-4 text-xs theme-text-muted max-w-xs">{{ $p->catatan_respons ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-admin.empty-state
                                    title="Belum ada data permohonan bimbingan"
                                    description="Permohonan pembimbing yang diajukan mahasiswa akan tampil di sini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$permohonan" label="permohonan" />
    </x-admin.card>
</div>
@endsection
