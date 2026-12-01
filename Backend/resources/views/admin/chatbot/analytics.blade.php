@extends('layout.admin')

@section('title', 'Analitik Chatbot - TAssist Admin')
@section('page-title', 'Analitik Chatbot TA')
@section('page-subtitle', 'Monitoring penggunaan, topik paling sering ditanyakan, dan daftar pertanyaan belum terjawab')

@section('content')
<div class="space-y-6">

    {{-- Usage & Circuit Breaker Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Hari Ini vs Cap --}}
        <div class="theme-card rounded-2xl border theme-border p-5 border-l-4" style="border-left-color: var(--color-primary);">
            <p class="text-xs font-semibold theme-text-muted uppercase tracking-wider">Pesan Hari Ini</p>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-3xl font-extrabold theme-text-main">{{ $totalPesanHariIni }}</span>
                <span class="text-xs theme-text-subtle">/ {{ $systemLimit }} cap</span>
            </div>
            <p class="text-xs text-[var(--color-success-text)] font-medium mt-1">Tersisa {{ $sisaLimit }} kuota sistem</p>
        </div>

        {{-- Total Percakapan --}}
        <div class="theme-card rounded-2xl border theme-border p-5 border-l-4" style="border-left-color: var(--color-accent);">
            <p class="text-xs font-semibold theme-text-muted uppercase tracking-wider">Total Percakapan</p>
            <p class="text-3xl font-extrabold theme-text-main mt-2">{{ $totalPercakapan }}</p>
            <p class="text-xs theme-text-subtle mt-1">Semua thread pengguna</p>
        </div>

        {{-- Total Pesan --}}
        <div class="theme-card rounded-2xl border theme-border p-5 border-l-4 border-l-cyan-500">
            <p class="text-xs font-semibold theme-text-muted uppercase tracking-wider">Total Interaksi</p>
            <p class="text-3xl font-extrabold theme-text-main mt-2">{{ $totalPesan }}</p>
            <p class="text-xs theme-text-subtle mt-1">Pesan mahasiswa &amp; asisten</p>
        </div>

        {{-- Permintaan Ditolak (Refused) --}}
        <div class="theme-card rounded-2xl border theme-border p-5 border-l-4 border-l-[#FFB900]">
            <p class="text-xs font-semibold theme-text-muted uppercase tracking-wider">Scope Refusals (F-BOT-02)</p>
            <p class="text-3xl font-extrabold text-[#FFB900] mt-2">{{ $totalRefused }}</p>
            <p class="text-xs theme-text-subtle mt-1">Permintaan di luar cakupan</p>
        </div>
    </div>

    {{-- Main Grid: Top Topics & Unanswered Questions --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Top Topics Asked --}}
        <div class="theme-card rounded-2xl border theme-border p-6 flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold theme-text-main">Topik Paling Sering Ditanyakan</h3>
                    <p class="text-xs theme-text-muted">Berdasarkan ekstraksi kata kunci &amp; stemmer 60 hari terakhir</p>
                </div>
            </div>

            <div class="overflow-y-auto max-h-96 divide-y theme-border-soft">
                @forelse($topTopics as $topic => $count)
                    <div class="py-3 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full theme-bg-input theme-text-muted text-xs font-bold flex items-center justify-center">
                                {{ $loop->iteration }}
                            </span>
                            <span class="text-sm font-semibold theme-text-main capitalize">{{ $topic }}</span>
                        </div>
                        <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-[var(--color-primary-soft)] text-[var(--color-accent)]">
                            {{ $count }} kali
                        </span>
                    </div>
                @empty
                    <div class="py-8 text-center theme-text-muted text-sm">Belum ada data pertanyaan.</div>
                @endforelse
            </div>
        </div>

        {{-- Unanswered Questions Backlog --}}
        <div class="theme-card rounded-2xl border theme-border p-6 flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold theme-text-main">Log Pertanyaan Belum Terjawab</h3>
                    <p class="text-xs theme-text-muted">Sumber tidak ditemukan; backlog prioritas untuk Basis Pengetahuan</p>
                </div>
                <a href="{{ route('admin.basis-pengetahuan.create') }}" class="text-xs font-semibold text-[var(--color-accent)] hover:underline">
                    + Tambah Jawaban
                </a>
            </div>

            <div class="overflow-y-auto max-h-96 divide-y theme-border-soft">
                @forelse($unansweredList as $unanswered)
                    <div class="py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="text-sm font-medium theme-text-main">"{{ $unanswered['pertanyaan'] }}"</div>
                            @if(($unanswered['jumlah'] ?? 1) > 1)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[rgba(255,185,0,0.15)] text-[#FFB900] flex-shrink-0">
                                    {{ $unanswered['jumlah'] }}x
                                </span>
                            @endif
                        </div>
                        <div class="flex items-center gap-3 text-xs theme-text-subtle mt-1">
                            <span>Waktu: {{ \Carbon\Carbon::parse($unanswered['waktu'])->diffForHumans() }}</span>
                            <span>Percakapan #{{ $unanswered['percakapan_id'] }}</span>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center theme-text-muted text-sm">
                        Tidak ada log pertanyaan belum terjawab.
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection
