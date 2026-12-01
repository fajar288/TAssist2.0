@extends('layout.admin')

@section('title', 'Pencarian Global - TAssist Admin')
@section('page-title', 'Pencarian Global')
@section('page-subtitle', 'Cari data mahasiswa, dosen pembimbing, dan informasi TA')

@section('content')
<div class="space-y-6">
    <form method="GET" action="{{ route('admin.search') }}" class="flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[260px]">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input
                type="text"
                name="q"
                value="{{ $q }}"
                placeholder="Ketik nama, NIM, NID, prodi, atau judul informasi..."
                class="w-full pl-11 pr-4 py-3 rounded-2xl border theme-input text-sm outline-none"
                autofocus
            >
        </div>
        <button type="submit" class="px-6 py-3 rounded-2xl theme-primary-btn text-sm font-semibold transition">
            Cari
        </button>
    </form>

    @if($q === '')
        <div class="rounded-[24px] p-10 border theme-border theme-card text-center">
            <p class="theme-text-muted text-sm">Masukkan kata kunci untuk mencari data Mahasiswa, Dosen, atau Informasi TA.</p>
        </div>
    @else
        @php
            $totalHits = $mahasiswaResults->count() + $dosenResults->count() + $informasiResults->count();
        @endphp

        <p class="text-sm theme-text-muted">
            Ditemukan <strong class="theme-text-main">{{ $totalHits }}</strong> hasil untuk <strong class="theme-text-main">"{{ $q }}"</strong>.
        </p>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- Mahasiswa --}}
            <div class="rounded-[24px] p-5 border theme-border theme-card space-y-3">
                <div class="flex items-center justify-between border-b theme-border-soft pb-3">
                    <h2 class="text-base font-bold theme-text-main">Mahasiswa ({{ $mahasiswaResults->count() }})</h2>
                    <a href="{{ route('admin.mahasiswa.index', ['search' => $q]) }}" class="text-xs font-semibold text-[var(--color-accent)] hover:underline">
                        Lihat di Daftar &rarr;
                    </a>
                </div>
                @forelse($mahasiswaResults as $m)
                    <a href="{{ route('admin.mahasiswa.index', ['search' => $m->nim]) }}" class="block p-3 rounded-xl border theme-border-soft hover:bg-[var(--color-hover)] transition">
                        <p class="text-sm font-semibold theme-text-main">{{ $m->user?->nama ?? '-' }}</p>
                        <p class="text-xs theme-text-muted">{{ $m->nim }} &bull; {{ $m->prodi }}</p>
                        @if($m->judul_ta)
                            <p class="text-xs theme-text-subtle truncate mt-1">{{ $m->judul_ta }}</p>
                        @endif
                    </a>
                @empty
                    <p class="text-xs theme-text-muted py-4 text-center">Tidak ada mahasiswa yang cocok.</p>
                @endforelse
            </div>

            {{-- Dosen --}}
            <div class="rounded-[24px] p-5 border theme-border theme-card space-y-3">
                <div class="flex items-center justify-between border-b theme-border-soft pb-3">
                    <h2 class="text-base font-bold theme-text-main">Dosen ({{ $dosenResults->count() }})</h2>
                    <a href="{{ route('admin.dosen.index', ['search' => $q]) }}" class="text-xs font-semibold text-[var(--color-accent)] hover:underline">
                        Lihat di Daftar &rarr;
                    </a>
                </div>
                @forelse($dosenResults as $d)
                    <a href="{{ route('admin.dosen.index', ['search' => $d->nid]) }}" class="block p-3 rounded-xl border theme-border-soft hover:bg-[var(--color-hover)] transition">
                        <p class="text-sm font-semibold theme-text-main">{{ $d->user?->nama ?? '-' }}</p>
                        <p class="text-xs theme-text-muted">NID: {{ $d->nid }} &bull; Kuota {{ $d->kuota_bimbingan }}</p>
                        @if($d->bidang_keahlian)
                            <p class="text-xs theme-text-subtle truncate mt-1">{{ $d->bidang_keahlian }}</p>
                        @endif
                    </a>
                @empty
                    <p class="text-xs theme-text-muted py-4 text-center">Tidak ada dosen yang cocok.</p>
                @endforelse
            </div>

            {{-- Informasi TA --}}
            <div class="rounded-[24px] p-5 border theme-border theme-card space-y-3">
                <div class="flex items-center justify-between border-b theme-border-soft pb-3">
                    <h2 class="text-base font-bold theme-text-main">Informasi TA ({{ $informasiResults->count() }})</h2>
                    <a href="{{ route('admin.informasi-ta.index', ['search' => $q]) }}" class="text-xs font-semibold text-[var(--color-accent)] hover:underline">
                        Lihat di Daftar &rarr;
                    </a>
                </div>
                @forelse($informasiResults as $info)
                    <a href="{{ route('admin.informasi-ta.index', ['search' => $info->judul]) }}" class="block p-3 rounded-xl border theme-border-soft hover:bg-[var(--color-hover)] transition">
                        <p class="text-sm font-semibold theme-text-main">{{ $info->judul }}</p>
                        <p class="text-xs theme-text-muted">{{ $info->kategori }} &bull; {{ $info->published_at && $info->published_at->lte(now()) ? 'Published' : 'Draft' }}</p>
                    </a>
                @empty
                    <p class="text-xs theme-text-muted py-4 text-center">Tidak ada informasi TA yang cocok.</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
