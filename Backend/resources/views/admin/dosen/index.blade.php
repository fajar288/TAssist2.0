@extends('layout.admin')

@section('title', 'Dosen - TAssist Admin')
@section('page-title', 'Manajemen Dosen')
@section('page-subtitle', 'Kelola data dan kuota dosen pembimbing')

@section('content')
@php
    $inputClass = 'w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm';
    $textareaClass = 'w-full px-4 py-2.5 rounded-xl border theme-input text-sm resize-none';
    $labelClass = 'block theme-text-main text-sm font-medium mb-1.5';
@endphp

<div class="space-y-5">

    {{-- Filter & Action --}}
    <x-admin.filter-bar :action="route('admin.dosen.index')" id="filterForm">
        <div class="relative flex-1 min-w-[220px]">
            <label for="searchDosen" class="sr-only">Cari dosen</label>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>

            <input
                id="searchDosen"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama atau NID..."
                onchange="this.form.submit()"
                class="w-full pl-10 pr-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
        </div>

        <div class="w-full sm:w-auto sm:min-w-[210px]">
            <label for="filterBidang" class="sr-only">Filter Bidang Keahlian</label>
            <select
                id="filterBidang"
                name="bidang_keahlian"
                onchange="this.form.submit()"
                class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
                <option value="">Semua Bidang Keahlian</option>
                @foreach($bidangKeahlianList as $bidang)
                    <option value="{{ $bidang }}" {{ request('bidang_keahlian') === $bidang ? 'selected' : '' }}>
                        {{ $bidang }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="w-full sm:w-auto sm:min-w-[170px]">
            <label for="filterKuota" class="sr-only">Filter Status Kuota</label>
            <select
                id="filterKuota"
                name="kuota"
                onchange="this.form.submit()"
                class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
                <option value="">Semua Status Kuota</option>
                <option value="available" {{ request('kuota') === 'available' ? 'selected' : '' }}>Masih Tersedia</option>
                <option value="full" {{ request('kuota') === 'full' ? 'selected' : '' }}>Penuh</option>
            </select>
        </div>

        <button
            type="button"
            onclick="window.openAdminModal('addLecturerModal', this)"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-xl theme-primary-btn text-sm font-semibold"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Dosen
        </button>
    </x-admin.filter-bar>

    {{-- Cards Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
        @forelse($dosen as $d)
            @php
                $bimbinganAktif = $d->bimbinganAktif()->count();
                $kuota = $d->kuota_bimbingan;
                $sisa = max(0, $kuota - $bimbinganAktif);
                $pct = $kuota > 0 ? round(($bimbinganAktif / $kuota) * 100) : 0;
                $isFull = $sisa <= 0;

                $badgeText = $isFull ? 'Penuh' : 'Tersedia';
                $quotaTextClass = $isFull ? 'text-[var(--color-error-text)]' : 'text-[var(--color-success-text)]';
                $barTone = $isFull
                    ? 'var(--color-error-text)'
                    : ($pct > 70 ? 'var(--color-warning-text)' : 'var(--color-success-text)');
            @endphp

            <x-admin.card
                padding="p-5"
                data-id="{{ $d->dosen_id }}"
                data-nama="{{ $d->user->nama }}"
                data-email="{{ $d->user->email }}"
                data-nid="{{ $d->nid }}"
                data-bidang="{{ $d->bidang_keahlian }}"
                data-kuota="{{ $d->kuota_bimbingan }}"
                data-profil="{{ $d->profil_singkat ?? '' }}"
                data-status="{{ $d->user->status_akun }}"
                data-bimbingan-aktif="{{ $bimbinganAktif }}"
                data-sisa="{{ $sisa }}"
                data-url-edit="{{ route('admin.dosen.update', $d->dosen_id) }}"
                data-url-kuota="{{ route('admin.dosen.kuota', $d->dosen_id) }}"
                data-url-delete="{{ route('admin.dosen.destroy', $d->dosen_id) }}"
            >
                {{-- Header Card --}}
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-[#082E6B] border border-[#D4A64A] flex items-center justify-center text-white text-base font-bold flex-shrink-0">
                            {{ strtoupper(substr($d->user->nama, 0, 1)) }}
                        </div>

                        <div class="min-w-0">
                            <h2 class="theme-text-main text-base font-bold leading-snug truncate">{{ $d->user->nama }}</h2>
                            <p class="theme-text-muted text-xs mt-0.5">NID: {{ $d->nid }}</p>
                        </div>
                    </div>

                    <x-admin.status-badge :status="$isFull ? 'penuh' : 'tersedia'" :label="$badgeText" />
                </div>

                {{-- Info --}}
                <div class="space-y-2.5 mb-5 text-xs sm:text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="theme-text-muted">Bidang Keahlian</span>
                        <span class="theme-text-main font-medium text-right max-w-[60%]">
                            {{ $d->bidang_keahlian ?? '-' }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4">
                        <span class="theme-text-muted">Email</span>
                        <span class="text-[var(--color-primary)] text-right max-w-[60%] break-all font-medium">
                            {{ $d->user->email }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4 items-center">
                        <span class="theme-text-muted">Status Akun</span>
                        <x-admin.status-badge :status="$d->user->status_akun" />
                    </div>
                </div>

                {{-- Progress Kuota --}}
                <div class="mb-5">
                    <div class="flex justify-between items-center text-xs sm:text-sm mb-1.5">
                        <span class="theme-text-muted">Kuota Bimbingan</span>
                        <span class="font-semibold {{ $quotaTextClass }}">
                            {{ $bimbinganAktif }}/{{ $kuota }}
                            <span class="theme-text-muted font-normal">(sisa {{ $sisa }})</span>
                        </span>
                    </div>

                    <div class="h-2 rounded-full overflow-hidden tassist-progress-track">
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            style="width: {{ min(100, $pct) }}%; background-color: {{ $barTone }};"
                        ></div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex gap-2">
                    <button
                        type="button"
                        onclick="openEditDosenModal(this.closest('[data-id]'), this)"
                        class="flex-1 flex items-center justify-center gap-2 px-3 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-medium"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 4h4a2 2 0 012 2v4m-9.586 9.586L3 21l1.414-4.414L14 7l3 3-9.586 9.586z"/>
                        </svg>
                        <span>Ubah</span>
                    </button>

                    <button
                        type="button"
                        onclick="openQuotaModal(this.closest('[data-id]'), this)"
                        class="flex-1 flex items-center justify-center gap-2 px-3 py-2.5 min-h-[44px] rounded-xl theme-badge-info text-sm font-semibold hover:opacity-90 transition"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                        <span>Atur Kuota</span>
                    </button>

                    <button
                        type="button"
                        onclick="openDeleteDosenModal(this.closest('[data-id]'), this)"
                        aria-label="Hapus dosen {{ $d->user->nama }}"
                        title="Hapus dosen"
                        class="w-11 h-11 rounded-xl theme-badge-danger hover:opacity-90 transition flex items-center justify-center flex-shrink-0"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-7 0l1 12h6l1-12"/>
                        </svg>
                    </button>
                </div>
            </x-admin.card>
        @empty
            <x-admin.card class="col-span-full">
                <x-admin.empty-state
                    title="Tidak ada data dosen ditemukan"
                    description="Ubah kata kunci, filter bidang keahlian, atau tambahkan dosen baru."
                />
            </x-admin.card>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($dosen->hasPages())
        <x-admin.card padding="p-0" class="overflow-hidden">
            <x-admin.pagination :paginator="$dosen" label="dosen" />
        </x-admin.card>
    @endif
</div>

{{-- MODAL: TAMBAH DOSEN --}}
<x-admin.modal id="addLecturerModal" title="Tambah Dosen" max-width="max-w-3xl">
    <form method="POST" action="{{ route('admin.dosen.store') }}">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label for="add_dosen_nama" class="{{ $labelClass }}">Nama Lengkap <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_dosen_nama" type="text" name="nama" value="{{ old('nama') }}" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="add_dosen_nid" class="{{ $labelClass }}">NID <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_dosen_nid" type="text" name="nid" value="{{ old('nid') }}" inputmode="numeric" pattern="[0-9]{5,20}" title="NID harus berupa 5-20 digit angka" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="add_dosen_email" class="{{ $labelClass }}">Email <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_dosen_email" type="email" name="email" value="{{ old('email') }}" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="add_dosen_password" class="{{ $labelClass }}">Kata Sandi <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_dosen_password" type="password" name="password" required minlength="8" class="{{ $inputClass }}">
            </div>

            <div>
                <label for="add_dosen_kuota" class="{{ $labelClass }}">Kuota Bimbingan <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_dosen_kuota" type="number" name="kuota_bimbingan" value="{{ old('kuota_bimbingan', 0) }}" min="0" required class="{{ $inputClass }}">
            </div>

            <div class="md:col-span-2">
                <label for="add_dosen_bidang" class="{{ $labelClass }}">Bidang Keahlian</label>
                <input id="add_dosen_bidang" type="text" name="bidang_keahlian" value="{{ old('bidang_keahlian') }}" placeholder="Contoh: Kecerdasan Buatan, Rekayasa Perangkat Lunak" class="{{ $inputClass }}">
            </div>

            <div class="md:col-span-2">
                <label for="add_dosen_profil" class="{{ $labelClass }}">Profil Singkat</label>
                <textarea id="add_dosen_profil" name="profil_singkat" rows="3" class="{{ $textareaClass }}">{{ old('profil_singkat') }}</textarea>
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row gap-3 mt-6">
            <button type="button" onclick="window.closeAdminModal('addLecturerModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 theme-primary-btn text-sm font-semibold">
                Simpan Dosen
            </button>
        </div>
    </form>
</x-admin.modal>

{{-- MODAL: UBAH DOSEN --}}
<x-admin.modal id="editLecturerModal" title="Ubah Data Dosen" max-width="max-w-3xl">
    <form id="editDosenForm" method="POST" action="">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label for="edit_dosen_nama" class="{{ $labelClass }}">Nama Lengkap <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="text" name="nama" id="edit_dosen_nama" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="edit_dosen_nid" class="{{ $labelClass }}">NID <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="text" name="nid" id="edit_dosen_nid" inputmode="numeric" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="edit_dosen_email" class="{{ $labelClass }}">Email <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="email" name="email" id="edit_dosen_email" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="edit_dosen_kuota" class="{{ $labelClass }}">Kuota Bimbingan <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="number" name="kuota_bimbingan" id="edit_dosen_kuota" min="0" required class="{{ $inputClass }}">
            </div>

            <div>
                <label for="edit_dosen_status" class="{{ $labelClass }}">Status Akun <span class="text-[var(--color-error-text)]">*</span></label>
                <select name="status_akun" id="edit_dosen_status" required class="{{ $inputClass }}">
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="edit_dosen_bidang" class="{{ $labelClass }}">Bidang Keahlian</label>
                <input type="text" name="bidang_keahlian" id="edit_dosen_bidang" class="{{ $inputClass }}">
            </div>

            <div class="md:col-span-2">
                <label for="edit_dosen_profil" class="{{ $labelClass }}">Profil Singkat</label>
                <textarea name="profil_singkat" id="edit_dosen_profil" rows="3" class="{{ $textareaClass }}"></textarea>
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row gap-3 mt-6">
            <button type="button" onclick="window.closeAdminModal('editLecturerModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 theme-primary-btn text-sm font-semibold">
                Simpan Perubahan
            </button>
        </div>
    </form>
</x-admin.modal>

{{-- MODAL: ATUR KUOTA --}}
<x-admin.modal id="quotaLecturerModal" title="Atur Kuota Bimbingan" max-width="max-w-xl">
    <p class="theme-text-muted text-sm mb-4">
        Mengatur kuota bimbingan untuk:
        <span id="quota_nama" class="theme-text-main font-semibold"></span>
    </p>

    <div class="rounded-xl theme-bg-variant border theme-border p-4 mb-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <p class="theme-text-muted text-xs mb-1">Bimbingan Aktif Saat Ini</p>
            <p id="quota_current" class="theme-text-main text-xl font-bold">0</p>
        </div>

        <div>
            <p class="theme-text-muted text-xs mb-1">Sisa Slot</p>
            <p id="quota_sisa" class="text-[var(--color-success-text)] text-xl font-bold">0</p>
        </div>
    </div>

    <form id="quotaForm" method="POST" action="">
        @csrf
        @method('PUT')

        <div>
            <label for="quota_input" class="{{ $labelClass }}">Kuota Maksimal Baru <span class="text-[var(--color-error-text)]">*</span></label>
            <input type="number" name="kuota_bimbingan" id="quota_input" min="0" required class="{{ $inputClass }}">
            <p class="theme-text-muted text-xs mt-1.5">
                Kuota baru tidak dapat lebih kecil dari jumlah bimbingan aktif saat ini.
            </p>
        </div>

        <div class="flex flex-col-reverse sm:flex-row gap-3 mt-6">
            <button type="button" onclick="window.closeAdminModal('quotaLecturerModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 theme-primary-btn text-sm font-semibold">
                Simpan Kuota
            </button>
        </div>
    </form>
</x-admin.modal>

{{-- MODAL: HAPUS DOSEN --}}
<x-admin.modal id="deleteLecturerModal" title="Konfirmasi Hapus" max-width="max-w-lg">
    <p class="theme-text-secondary text-sm leading-relaxed mb-2">
        Apakah Anda yakin ingin menghapus data dosen
        <span id="delete_dosen_nama" class="theme-text-main font-semibold"></span>?
    </p>
    <p class="text-[var(--color-error-text)] text-xs font-medium mb-6">Tindakan ini tidak dapat dibatalkan.</p>

    <form id="deleteDosenForm" method="POST" action="">
        @csrf
        @method('DELETE')

        <div class="flex flex-col-reverse sm:flex-row gap-3">
            <button type="button" onclick="window.closeAdminModal('deleteLecturerModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 min-h-[44px] rounded-xl bg-[#B42318] hover:bg-[#912018] text-white text-sm font-semibold transition">
                Hapus Dosen
            </button>
        </div>
    </form>
</x-admin.modal>

@endsection

@push('scripts')
<script>
    function openEditDosenModal(card, triggerEl = null) {
        const d = card.dataset;

        document.getElementById('edit_dosen_nama').value = d.nama;
        document.getElementById('edit_dosen_nid').value = d.nid;
        document.getElementById('edit_dosen_email').value = d.email;
        document.getElementById('edit_dosen_kuota').value = d.kuota;
        document.getElementById('edit_dosen_bidang').value = d.bidang;
        document.getElementById('edit_dosen_profil').value = d.profil;

        const statusSelect = document.getElementById('edit_dosen_status');
        for (let opt of statusSelect.options) {
            opt.selected = opt.value === d.status;
        }

        document.getElementById('editDosenForm').action = d.urlEdit;
        window.openAdminModal('editLecturerModal', triggerEl);
    }

    function openQuotaModal(card, triggerEl = null) {
        const d = card.dataset;

        document.getElementById('quota_nama').textContent = d.nama;
        document.getElementById('quota_current').textContent = d.bimbinganAktif;
        document.getElementById('quota_sisa').textContent = d.sisa;
        document.getElementById('quota_input').value = d.kuota;
        document.getElementById('quota_input').min = d.bimbinganAktif;

        document.getElementById('quotaForm').action = d.urlKuota;
        window.openAdminModal('quotaLecturerModal', triggerEl);
    }

    function openDeleteDosenModal(card, triggerEl = null) {
        const d = card.dataset;

        document.getElementById('delete_dosen_nama').textContent = d.nama;
        document.getElementById('deleteDosenForm').action = d.urlDelete;

        window.openAdminModal('deleteLecturerModal', triggerEl);
    }
</script>
@endpush
