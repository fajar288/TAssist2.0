@extends('layout.admin')

@section('title', 'Kuota Pembimbing - TAssist Admin')
@section('page-title', 'Kuota Dosen Pembimbing')
@section('page-subtitle', 'Kelola batas kuota bimbingan setiap dosen')

@section('content')
@php
    $inputClass = 'w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm';
    $labelClass = 'block theme-text-main text-sm font-medium mb-1.5';
@endphp

<div class="space-y-5">

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-admin.card padding="p-5" class="flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl theme-badge-info flex items-center justify-center text-lg font-bold flex-shrink-0">
                {{ $totalLecturers }}
            </div>
            <div>
                <p class="theme-text-main font-bold text-xl">{{ $totalLecturers }}</p>
                <p class="theme-text-muted text-xs sm:text-sm">Total Dosen</p>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl theme-badge-info flex items-center justify-center text-lg font-bold flex-shrink-0">
                {{ $totalSlots }}
            </div>
            <div>
                <p class="theme-text-main font-bold text-xl">{{ $totalSlots }}</p>
                <p class="theme-text-muted text-xs sm:text-sm">Total Kuota</p>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl theme-badge-gold flex items-center justify-center text-lg font-bold flex-shrink-0">
                {{ $usedSlots }}
            </div>
            <div>
                <p class="theme-text-main font-bold text-xl">{{ $usedSlots }}</p>
                <p class="theme-text-muted text-xs sm:text-sm">Terisi</p>
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5" class="flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl theme-badge-success flex items-center justify-center text-lg font-bold flex-shrink-0">
                {{ $availableSlots }}
            </div>
            <div>
                <p class="theme-text-main font-bold text-xl">{{ $availableSlots }}</p>
                <p class="theme-text-muted text-xs sm:text-sm">Sisa Tersedia</p>
            </div>
        </x-admin.card>
    </div>

    {{-- Overall Progress --}}
    <x-admin.card padding="p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="theme-text-main text-base font-bold">Utilisasi Kuota Keseluruhan</h2>
            <span class="text-[var(--color-primary)] text-sm sm:text-base font-semibold">{{ $usedPercent }}% terpakai</span>
        </div>

        <div class="h-3 rounded-full overflow-hidden tassist-progress-track">
            <div
                class="quota-progress-fill h-full rounded-full transition-all duration-300 tassist-progress-fill"
                data-progress="{{ $usedPercent }}"
            ></div>
        </div>

        <div class="flex items-center justify-between mt-2.5 text-xs sm:text-sm theme-text-muted">
            <span>{{ $usedSlots }} terisi</span>
            <span>{{ $availableSlots }} tersisa dari {{ $totalSlots }} total</span>
        </div>
    </x-admin.card>

    {{-- Search --}}
    <x-admin.filter-bar :action="route('admin.supervisor-quota.index')">
        <div class="relative flex-1 max-w-xl">
            <label for="searchQuota" class="sr-only">Cari dosen atau bidang keahlian</label>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>

            <input
                id="searchQuota"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama dosen atau bidang keahlian..."
                onchange="this.form.submit()"
                class="w-full pl-10 pr-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
            >
        </div>
    </x-admin.filter-bar>

    {{-- Table --}}
    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="px-4 py-4">Nama Dosen</th>
                        <th class="px-4 py-4">Bidang Keahlian</th>
                        <th class="px-4 py-4">Kuota Maksimal</th>
                        <th class="px-4 py-4">Bimbingan Aktif</th>
                        <th class="px-4 py-4">Sisa Slot</th>
                        <th class="px-4 py-4">Progres Kuota</th>
                        <th class="px-4 py-4">Status</th>
                        <th class="px-4 py-4 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y theme-border">
                    @forelse($dosen as $d)
                        @php
                            $bimbinganAktif = $d->bimbinganAktif()->count();
                            $kuota = $d->kuota_bimbingan;
                            $sisa = max(0, $kuota - $bimbinganAktif);
                            $pct = $kuota > 0 ? min(100, round(($bimbinganAktif / $kuota) * 100)) : 0;
                            $dosenNama = $d->user?->nama ?? 'Dosen';
                            $isFull = $sisa <= 0;
                            $isWarning = $pct > 70 && !$isFull;

                            $barTone = $isFull
                                ? 'var(--color-error-text)'
                                : ($isWarning ? 'var(--color-warning-text)' : 'var(--color-success-text)');

                            $progressTextClass = $isFull
                                ? 'text-[var(--color-error-text)]'
                                : ($isWarning ? 'text-[var(--color-warning-text)]' : 'text-[var(--color-success-text)]');

                            $statusText = $isFull ? 'Penuh' : "{$sisa} tersedia";

                            $sisaClass = $sisa === 0
                                ? 'text-[var(--color-error-text)]'
                                : ($sisa <= 1 ? 'text-[var(--color-warning-text)]' : 'text-[var(--color-success-text)]');
                        @endphp

                        <tr
                            class="tassist-table-row"
                            data-id="{{ $d->dosen_id }}"
                            data-nama="{{ $dosenNama }}"
                            data-kuota="{{ $kuota }}"
                            data-bimbingan-aktif="{{ $bimbinganAktif }}"
                            data-sisa="{{ $sisa }}"
                            data-url-kuota="{{ route('admin.supervisor-quota.update', $d->dosen_id) }}"
                        >
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-[#082E6B] border border-[#D4A64A] flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                        {{ strtoupper(substr($dosenNama, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="theme-text-main text-sm font-medium">{{ $dosenNama }}</p>
                                        <p class="text-xs theme-text-muted">{{ $d->nid }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-4 text-sm theme-text-muted">
                                {{ $d->bidang_keahlian ?? '-' }}
                            </td>

                            <td class="px-4 py-4 theme-text-main text-sm font-semibold">
                                {{ $kuota }}
                            </td>

                            <td class="px-4 py-4 theme-text-main text-sm font-medium">
                                {{ $bimbinganAktif }}
                            </td>

                            <td class="px-4 py-4">
                                <span class="text-sm font-semibold {{ $sisaClass }}">
                                    {{ $sisa }}
                                </span>
                            </td>

                            <td class="px-4 py-4 min-w-[160px]">
                                <div class="flex items-center justify-between text-xs theme-text-muted mb-1.5">
                                    <span>{{ $pct }}%</span>
                                    <span class="font-semibold {{ $progressTextClass }}">{{ $bimbinganAktif }}/{{ $kuota }}</span>
                                </div>

                                <div class="h-2 rounded-full overflow-hidden tassist-progress-track">
                                    <div
                                        class="quota-progress-fill h-full rounded-full transition-all duration-300"
                                        data-progress="{{ $pct }}"
                                        style="background-color: {{ $barTone }};"
                                    ></div>
                                </div>
                            </td>

                            <td class="px-4 py-4">
                                <x-admin.status-badge :status="$isFull ? 'penuh' : 'tersedia'" :label="$statusText" />
                            </td>

                            <td class="px-4 py-4 text-right">
                                <button
                                    type="button"
                                    onclick="openEditQuotaModal(this.closest('tr'), this)"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[44px] rounded-xl text-xs sm:text-sm font-semibold theme-badge-info hover:opacity-90 transition whitespace-nowrap"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 4h4a2 2 0 012 2v4m-9.586 9.586L3 21l1.414-4.414L14 7l3 3-9.586 9.586z"/>
                                    </svg>
                                    Ubah Kuota
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-admin.empty-state
                                    title="Tidak ada data dosen ditemukan"
                                    description="Coba kata kunci lain atau tambahkan dosen terlebih dahulu."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$dosen" label="dosen" />
    </x-admin.card>
</div>

{{-- MODAL: UBAH KUOTA --}}
<x-admin.modal id="editQuotaModal" title="Ubah Kuota Pembimbing" max-width="max-w-xl">
    <div class="rounded-xl theme-bg-variant border theme-border p-4 mb-5 space-y-2.5">
        <div class="flex justify-between gap-4 text-sm">
            <span class="theme-text-muted">Dosen</span>
            <span id="modal_nama" class="theme-text-main font-semibold text-right"></span>
        </div>

        <div class="flex justify-between gap-4 text-sm">
            <span class="theme-text-muted">Bimbingan Aktif Saat Ini</span>
            <span id="modal_current" class="theme-text-main font-semibold"></span>
        </div>

        <div class="flex justify-between gap-4 text-sm">
            <span class="theme-text-muted">Sisa Slot</span>
            <span id="modal_sisa" class="text-[var(--color-success-text)] font-semibold"></span>
        </div>
    </div>

    <form id="editQuotaForm" method="POST" action="">
        @csrf
        @method('PUT')

        <div>
            <label for="modal_kuota_input" class="{{ $labelClass }}">
                Kuota Maksimal Baru <span class="text-[var(--color-error-text)]">*</span>
            </label>

            <input
                type="number"
                name="kuota_bimbingan"
                id="modal_kuota_input"
                min="0"
                required
                class="{{ $inputClass }}"
            >

            <p class="theme-text-muted text-xs mt-1.5">
                Kuota baru tidak dapat lebih kecil dari jumlah bimbingan aktif saat ini.
            </p>
        </div>

        <div class="flex flex-col-reverse sm:flex-row gap-3 mt-6">
            <button type="button" onclick="window.closeAdminModal('editQuotaModal')" class="flex-1 py-2.5 px-4 theme-secondary-btn text-sm font-semibold">
                Batal
            </button>
            <button type="submit" class="flex-1 py-2.5 px-4 theme-primary-btn text-sm font-semibold">
                Simpan Perubahan
            </button>
        </div>
    </form>
</x-admin.modal>

@endsection

@push('scripts')
<script>
    function applyQuotaProgressBars() {
        document.querySelectorAll('.quota-progress-fill').forEach((bar) => {
            const progress = Number(bar.dataset.progress || 0);
            const safeProgress = Math.max(0, Math.min(progress, 100));

            bar.style.width = `${safeProgress}%`;
        });
    }

    function openEditQuotaModal(row, triggerEl = null) {
        const d = row.dataset;

        document.getElementById('modal_nama').textContent = d.nama;
        document.getElementById('modal_current').textContent = d.bimbinganAktif;
        document.getElementById('modal_sisa').textContent = d.sisa;
        document.getElementById('modal_kuota_input').value = d.kuota;
        document.getElementById('modal_kuota_input').min = d.bimbinganAktif;

        document.getElementById('editQuotaForm').action = d.urlKuota;
        window.openAdminModal('editQuotaModal', triggerEl);
    }

    document.addEventListener('DOMContentLoaded', applyQuotaProgressBars);
</script>
@endpush
