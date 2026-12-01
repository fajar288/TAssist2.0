@extends('layout.admin')

@section('title', 'Periode Libur Akademik - TAssist Admin')
@section('page-title', 'Periode Libur Akademik')
@section('page-subtitle', 'Kelola kalender libur resmi agar pengingat bimbingan idle (nudge) dijeda otomatis')

@section('content')
@php
    $inputClass = 'w-full px-4 py-3 rounded-2xl border theme-input text-sm outline-none transition-all duration-200';
    $labelClass = 'block theme-text-muted text-sm font-medium mb-2';
    $modalOverlayClass = 'hidden fixed inset-0 z-50 bg-[rgba(0,0,0,0.72)] flex items-center justify-center p-4';
    $modalPanelClass = 'w-full max-w-xl rounded-[24px] p-6 border theme-card';
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.periode-libur.index') }}" class="flex-1 min-w-[240px] max-w-md">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari keterangan periode libur..."
                onchange="this.form.submit()"
                class="{{ $inputClass }}"
            >
        </form>

        <button
            type="button"
            onclick="document.getElementById('addLiburModal').classList.remove('hidden')"
            class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl theme-primary-btn text-sm font-semibold transition"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Periode Libur
        </button>
    </div>

    <div class="rounded-[24px] overflow-hidden border theme-border theme-card">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="theme-bg-card border-b theme-border">
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Keterangan</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Tanggal Mulai</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Tanggal Selesai</th>
                        <th class="px-5 py-4 text-left text-xs font-semibold theme-text-muted">Status</th>
                        <th class="px-5 py-4 text-right text-xs font-semibold theme-text-muted">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border-soft">
                    @forelse($periodeLibur as $item)
                        @php
                            $sedangBerlangsung = $item->isBerlangsung();
                            $sudahLewat = $item->selesai && $item->selesai->lt(now()->startOfDay());
                        @endphp
                        <tr class="hover:bg-[var(--color-hover)] transition"
                            data-id="{{ $item->periode_libur_id }}"
                            data-mulai="{{ $item->mulai?->format('Y-m-d') }}"
                            data-selesai="{{ $item->selesai?->format('Y-m-d') }}"
                            data-keterangan="{{ $item->keterangan }}">
                            <td class="px-5 py-4 text-sm font-semibold theme-text-main">{{ $item->keterangan }}</td>
                            <td class="px-5 py-4 text-sm theme-text-muted whitespace-nowrap">{{ $item->mulai?->format('d M Y') }}</td>
                            <td class="px-5 py-4 text-sm theme-text-muted whitespace-nowrap">{{ $item->selesai?->format('d M Y') }}</td>
                            <td class="px-5 py-4">
                                @if($sedangBerlangsung)
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[var(--color-success-bg)] text-[var(--color-success-text)]">Berlangsung</span>
                                @elseif($sudahLewat)
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[var(--color-hover)] theme-text-muted">Selesai</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[var(--color-primary-soft)] text-[var(--color-accent)]">Terjadwal</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right space-x-3 whitespace-nowrap">
                                <button
                                    type="button"
                                    onclick="openEditLiburModal(this.closest('tr'))"
                                    class="text-xs font-semibold text-[#FFB900] hover:underline"
                                >
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.periode-libur.destroy', $item->periode_libur_id) }}" class="inline" onsubmit="return confirm('Hapus periode libur ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-[var(--color-error-text)] hover:underline">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm theme-text-muted">
                                Belum ada periode libur akademik yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($periodeLibur->hasPages())
            <div class="px-5 py-4 border-t theme-border">
                {{ $periodeLibur->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Modal Tambah --}}
<div id="addLiburModal" class="{{ $modalOverlayClass }}">
    <div class="{{ $modalPanelClass }}">
        <div class="flex items-center justify-between mb-6">
            <h2 class="theme-text-main text-xl font-bold">Tambah Periode Libur</h2>
            <button type="button" onclick="document.getElementById('addLiburModal').classList.add('hidden')" class="theme-text-muted">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.periode-libur.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="{{ $labelClass }}">Keterangan</label>
                <input type="text" name="keterangan" required placeholder="Contoh: Libur Semester Ganjil 2026" class="{{ $inputClass }}">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="{{ $labelClass }}">Tanggal Mulai</label>
                    <input type="date" name="mulai" required class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Tanggal Selesai</label>
                    <input type="date" name="selesai" required class="{{ $inputClass }}">
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="document.getElementById('addLiburModal').classList.add('hidden')" class="px-5 py-2.5 rounded-xl border theme-border text-sm theme-text-muted">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl theme-primary-btn text-sm font-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit --}}
<div id="editLiburModal" class="{{ $modalOverlayClass }}">
    <div class="{{ $modalPanelClass }}">
        <div class="flex items-center justify-between mb-6">
            <h2 class="theme-text-main text-xl font-bold">Edit Periode Libur</h2>
            <button type="button" onclick="document.getElementById('editLiburModal').classList.add('hidden')" class="theme-text-muted">&times;</button>
        </div>
        <form id="editLiburForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="{{ $labelClass }}">Keterangan</label>
                <input type="text" id="edit_keterangan" name="keterangan" required class="{{ $inputClass }}">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="{{ $labelClass }}">Tanggal Mulai</label>
                    <input type="date" id="edit_mulai" name="mulai" required class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Tanggal Selesai</label>
                    <input type="date" id="edit_selesai" name="selesai" required class="{{ $inputClass }}">
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="document.getElementById('editLiburModal').classList.add('hidden')" class="px-5 py-2.5 rounded-xl border theme-border text-sm theme-text-muted">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl theme-primary-btn text-sm font-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openEditLiburModal(row) {
        const id = row.dataset.id;
        document.getElementById('editLiburForm').action = "{{ url('/admin/periode-libur') }}/" + id;
        document.getElementById('edit_keterangan').value = row.dataset.keterangan || '';
        document.getElementById('edit_mulai').value = row.dataset.mulai || '';
        document.getElementById('edit_selesai').value = row.dataset.selesai || '';
        document.getElementById('editLiburModal').classList.remove('hidden');
    }
</script>
@endpush
@endsection
