@extends('layout.admin')

@section('title', 'Informasi TA - TAssist Admin')
@section('page-title', 'Informasi TA')
@section('page-subtitle', 'Kelola informasi dan pengumuman Tugas Akhir')

@section('content')
@php
    $inputClass = 'w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm';
    $textareaClass = 'w-full px-4 py-2.5 rounded-xl border theme-input text-sm resize-none';
    $labelClass = 'block theme-text-main text-sm font-medium mb-1.5';
    $disabledInputClass = 'w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-border theme-bg-variant theme-text-secondary text-sm cursor-not-allowed';
@endphp

<div class="space-y-5">

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-admin.card padding="p-5" class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl theme-badge-info flex items-center justify-center flex-shrink-0" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z"/>
                </svg>
            </div>
            <div>
                <p class="theme-text-main text-2xl font-bold leading-none">{{ $totalInfo }}</p>
                <p class="theme-text-muted text-xs sm:text-sm mt-1.5">Total Informasi</p>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl theme-badge-success flex items-center justify-center flex-shrink-0" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div>
                <p class="theme-text-main text-2xl font-bold leading-none">{{ $published }}</p>
                <p class="theme-text-muted text-xs sm:text-sm mt-1.5">Terbit</p>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl theme-badge-gold flex items-center justify-center flex-shrink-0" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <div>
                <p class="theme-text-main text-2xl font-bold leading-none">{{ $drafts }}</p>
                <p class="theme-text-muted text-xs sm:text-sm mt-1.5">Draf</p>
            </div>
        </x-admin.card>
    </div>

    {{-- Top Filter Bar --}}
    <x-admin.filter-bar :action="route('admin.informasi-ta.index')" id="filterForm">
        <div class="relative flex-1 min-w-[220px]">
            <label for="searchInfo" class="sr-only">Cari judul atau konten</label>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>

            <input
                id="searchInfo"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari judul atau konten..."
                onchange="this.form.submit()"
                class="w-full pl-10 pr-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
        </div>

        <div class="w-full sm:w-auto sm:min-w-[170px]">
            <label for="filterKategoriInfo" class="sr-only">Filter Kategori</label>
            <select
                id="filterKategoriInfo"
                name="kategori"
                onchange="this.form.submit()"
                class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
                <option value="">Semua Kategori</option>
                @foreach($kategoriList as $kat)
                    <option value="{{ $kat }}" {{ request('kategori') === $kat ? 'selected' : '' }}>
                        {{ $kat }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="w-full sm:w-auto sm:min-w-[160px]">
            <label for="filterStatusInfo" class="sr-only">Filter Status</label>
            <select
                id="filterStatusInfo"
                name="status"
                onchange="this.form.submit()"
                class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
                <option value="">Semua Status</option>
                <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Terbit</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draf</option>
            </select>
        </div>

        <button
            type="button"
            onclick="window.openAdminModal('addInfoModal', this)"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-xl theme-primary-btn text-sm font-semibold"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Info
        </button>
    </x-admin.filter-bar>

    {{-- Table --}}
    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="px-5 py-4">No</th>
                        <th class="px-5 py-4">Judul</th>
                        <th class="px-5 py-4">Kategori</th>
                        <th class="px-5 py-4">Konten</th>
                        <th class="px-5 py-4">Tanggal Terbit</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Terbitkan</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y theme-border">
                    @forelse($infos as $index => $info)
                        @php
                            $isPublished = $info->published_at && $info->published_at <= now();
                        @endphp

                        <tr
                            class="tassist-table-row"
                            data-id="{{ $info->info_id }}"
                            data-judul="{{ $info->judul }}"
                            data-kategori="{{ $info->kategori }}"
                            data-konten="{{ e($info->konten_or_file) }}"
                            data-published-at="{{ $info->published_at?->format('Y-m-d') ?? '' }}"
                            data-is-published="{{ $isPublished ? '1' : '0' }}"
                            data-admin="{{ $info->admin->user->nama ?? '-' }}"
                            data-url-update="{{ route('admin.informasi-ta.update', $info->info_id) }}"
                            data-url-delete="{{ route('admin.informasi-ta.destroy', $info->info_id) }}"
                            data-url-toggle="{{ route('admin.informasi-ta.toggle', $info->info_id) }}"
                        >
                            <td class="px-5 py-4 text-sm theme-text-muted">
                                {{ $infos->firstItem() + $index }}
                            </td>

                            <td class="px-5 py-4 max-w-[240px]">
                                <p class="theme-text-main text-sm font-medium truncate">{{ $info->judul }}</p>
                                <p class="text-xs theme-text-muted">oleh {{ $info->admin->user->nama ?? '-' }}</p>
                            </td>

                            <td class="px-5 py-4">
                                <x-admin.status-badge variant="info" :label="$info->kategori" />
                            </td>

                            <td class="px-5 py-4 max-w-[280px]">
                                <p class="text-xs sm:text-sm theme-text-muted line-clamp-2">
                                    {{ Str::limit($info->konten_or_file, 100) }}
                                </p>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2 theme-text-muted">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="text-sm">
                                        {{ $info->published_at ? $info->published_at->format('d M Y') : '-' }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <x-admin.status-badge
                                    :status="$isPublished ? 'published' : 'draft'"
                                    :label="$isPublished ? 'Terbit' : 'Draf'"
                                />
                            </td>

                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('admin.informasi-ta.toggle', $info->info_id) }}" class="inline">
                                    @csrf
                                    <button
                                        type="submit"
                                        role="switch"
                                        aria-checked="{{ $isPublished ? 'true' : 'false' }}"
                                        aria-label="{{ $isPublished ? 'Ubah ' . $info->judul . ' ke draf' : 'Terbitkan ' . $info->judul }}"
                                        title="{{ $isPublished ? 'Klik untuk ubah ke draf' : 'Klik untuk terbitkan' }}"
                                        class="w-11 h-11 rounded-xl flex items-center justify-center {{ $isPublished ? 'text-[var(--color-success-text)]' : 'theme-text-muted' }} hover:bg-[var(--color-hover)] transition"
                                    >
                                        @if($isPublished)
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-9 h-6" viewBox="0 0 40 24" fill="none" aria-hidden="true">
                                                <rect x="1.5" y="1.5" width="37" height="21" rx="10.5" stroke="currentColor" stroke-width="3"/>
                                                <circle cx="28" cy="12" r="5" fill="currentColor"/>
                                            </svg>
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-9 h-6" viewBox="0 0 40 24" fill="none" aria-hidden="true">
                                                <rect x="1.5" y="1.5" width="37" height="21" rx="10.5" stroke="currentColor" stroke-width="3"/>
                                                <circle cx="12" cy="12" r="5" fill="currentColor"/>
                                            </svg>
                                        @endif
                                    </button>
                                </form>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        onclick="openViewInfoModal(this.closest('tr'), this)"
                                        class="w-11 h-11 rounded-xl theme-badge-info flex items-center justify-center hover:opacity-90 transition"
                                        title="Lihat detail"
                                        aria-label="Lihat detail {{ $info->judul }}"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        onclick="openEditInfoModal(this.closest('tr'), this)"
                                        class="w-11 h-11 rounded-xl theme-badge-gold flex items-center justify-center hover:opacity-90 transition"
                                        title="Ubah informasi"
                                        aria-label="Ubah {{ $info->judul }}"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 4h4a2 2 0 012 2v4m-9.586 9.586L3 21l1.414-4.414L14 7l3 3-9.586 9.586z"/>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        onclick="openDeleteInfoModal(this.closest('tr'), this)"
                                        class="w-11 h-11 rounded-xl theme-badge-danger flex items-center justify-center hover:opacity-90 transition"
                                        title="Hapus informasi"
                                        aria-label="Hapus {{ $info->judul }}"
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
                            <td colspan="8">
                                <x-admin.empty-state
                                    title="Tidak ada informasi TA ditemukan"
                                    description="Ubah filter pencarian atau tambahkan pengumuman Tugas Akhir baru."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$infos" label="informasi" />
    </x-admin.card>
</div>

{{-- MODAL: DETAIL INFO --}}
<x-admin.modal id="viewInfoModal" title="Detail Informasi TA" max-width="max-w-4xl">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
            <label for="view_info_judul" class="{{ $labelClass }}">Judul</label>
            <input type="text" id="view_info_judul" disabled class="{{ $disabledInputClass }}">
        </div>

        <div>
            <label for="view_info_kategori" class="{{ $labelClass }}">Kategori</label>
            <input type="text" id="view_info_kategori" disabled class="{{ $disabledInputClass }}">
        </div>

        <div>
            <label for="view_info_date" class="{{ $labelClass }}">Tanggal Terbit</label>
            <input type="text" id="view_info_date" disabled class="{{ $disabledInputClass }}">
        </div>

        <div>
            <label for="view_info_status" class="{{ $labelClass }}">Status</label>
            <input type="text" id="view_info_status" disabled class="{{ $disabledInputClass }}">
        </div>

        <div>
            <label for="view_info_admin" class="{{ $labelClass }}">Dibuat Oleh</label>
            <input type="text" id="view_info_admin" disabled class="{{ $disabledInputClass }}">
        </div>

        <div class="md:col-span-2">
            <label for="view_info_konten" class="{{ $labelClass }}">Konten</label>
            <textarea id="view_info_konten" rows="6" disabled class="{{ $disabledInputClass }} h-auto resize-none"></textarea>
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        <button type="button" onclick="window.closeAdminModal('viewInfoModal')" class="px-5 py-2.5 theme-secondary-btn text-sm font-semibold">
            Tutup
        </button>
    </div>
</x-admin.modal>

{{-- MODAL: TAMBAH INFO --}}
<x-admin.modal id="addInfoModal" title="Tambah Informasi TA" max-width="max-w-4xl">
    <form method="POST" action="{{ route('admin.informasi-ta.store') }}">
        @csrf

        <div class="space-y-4">
            <div>
                <label for="add_info_judul" class="{{ $labelClass }}">Judul <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="add_info_judul" type="text" name="judul" value="{{ old('judul') }}" required placeholder="Masukkan judul informasi..." class="{{ $inputClass }}">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="add_info_kategori" class="{{ $labelClass }}">Kategori <span class="text-[var(--color-error-text)]">*</span></label>
                    <input id="add_info_kategori" type="text" name="kategori" value="{{ old('kategori') }}" required placeholder="Contoh: Pengumuman, Panduan, Jadwal" class="{{ $inputClass }}">
                </div>

                <div>
                    <label for="add_info_published_at" class="{{ $labelClass }}">Tanggal Terbit</label>
                    <input id="add_info_published_at" type="date" name="published_at" value="{{ old('published_at') }}" class="{{ $inputClass }}">
                </div>
            </div>

            <div>
                <label for="add_info_konten" class="{{ $labelClass }}">Konten <span class="text-[var(--color-error-text)]">*</span></label>
                <textarea id="add_info_konten" name="konten_or_file" rows="6" required placeholder="Tulis isi informasi TA..." class="{{ $textareaClass }}">{{ old('konten_or_file') }}</textarea>
            </div>

            <div class="flex items-center gap-3 min-h-[44px]">
                <input type="checkbox" name="is_published" id="add_is_published" value="1" class="w-4.5 h-4.5 rounded accent-[var(--color-primary-solid)]">
                <label for="add_is_published" class="theme-text-main text-sm">
                    Terbitkan sekarang
                    <span class="theme-text-muted text-xs">(jika tidak dicentang, disimpan sebagai draf)</span>
                </label>
            </div>

            <div class="flex flex-col-reverse sm:flex-row gap-3 pt-2">
                <button type="button" onclick="window.closeAdminModal('addInfoModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2.5 px-4 theme-primary-btn text-sm font-semibold">
                    Simpan Informasi
                </button>
            </div>
        </div>
    </form>
</x-admin.modal>

{{-- MODAL: UBAH INFO --}}
<x-admin.modal id="editInfoModal" title="Ubah Informasi TA" max-width="max-w-4xl">
    <form id="editInfoForm" method="POST" action="">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <div>
                <label for="edit_info_judul" class="{{ $labelClass }}">Judul <span class="text-[var(--color-error-text)]">*</span></label>
                <input type="text" name="judul" id="edit_info_judul" required class="{{ $inputClass }}">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="edit_info_kategori" class="{{ $labelClass }}">Kategori <span class="text-[var(--color-error-text)]">*</span></label>
                    <input type="text" name="kategori" id="edit_info_kategori" required class="{{ $inputClass }}">
                </div>

                <div>
                    <label for="edit_info_date" class="{{ $labelClass }}">Tanggal Terbit</label>
                    <input type="date" name="published_at" id="edit_info_date" class="{{ $inputClass }}">
                </div>
            </div>

            <div>
                <label for="edit_info_konten" class="{{ $labelClass }}">Konten <span class="text-[var(--color-error-text)]">*</span></label>
                <textarea name="konten_or_file" id="edit_info_konten" rows="6" required class="{{ $textareaClass }}"></textarea>
            </div>

            <div class="flex items-center gap-3 min-h-[44px]">
                <input type="checkbox" name="is_published" id="edit_is_published" value="1" class="w-4.5 h-4.5 rounded accent-[var(--color-primary-solid)]">
                <label for="edit_is_published" class="theme-text-main text-sm">
                    Terbitkan sekarang
                </label>
            </div>

            <div class="flex flex-col-reverse sm:flex-row gap-3 pt-2">
                <button type="button" onclick="window.closeAdminModal('editInfoModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2.5 px-4 theme-primary-btn text-sm font-semibold">
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
</x-admin.modal>

{{-- MODAL: HAPUS INFO --}}
<x-admin.modal id="deleteInfoModal" title="Konfirmasi Hapus" max-width="max-w-lg">
    <p class="theme-text-secondary text-sm leading-relaxed mb-2">
        Apakah Anda yakin ingin menghapus informasi
        <span id="delete_info_judul" class="theme-text-main font-semibold"></span>?
    </p>
    <p class="text-[var(--color-error-text)] text-xs font-medium mb-6">Tindakan ini tidak dapat dibatalkan.</p>

    <form id="deleteInfoForm" method="POST" action="">
        @csrf
        @method('DELETE')

        <div class="flex flex-col-reverse sm:flex-row gap-3">
            <button type="button" onclick="window.closeAdminModal('deleteInfoModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 min-h-[44px] rounded-xl bg-[#B42318] hover:bg-[#912018] text-white text-sm font-semibold transition">
                Hapus Informasi
            </button>
        </div>
    </form>
</x-admin.modal>

@endsection

@push('scripts')
<script>
    function openViewInfoModal(row, triggerEl = null) {
        const d = row.dataset;

        document.getElementById('view_info_judul').value = d.judul;
        document.getElementById('view_info_kategori').value = d.kategori;
        document.getElementById('view_info_konten').value = d.konten;
        document.getElementById('view_info_date').value = d.publishedAt || '-';
        document.getElementById('view_info_status').value = d.isPublished === '1' ? 'Terbit' : 'Draf';
        document.getElementById('view_info_admin').value = d.admin;

        window.openAdminModal('viewInfoModal', triggerEl);
    }

    function openEditInfoModal(row, triggerEl = null) {
        const d = row.dataset;

        document.getElementById('edit_info_judul').value = d.judul;
        document.getElementById('edit_info_kategori').value = d.kategori;
        document.getElementById('edit_info_konten').value = d.konten;
        document.getElementById('edit_info_date').value = d.publishedAt || '';
        document.getElementById('edit_is_published').checked = d.isPublished === '1';

        document.getElementById('editInfoForm').action = d.urlUpdate;
        window.openAdminModal('editInfoModal', triggerEl);
    }

    function openDeleteInfoModal(row, triggerEl = null) {
        const d = row.dataset;

        document.getElementById('delete_info_judul').textContent = d.judul;
        document.getElementById('deleteInfoForm').action = d.urlDelete;

        window.openAdminModal('deleteInfoModal', triggerEl);
    }
</script>
@endpush
