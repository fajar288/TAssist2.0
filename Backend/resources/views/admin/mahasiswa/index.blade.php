@extends('layout.admin')

@section('title', 'Mahasiswa - TAssist Admin')
@section('page-title', 'Manajemen Mahasiswa')
@section('page-subtitle', 'Kelola data mahasiswa bimbingan tugas akhir')

@section('content')
@php
    $inputClass = 'w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm';
    $labelClass = 'block theme-text-main text-sm font-medium mb-1.5';
    $disabledInputClass = 'w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-border theme-bg-variant theme-text-secondary text-sm cursor-not-allowed';
@endphp

<div class="space-y-5">

    {{-- Filter & Action --}}
    <x-admin.filter-bar :action="route('admin.mahasiswa.index')" id="filterForm">
        <div class="relative flex-1 min-w-[220px]">
            <label for="searchMahasiswa" class="sr-only">Cari mahasiswa</label>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>

            <input
                id="searchMahasiswa"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama, NIM, atau email..."
                onchange="this.form.submit()"
                class="w-full pl-10 pr-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
        </div>

        <div class="w-full sm:w-auto sm:min-w-[190px]">
            <label for="filterProdi" class="sr-only">Filter Program Studi</label>
            <select
                id="filterProdi"
                name="prodi"
                onchange="this.form.submit()"
                class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
                <option value="">Semua Prodi</option>
                @foreach($prodiList as $prodiOpt)
                    <option value="{{ $prodiOpt }}" {{ request('prodi') === $prodiOpt ? 'selected' : '' }}>{{ $prodiOpt }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-full sm:w-auto sm:min-w-[160px]">
            <label for="filterAngkatan" class="sr-only">Filter Angkatan</label>
            <select
                id="filterAngkatan"
                name="angkatan"
                onchange="this.form.submit()"
                class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
                <option value="">Semua Angkatan</option>
                @for($y = date('Y') + 1; $y >= 2018; $y--)
                    <option value="{{ $y }}" {{ request('angkatan') == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>

        <button
            type="button"
            onclick="window.openAdminModal('addStudentModal', this)"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-xl theme-primary-btn text-sm font-semibold"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Mahasiswa
        </button>
    </x-admin.filter-bar>

    {{-- Table --}}
    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="px-5 py-4">No</th>
                        <th class="px-5 py-4">Nama</th>
                        <th class="px-5 py-4">NIM</th>
                        <th class="px-5 py-4">Prodi</th>
                        <th class="px-5 py-4">Angkatan</th>
                        <th class="px-5 py-4">Status Akun</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y theme-border">
                    @forelse($mahasiswa as $index => $m)
                        <tr
                            class="tassist-table-row"
                            data-id="{{ $m->mahasiswa_id }}"
                            data-nama="{{ $m->user->nama }}"
                            data-email="{{ $m->user->email }}"
                            data-nim="{{ $m->nim }}"
                            data-prodi="{{ $m->prodi }}"
                            data-angkatan="{{ $m->angkatan }}"
                            data-topik="{{ $m->topik_ta ?? '' }}"
                            data-judul="{{ $m->judul_ta ?? '' }}"
                            data-status="{{ $m->user->status_akun }}"
                        >
                            <td class="px-5 py-4 text-sm theme-text-muted">
                                {{ $mahasiswa->firstItem() + $index }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-[#082E6B] border border-[#D4A64A] text-white text-xs font-bold flex items-center justify-center flex-shrink-0">
                                        {{ strtoupper(substr($m->user->nama, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="theme-text-main text-sm font-medium">{{ $m->user->nama }}</p>
                                        <p class="text-xs theme-text-muted">{{ $m->user->email }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-4 text-sm theme-text-secondary font-medium whitespace-nowrap">{{ $m->nim }}</td>
                            <td class="px-5 py-4 text-sm theme-text-muted">{{ $m->prodi }}</td>
                            <td class="px-5 py-4 text-sm theme-text-muted">{{ $m->angkatan }}</td>

                            <td class="px-5 py-4">
                                <x-admin.status-badge :status="$m->user->status_akun" />
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        onclick="openViewModal(this.closest('tr'), this)"
                                        class="w-11 h-11 rounded-xl theme-badge-info flex items-center justify-center hover:opacity-90 transition"
                                        title="Lihat detail mahasiswa"
                                        aria-label="Lihat detail {{ $m->user->nama }}"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        onclick="openEditModal(this.closest('tr'), '{{ route('admin.mahasiswa.update', $m->mahasiswa_id) }}', this)"
                                        class="w-11 h-11 rounded-xl theme-badge-gold flex items-center justify-center hover:opacity-90 transition"
                                        title="Ubah data mahasiswa"
                                        aria-label="Ubah data {{ $m->user->nama }}"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 4h4a2 2 0 012 2v4m-9.586 9.586L3 21l1.414-4.414L14 7l3 3-9.586 9.586z"/>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        onclick="openDeleteModal(this.closest('tr'), '{{ route('admin.mahasiswa.destroy', $m->mahasiswa_id) }}', this)"
                                        class="w-11 h-11 rounded-xl theme-badge-danger flex items-center justify-center hover:opacity-90 transition"
                                        title="Hapus mahasiswa"
                                        aria-label="Hapus {{ $m->user->nama }}"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-7 0l1 12h6l1-12"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-admin.empty-state
                                    title="Tidak ada data mahasiswa ditemukan"
                                    description="Ubah kata kunci pencarian, atur ulang filter prodi/angkatan, atau tambahkan mahasiswa baru."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$mahasiswa" label="mahasiswa" />
    </x-admin.card>
</div>

<datalist id="prodiOptions">
    @foreach($prodiList as $prodiOpt)
        <option value="{{ $prodiOpt }}"></option>
    @endforeach
</datalist>

{{-- MODAL: TAMBAH MAHASISWA --}}
<x-admin.modal id="addStudentModal" title="Tambah Mahasiswa" max-width="max-w-3xl">
    <form method="POST" action="{{ route('admin.mahasiswa.store') }}">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label for="add_nama" class="{{ $labelClass }}">Nama Lengkap <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_nama" type="text" name="nama" value="{{ old('nama') }}" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="add_nim" class="{{ $labelClass }}">NIM <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_nim" type="text" name="nim" value="{{ old('nim') }}" inputmode="numeric" pattern="[0-9]{5,20}" title="NIM harus berupa 5-20 digit angka" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="add_email" class="{{ $labelClass }}">Email <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_email" type="email" name="email" value="{{ old('email') }}" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="add_password" class="{{ $labelClass }}">Kata Sandi <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_password" type="password" name="password" required minlength="8" class="{{ $inputClass }}">
            </div>

            <div>
                <label for="add_angkatan" class="{{ $labelClass }}">Angkatan <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_angkatan" type="number" name="angkatan" value="{{ old('angkatan') }}" min="2000" max="{{ date('Y') + 1 }}" required class="{{ $inputClass }}">
            </div>

            <div class="md:col-span-2">
                <label for="add_prodi" class="{{ $labelClass }}">Program Studi <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_prodi" type="text" name="prodi" list="prodiOptions" value="{{ old('prodi') }}" placeholder="Pilih atau ketik Program Studi" required class="{{ $inputClass }}">
            </div>

            <div class="md:col-span-2">
                <label for="add_topik_ta" class="{{ $labelClass }}">Topik TA</label>
                <input id="add_topik_ta" type="text" name="topik_ta" value="{{ old('topik_ta') }}" class="{{ $inputClass }}">
            </div>

            <div class="md:col-span-2">
                <label for="add_judul_ta" class="{{ $labelClass }}">Judul TA</label>
                <input id="add_judul_ta" type="text" name="judul_ta" value="{{ old('judul_ta') }}" class="{{ $inputClass }}">
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row gap-3 mt-6">
            <button type="button" onclick="window.closeAdminModal('addStudentModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 theme-primary-btn text-sm font-semibold">
                Simpan Mahasiswa
            </button>
        </div>
    </form>
</x-admin.modal>

{{-- MODAL: DETAIL MAHASISWA --}}
<x-admin.modal id="viewStudentModal" title="Detail Mahasiswa" max-width="max-w-3xl">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
            <label for="view_nama" class="{{ $labelClass }}">Nama Lengkap</label>
            <input type="text" id="view_nama" disabled class="{{ $disabledInputClass }}">
        </div>

        <div>
            <label for="view_nim" class="{{ $labelClass }}">NIM</label>
            <input type="text" id="view_nim" disabled class="{{ $disabledInputClass }}">
        </div>

        <div>
            <label for="view_email" class="{{ $labelClass }}">Email</label>
            <input type="text" id="view_email" disabled class="{{ $disabledInputClass }}">
        </div>

        <div>
            <label for="view_angkatan" class="{{ $labelClass }}">Angkatan</label>
            <input type="text" id="view_angkatan" disabled class="{{ $disabledInputClass }}">
        </div>

        <div>
            <label for="view_prodi" class="{{ $labelClass }}">Program Studi</label>
            <input type="text" id="view_prodi" disabled class="{{ $disabledInputClass }}">
        </div>

        <div class="md:col-span-2">
            <label for="view_topik" class="{{ $labelClass }}">Topik TA</label>
            <input type="text" id="view_topik" disabled class="{{ $disabledInputClass }}">
        </div>

        <div class="md:col-span-2">
            <label for="view_judul" class="{{ $labelClass }}">Judul TA</label>
            <input type="text" id="view_judul" disabled class="{{ $disabledInputClass }}">
        </div>

        <div>
            <label for="view_status" class="{{ $labelClass }}">Status Akun</label>
            <input type="text" id="view_status" disabled class="{{ $disabledInputClass }}">
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        <button type="button" onclick="window.closeAdminModal('viewStudentModal')" class="px-5 py-2.5 theme-secondary-btn text-sm font-semibold">
            Tutup
        </button>
    </div>
</x-admin.modal>

{{-- MODAL: UBAH MAHASISWA --}}
<x-admin.modal id="editStudentModal" title="Ubah Data Mahasiswa" max-width="max-w-3xl">
    <form id="editForm" method="POST" action="">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label for="edit_nama" class="{{ $labelClass }}">Nama Lengkap <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="text" name="nama" id="edit_nama" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="edit_nim" class="{{ $labelClass }}">NIM <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="text" name="nim" id="edit_nim" inputmode="numeric" pattern="[0-9]{5,20}" title="NIM harus berupa 5-20 digit angka" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="edit_email" class="{{ $labelClass }}">Email <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="email" name="email" id="edit_email" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="edit_angkatan" class="{{ $labelClass }}">Angkatan <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="number" name="angkatan" id="edit_angkatan" min="2000" max="{{ date('Y') + 1 }}" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="edit_prodi" class="{{ $labelClass }}">Program Studi <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="text" name="prodi" id="edit_prodi" list="prodiOptions" placeholder="Pilih atau ketik Program Studi" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="edit_status_akun" class="{{ $labelClass }}">Status Akun <span class="text-[var(--color-error-text)]">*</span></label>
                <select name="status_akun" id="edit_status_akun" required class="{{ $inputClass }}">
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="edit_topik_ta" class="{{ $labelClass }}">Topik TA</label>
                <input type="text" name="topik_ta" id="edit_topik_ta" class="{{ $inputClass }}">
            </div>

            <div class="md:col-span-2">
                <label for="edit_judul_ta" class="{{ $labelClass }}">Judul TA</label>
                <input type="text" name="judul_ta" id="edit_judul_ta" class="{{ $inputClass }}">
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row gap-3 mt-6">
            <button type="button" onclick="window.closeAdminModal('editStudentModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 theme-primary-btn text-sm font-semibold">
                Simpan Perubahan
            </button>
        </div>
    </form>
</x-admin.modal>

{{-- MODAL: HAPUS MAHASISWA --}}
<x-admin.modal id="deleteStudentModal" title="Konfirmasi Hapus" max-width="max-w-lg">
    <p class="theme-text-secondary text-sm leading-relaxed mb-2">
        Apakah Anda yakin ingin menghapus data mahasiswa
        <span id="delete_nama" class="theme-text-main font-semibold"></span>?
    </p>
    <p class="text-[var(--color-error-text)] text-xs font-medium mb-6">Tindakan ini tidak dapat dibatalkan.</p>

    <form id="deleteForm" method="POST" action="">
        @csrf
        @method('DELETE')

        <div class="flex flex-col-reverse sm:flex-row gap-3">
            <button type="button" onclick="window.closeAdminModal('deleteStudentModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 min-h-[44px] rounded-xl bg-[#B42318] hover:bg-[#912018] text-white text-sm font-semibold transition">
                Hapus Mahasiswa
            </button>
        </div>
    </form>
</x-admin.modal>

@endsection

@push('scripts')
<script>
    function openViewModal(row, triggerEl = null) {
        const d = row.dataset;

        document.getElementById('view_nama').value     = d.nama;
        document.getElementById('view_nim').value      = d.nim;
        document.getElementById('view_email').value    = d.email;
        document.getElementById('view_angkatan').value = d.angkatan;
        document.getElementById('view_prodi').value    = d.prodi;
        document.getElementById('view_topik').value    = d.topik || '-';
        document.getElementById('view_judul').value    = d.judul || '-';
        document.getElementById('view_status').value   = d.status;

        window.openAdminModal('viewStudentModal', triggerEl);
    }

    function openEditModal(row, urlEdit, triggerEl = null) {
        const d = row.dataset;

        document.getElementById('edit_nama').value     = d.nama;
        document.getElementById('edit_email').value    = d.email;
        document.getElementById('edit_nim').value      = d.nim;
        document.getElementById('edit_angkatan').value = d.angkatan;
        document.getElementById('edit_topik_ta').value = d.topik;
        document.getElementById('edit_judul_ta').value = d.judul;
        document.getElementById('edit_prodi').value    = d.prodi || '';

        const statusSelect = document.getElementById('edit_status_akun');
        for (let opt of statusSelect.options) {
            opt.selected = opt.value === d.status;
        }

        document.getElementById('editForm').action = urlEdit;
        window.openAdminModal('editStudentModal', triggerEl);
    }

    function openDeleteModal(row, urlDelete, triggerEl = null) {
        const d = row.dataset;

        document.getElementById('delete_nama').textContent = d.nama;
        document.getElementById('deleteForm').action = urlDelete;

        window.openAdminModal('deleteStudentModal', triggerEl);
    }
</script>
@endpush
