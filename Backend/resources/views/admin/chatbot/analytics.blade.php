@extends('layout.admin')

@section('title', 'Analitik Chatbot - TAssist Admin')
@section('page-title', 'Analitik Chatbot TA')
@section('page-subtitle', 'Pantau penggunaan, topik yang sering ditanyakan, dan daftar pertanyaan belum terjawab')

@section('content')
<div class="space-y-6">

    {{-- Usage & Circuit Breaker Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-admin.card padding="p-5">
            <p class="text-xs font-semibold theme-text-muted">Pesan Hari Ini</p>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-2xl sm:text-3xl font-bold theme-text-main">{{ $totalPesanHariIni }}</span>
                <span class="text-xs theme-text-muted">/ {{ $systemLimit }} batas</span>
            </div>
            <p class="text-xs text-[var(--color-success-text)] font-medium mt-1.5">Tersisa {{ $sisaLimit }} kuota sistem</p>
        </x-admin.card>

        <x-admin.card padding="p-5">
            <p class="text-xs font-semibold theme-text-muted">Total Percakapan</p>
            <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-2">{{ $totalPercakapan }}</p>
            <p class="text-xs theme-text-muted mt-1.5">Seluruh utas percakapan pengguna</p>
        </x-admin.card>

        <x-admin.card padding="p-5">
            <p class="text-xs font-semibold theme-text-muted">Total Interaksi</p>
            <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-2">{{ $totalPesan }}</p>
            <p class="text-xs theme-text-muted mt-1.5">Pesan mahasiswa &amp; asisten</p>
        </x-admin.card>

        <x-admin.card padding="p-5">
            <p class="text-xs font-semibold theme-text-muted">Pertanyaan Di Luar Cakupan</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-gold)] mt-2">{{ $totalRefused }}</p>
            <p class="text-xs theme-text-muted mt-1.5">Ditolak oleh aturan batas topik</p>
        </x-admin.card>
    </div>

    {{-- Main Grid: Top Topics & Unanswered Questions --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <x-admin.card padding="p-5 sm:p-6" class="flex flex-col">
            <div class="mb-4">
                <h2 class="text-base font-bold theme-text-main">Topik Paling Sering Ditanyakan</h2>
                <p class="text-xs theme-text-muted mt-0.5">Berdasarkan ekstraksi kata kunci 60 hari terakhir</p>
            </div>

            <div class="overflow-y-auto max-h-96 divide-y theme-border">
                @forelse($topTopics as $topic => $count)
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-7 h-7 rounded-lg theme-bg-variant border theme-border theme-text-main text-xs font-bold flex items-center justify-center flex-shrink-0">
                                {{ $loop->iteration }}
                            </span>
                            <span class="text-sm font-semibold theme-text-main capitalize truncate">{{ $topic }}</span>
                        </div>
                        <x-admin.status-badge variant="info" :label="$count . ' kali'" />
                    </div>
                @empty
                    <x-admin.empty-state
                        title="Belum ada data pertanyaan"
                        description="Statistik topik akan terisi otomatis saat mahasiswa berinteraksi dengan chatbot."
                    />
                @endforelse
            </div>
        </x-admin.card>

        <x-admin.card padding="p-5 sm:p-6" class="flex flex-col">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-bold theme-text-main">Daftar Pertanyaan Belum Terjawab</h2>
                    <p class="text-xs theme-text-muted mt-0.5">Prioritas untuk ditambahkan ke Basis Pengetahuan</p>
                </div>
                <a href="{{ route('admin.basis-pengetahuan.create') }}" class="inline-flex items-center px-3.5 py-2 min-h-[44px] rounded-xl theme-primary-btn text-xs font-semibold whitespace-nowrap">
                    Tambah Jawaban
                </a>
            </div>

            <div class="overflow-y-auto max-h-96 divide-y theme-border">
                @forelse($unansweredList as $unanswered)
                    <div class="py-3">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-medium theme-text-main">"{{ $unanswered['pertanyaan'] }}"</p>
                            @if(($unanswered['jumlah'] ?? 1) > 1)
                                <x-admin.status-badge variant="gold" :label="$unanswered['jumlah'] . 'x'" />
                            @endif
                        </div>
                        <div class="flex items-center gap-3 text-xs theme-text-muted mt-1">
                            <span>Waktu: {{ \Carbon\Carbon::parse($unanswered['waktu'])->diffForHumans() }}</span>
                            <span>Percakapan #{{ $unanswered['percakapan_id'] }}</span>
                        </div>
                    </div>
                @empty
                    <x-admin.empty-state
                        title="Tidak ada pertanyaan belum terjawab"
                        description="Seluruh pertanyaan mahasiswa saat ini sudah memiliki rujukan di Basis Pengetahuan."
                    />
                @endforelse
            </div>
        </x-admin.card>

    </div>
</div>
@endsection
