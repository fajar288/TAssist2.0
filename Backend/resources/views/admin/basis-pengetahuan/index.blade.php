@extends('layout.admin')

@section('title', 'Basis Pengetahuan TA - TAssist Admin')
@section('page-title', 'Basis Pengetahuan TA')
@section('page-subtitle', 'Kelola panduan, prosedur, format penulisan, dan pertanyaan umum untuk asisten chatbot')

@section('content')
<div class="space-y-5">
    {{-- Filter & Action Bar --}}
    <x-admin.filter-bar :action="route('admin.basis-pengetahuan.index')" class="justify-between">
        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3 flex-1">
            <div class="relative flex-1 min-w-[200px] max-w-md">
                <label for="searchKb" class="sr-only">Cari judul atau isi basis pengetahuan</label>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input id="searchKb" type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul atau isi..."
                       class="w-full pl-10 pr-4 py-2.5 min-h-[44px] border rounded-xl theme-input text-sm" />
            </div>

            <div class="w-full sm:w-auto sm:min-w-[180px]">
                <label for="filterKategoriKb" class="sr-only">Filter kategori</label>
                <select id="filterKategoriKb" name="kategori" class="w-full px-4 py-2.5 min-h-[44px] border rounded-xl theme-input text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ request('kategori') == $cat ? 'selected' : '' }}>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="px-5 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                Filter
            </button>
        </div>

        <a href="{{ route('admin.basis-pengetahuan.create') }}" class="px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold inline-flex items-center justify-center gap-2 whitespace-nowrap">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Tambah Entri
        </a>
    </x-admin.filter-bar>

    {{-- Table List --}}
    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="px-5 py-4">Kategori</th>
                        <th class="px-5 py-4">Judul</th>
                        <th class="px-5 py-4">Label Topik</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($items as $item)
                        <tr class="tassist-table-row">
                            <td class="px-5 py-4">
                                <x-admin.status-badge variant="info" :label="ucfirst($item->kategori)" />
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold theme-text-main">{{ $item->judul }}</p>
                                <p class="text-xs theme-text-muted truncate max-w-md mt-0.5">{{ Str::limit($item->konten, 80) }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if(!empty($item->tags) && is_array($item->tags))
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($item->tags as $t)
                                            <span class="px-2 py-0.5 text-xs theme-bg-variant theme-text-secondary border theme-border rounded-lg">{{ $t }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="theme-text-muted text-xs">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <x-admin.status-badge :status="$item->is_active ? 'aktif' : 'nonaktif'" />
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.basis-pengetahuan.edit', $item->id) }}"
                                       aria-label="Ubah entri {{ $item->judul }}"
                                       class="inline-flex items-center justify-center px-3.5 py-2 min-h-[44px] rounded-xl theme-badge-gold text-xs font-semibold hover:opacity-90 transition">
                                        Ubah
                                    </a>
                                    <button
                                        type="button"
                                        onclick="openDeleteKbModal('{{ route('admin.basis-pengetahuan.destroy', $item->id) }}', @js($item->judul), this)"
                                        aria-label="Hapus entri {{ $item->judul }}"
                                        class="inline-flex items-center justify-center px-3.5 py-2 min-h-[44px] rounded-xl theme-badge-danger text-xs font-semibold hover:opacity-90 transition"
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
                                    title="Belum ada data basis pengetahuan"
                                    description="Tambahkan panduan, prosedur, atau FAQ agar chatbot dapat memberikan jawaban terverifikasi."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$items" label="entri" />
    </x-admin.card>
</div>

<x-admin.modal id="deleteKbModal" title="Konfirmasi Hapus" max-width="max-w-lg">
    <p class="theme-text-secondary text-sm leading-relaxed mb-2">
        Apakah Anda yakin ingin menghapus entri
        <span id="delete_kb_judul" class="theme-text-main font-semibold"></span>?
    </p>
    <p class="text-[var(--color-error-text)] text-xs font-medium mb-6">Tindakan ini tidak dapat dibatalkan.</p>

    <form id="deleteKbForm" method="POST" action="">
        @csrf
        @method('DELETE')
        <div class="flex flex-col-reverse sm:flex-row gap-3">
            <button type="button" onclick="window.closeAdminModal('deleteKbModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 min-h-[44px] rounded-xl bg-[#B42318] hover:bg-[#912018] text-white text-sm font-semibold transition">
                Hapus Entri
            </button>
        </div>
    </form>
</x-admin.modal>
@endsection

@push('scripts')
<script>
    function openDeleteKbModal(url, judul, triggerEl = null) {
        document.getElementById('delete_kb_judul').textContent = judul;
        document.getElementById('deleteKbForm').action = url;
        window.openAdminModal('deleteKbModal', triggerEl);
    }
</script>
@endpush
