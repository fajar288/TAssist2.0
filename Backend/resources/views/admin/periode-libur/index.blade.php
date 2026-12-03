@extends('layout.admin')

@section('title', 'Periode Libur Akademik - TAssist Admin')
@section('page-title', 'Periode Libur Akademik')
@section('page-subtitle', 'Kelola kalender libur resmi agar pengingat bimbingan tidak aktif dijeda otomatis')

@section('content')
@php
    $inputClass = 'w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm';
    $labelClass = 'block theme-text-main text-sm font-medium mb-1.5';
@endphp

<div class="space-y-5">
    <x-admin.filter-bar :action="route('admin.periode-libur.index')" class="justify-between">
        <div class="relative flex-1 min-w-[220px] max-w-md">
            <label for="searchLibur" class="sr-only">Cari keterangan periode libur</label>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input
                id="searchLibur"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari keterangan periode libur..."
                onchange="this.form.submit()"
                class="w-full pl-10 pr-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
        </div>

        <button
            type="button"
            onclick="window.openAdminModal('addLiburModal', this)"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-xl theme-primary-btn text-sm font-semibold whitespace-nowrap"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Periode Libur
        </button>
    </x-admin.filter-bar>

    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="px-5 py-4">Keterangan</th>
                        <th class="px-5 py-4">Tanggal Mulai</th>
                        <th class="px-5 py-4">Tanggal Selesai</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($periodeLibur as $item)
                        @php
                            $sedangBerlangsung = $item->isBerlangsung();
                            $sudahLewat = $item->selesai && $item->selesai->lt(now()->startOfDay());
                            $statusVariant = $sedangBerlangsung ? 'success' : ($sudahLewat ? 'neutral' : 'info');
                            $statusLabel = $sedangBerlangsung ? 'Berlangsung' : ($sudahLewat ? 'Selesai' : 'Terjadwal');
                        @endphp
                        <tr class="tassist-table-row"
                            data-id="{{ $item->periode_libur_id }}"
                            data-mulai="{{ $item->mulai?->format('Y-m-d') }}"
                            data-selesai="{{ $item->selesai?->format('Y-m-d') }}"
                            data-keterangan="{{ $item->keterangan }}">
                            <td class="px-5 py-4 text-sm font-semibold theme-text-main">{{ $item->keterangan }}</td>
                            <td class="px-5 py-4 text-sm theme-text-muted whitespace-nowrap">{{ $item->mulai?->format('d M Y') }}</td>
                            <td class="px-5 py-4 text-sm theme-text-muted whitespace-nowrap">{{ $item->selesai?->format('d M Y') }}</td>
                            <td class="px-5 py-4">
                                <x-admin.status-badge :variant="$statusVariant" :label="$statusLabel" />
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        onclick="openEditLiburModal(this.closest('tr'), this)"
                                        class="px-3.5 py-2 min-h-[44px] rounded-xl theme-badge-gold text-xs font-semibold hover:opacity-90 transition"
                                    >
                                        Ubah
                                    </button>
                                    <button
                                        type="button"
                                        onclick="openDeleteLiburModal(this.closest('tr'), '{{ route('admin.periode-libur.destroy', $item->periode_libur_id) }}', this)"
                                        class="px-3.5 py-2 min-h-[44px] rounded-xl theme-badge-danger text-xs font-semibold hover:opacity-90 transition"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty-state
                                    title="Belum ada periode libur akademik"
                                    description="Tambahkan jadwal libur akademik agar pengingat otomatis dijeda pada tanggal tersebut."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$periodeLibur" label="periode libur" />
    </x-admin.card>
</div>

{{-- Modal Tambah --}}
<x-admin.modal id="addLiburModal" title="Tambah Periode Libur" max-width="max-w-xl">
    <form method="POST" action="{{ route('admin.periode-libur.store') }}" class="space-y-4">
        @csrf
        <div>
            <label for="add_libur_keterangan" class="{{ $labelClass }}">Keterangan <span class="text-[var(--color-error-text)]">*</span></label>
            <input id="add_libur_keterangan" type="text" name="keterangan" required placeholder="Contoh: Libur Semester Ganjil 2026" class="{{ $inputClass }}">
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="add_libur_mulai" class="{{ $labelClass }}">Tanggal Mulai <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_libur_mulai" type="date" name="mulai" required class="{{ $inputClass }}">
            </div>
            <div>
                <label for="add_libur_selesai" class="{{ $labelClass }}">Tanggal Selesai <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_libur_selesai" type="date" name="selesai" required class="{{ $inputClass }}">
            </div>
        </div>
        <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 pt-2">
            <button type="button" onclick="window.closeAdminModal('addLiburModal')" class="px-5 py-2.5 theme-secondary-btn text-sm font-semibold">Batal</button>
            <button type="submit" class="px-5 py-2.5 theme-primary-btn text-sm font-semibold">Simpan</button>
        </div>
    </form>
</x-admin.modal>

{{-- Modal Ubah --}}
<x-admin.modal id="editLiburModal" title="Ubah Periode Libur" max-width="max-w-xl">
    <form id="editLiburForm" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label for="edit_keterangan" class="{{ $labelClass }}">Keterangan <span class="text-[var(--color-error-text)]">*</span></label>
            <input type="text" id="edit_keterangan" name="keterangan" required class="{{ $inputClass }}">
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="edit_mulai" class="{{ $labelClass }}">Tanggal Mulai <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="date" id="edit_mulai" name="mulai" required class="{{ $inputClass }}">
            </div>
            <div>
                <label for="edit_selesai" class="{{ $labelClass }}">Tanggal Selesai <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="date" id="edit_selesai" name="selesai" required class="{{ $inputClass }}">
            </div>
        </div>
        <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 pt-2">
            <button type="button" onclick="window.closeAdminModal('editLiburModal')" class="px-5 py-2.5 theme-secondary-btn text-sm font-semibold">Batal</button>
            <button type="submit" class="px-5 py-2.5 theme-primary-btn text-sm font-semibold">Simpan Perubahan</button>
        </div>
    </form>
</x-admin.modal>

{{-- Modal Hapus --}}
<x-admin.modal id="deleteLiburModal" title="Konfirmasi Hapus" max-width="max-w-lg">
    <p class="theme-text-secondary text-sm leading-relaxed mb-2">
        Apakah Anda yakin ingin menghapus periode libur
        <span id="delete_libur_nama" class="theme-text-main font-semibold"></span>?
    </p>
    <p class="text-[var(--color-error-text)] text-xs font-medium mb-6">Tindakan ini tidak dapat dibatalkan.</p>

    <form id="deleteLiburForm" method="POST" action="">
        @csrf
        @method('DELETE')
        <div class="flex flex-col-reverse sm:flex-row gap-3">
            <button type="button" onclick="window.closeAdminModal('deleteLiburModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 min-h-[44px] rounded-xl bg-[#B42318] hover:bg-[#912018] text-white text-sm font-semibold transition">
                Hapus Periode
            </button>
        </div>
    </form>
</x-admin.modal>

@push('scripts')
<script>
    function openEditLiburModal(row, triggerEl = null) {
        const id = row.dataset.id;
        document.getElementById('editLiburForm').action = "{{ url('/admin/periode-libur') }}/" + id;
        document.getElementById('edit_keterangan').value = row.dataset.keterangan || '';
        document.getElementById('edit_mulai').value = row.dataset.mulai || '';
        document.getElementById('edit_selesai').value = row.dataset.selesai || '';
        window.openAdminModal('editLiburModal', triggerEl);
    }

    function openDeleteLiburModal(row, url, triggerEl = null) {
        document.getElementById('delete_libur_nama').textContent = row.dataset.keterangan || '';
        document.getElementById('deleteLiburForm').action = url;
        window.openAdminModal('deleteLiburModal', triggerEl);
    }
</script>
@endpush
@endsection
