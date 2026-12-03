@extends('layout.admin')

@section('title', 'Pencarian Global - TAssist Admin')
@section('page-title', 'Pencarian Global')
@section('page-subtitle', 'Cari data mahasiswa, dosen pembimbing, dan informasi TA')

@section('content')
<div class="space-y-6">
    <x-admin.filter-bar :action="route('admin.search')">
        <div class="relative flex-1 min-w-[220px]">
            <label for="searchGlobalPage" class="sr-only">Kata kunci pencarian</label>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input
                id="searchGlobalPage"
                type="search"
                name="q"
                value="{{ $q }}"
                placeholder="Ketik nama, NIM, NID, prodi, atau judul informasi..."
                class="w-full pl-10 pr-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm"
                autofocus
            >
        </div>
        <button type="submit" class="px-6 py-2.5 min-h-[44px] rounded-xl theme-primary-btn text-sm font-semibold">
            Cari
        </button>
    </x-admin.filter-bar>

    @if($q === '')
        <x-admin.card padding="p-8">
            <x-admin.empty-state
                title="Mulai pencarian data"
                description="Masukkan nama, NIM, NID, program studi, atau judul informasi TA pada kolom di atas."
            />
        </x-admin.card>
    @else
        @php
            $totalHits = $mahasiswaResults->count() + $dosenResults->count() + $informasiResults->count();
        @endphp

        <p class="text-sm theme-text-muted">
            Ditemukan <strong class="theme-text-main">{{ $totalHits }}</strong> hasil untuk <strong class="theme-text-main">"{{ $q }}"</strong>.
        </p>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- Mahasiswa --}}
            <x-admin.card padding="p-5" class="space-y-3">
                <div class="flex items-center justify-between gap-2 border-b theme-border pb-3">
                    <h2 class="text-base font-bold theme-text-main">Mahasiswa ({{ $mahasiswaResults->count() }})</h2>
                    <a href="{{ route('admin.mahasiswa.index', ['search' => $q]) }}" class="text-xs font-semibold text-[var(--color-primary)] hover:underline py-1">
                        Lihat di Daftar
                    </a>
                </div>
                @forelse($mahasiswaResults as $m)
                    <a href="{{ route('admin.mahasiswa.index', ['search' => $m->nim]) }}" class="block p-3.5 min-h-[44px] rounded-xl border theme-border hover:bg-[var(--color-hover)] hover:border-[var(--color-primary)] transition">
                        <p class="text-sm font-semibold theme-text-main">{{ $m->user?->nama ?? '-' }}</p>
                        <p class="text-xs theme-text-muted mt-0.5">{{ $m->nim }} &bull; {{ $m->prodi }}</p>
                        @if($m->judul_ta)
                            <p class="text-xs theme-text-secondary truncate mt-1">{{ $m->judul_ta }}</p>
                        @endif
                    </a>
                @empty
                    <x-admin.empty-state
                        title="Tidak ada mahasiswa yang cocok"
                        description="Coba kata kunci lain untuk mencari data mahasiswa."
                    />
                @endforelse
            </x-admin.card>

            {{-- Dosen --}}
            <x-admin.card padding="p-5" class="space-y-3">
                <div class="flex items-center justify-between gap-2 border-b theme-border pb-3">
                    <h2 class="text-base font-bold theme-text-main">Dosen ({{ $dosenResults->count() }})</h2>
                    <a href="{{ route('admin.dosen.index', ['search' => $q]) }}" class="text-xs font-semibold text-[var(--color-primary)] hover:underline py-1">
                        Lihat di Daftar
                    </a>
                </div>
                @forelse($dosenResults as $d)
                    <a href="{{ route('admin.dosen.index', ['search' => $d->nid]) }}" class="block p-3.5 min-h-[44px] rounded-xl border theme-border hover:bg-[var(--color-hover)] hover:border-[var(--color-primary)] transition">
                        <p class="text-sm font-semibold theme-text-main">{{ $d->user?->nama ?? '-' }}</p>
                        <p class="text-xs theme-text-muted mt-0.5">NID: {{ $d->nid }} &bull; Kuota {{ $d->kuota_bimbingan }}</p>
                        @if($d->bidang_keahlian)
                            <p class="text-xs theme-text-secondary truncate mt-1">{{ $d->bidang_keahlian }}</p>
                        @endif
                    </a>
                @empty
                    <x-admin.empty-state
                        title="Tidak ada dosen yang cocok"
                        description="Coba kata kunci lain untuk mencari data dosen pembimbing."
                    />
                @endforelse
            </x-admin.card>

            {{-- Informasi TA --}}
            <x-admin.card padding="p-5" class="space-y-3">
                <div class="flex items-center justify-between gap-2 border-b theme-border pb-3">
                    <h2 class="text-base font-bold theme-text-main">Informasi TA ({{ $informasiResults->count() }})</h2>
                    <a href="{{ route('admin.informasi-ta.index', ['search' => $q]) }}" class="text-xs font-semibold text-[var(--color-primary)] hover:underline py-1">
                        Lihat di Daftar
                    </a>
                </div>
                @forelse($informasiResults as $info)
                    @php
                        $isPub = $info->published_at && $info->published_at->lte(now());
                    @endphp
                    <a href="{{ route('admin.informasi-ta.index', ['search' => $info->judul]) }}" class="block p-3.5 min-h-[44px] rounded-xl border theme-border hover:bg-[var(--color-hover)] hover:border-[var(--color-primary)] transition">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-semibold theme-text-main">{{ $info->judul }}</p>
                            <x-admin.status-badge :status="$isPub ? 'published' : 'draft'" :label="$isPub ? 'Terbit' : 'Draf'" />
                        </div>
                        <p class="text-xs theme-text-muted mt-1">{{ $info->kategori }}</p>
                    </a>
                @empty
                    <x-admin.empty-state
                        title="Tidak ada informasi TA yang cocok"
                        description="Coba kata kunci lain untuk mencari pengumuman atau panduan TA."
                    />
                @endforelse
            </x-admin.card>
        </div>
    @endif
</div>
@endsection
