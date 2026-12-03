@extends('layout.admin')

@section('title', 'Konfigurasi Sinyal Risiko - TAssist Admin')
@section('page-title', 'Konfigurasi Scoring Engine Risiko')
@section('page-subtitle', 'Pengaturan bobot dan ambang batas sinyal deteksi dini')

@section('content')
<div class="space-y-6">

    {{-- Top Action & Notice Card --}}
    <x-admin.card padding="p-5 sm:p-6" class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-bold theme-text-main">Aturan Penilaian &amp; Normalisasi Bobot</h2>
            <p class="text-xs sm:text-sm theme-text-muted mt-1 leading-relaxed max-w-2xl">
                Sistem menghitung skor 0 sampai 100 berdasarkan bobot sinyal aktif. Jika suatu sinyal dinonaktifkan atau periode TA mahasiswa belum diatur, bobot sinyal aktif dinormalisasi ulang secara otomatis agar proporsi tetap 100%.
            </p>
        </div>
        <form action="{{ route('admin.risiko.recalculate') }}" method="POST" class="flex-shrink-0">
            @csrf
            <button type="submit"
                    class="px-4 py-2.5 min-h-[44px] rounded-xl theme-primary-btn text-xs sm:text-sm font-semibold inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Hitung Ulang Skor Sekarang
            </button>
        </form>
    </x-admin.card>

    {{-- Signal Configuration Cards --}}
    <div class="space-y-4">
        @forelse($signals as $signal)
            @php
                $normalized = $renormalized->get($signal->konfigurasi_id)?->bobot_ternormalisasi ?? 0.0;
                $sid = $signal->konfigurasi_id;
            @endphp
            <x-admin.card padding="p-5" class="{{ ! $signal->is_active ? 'opacity-75' : '' }}">
                <form action="{{ route('admin.risiko.update', $sid) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b theme-border">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-lg theme-badge-info font-bold flex items-center justify-center text-xs flex-shrink-0">
                                #{{ $sid }}
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold theme-text-main">{{ $signal->nama_sinyal }}</h3>
                                <p class="text-xs theme-text-muted mt-0.5">{{ $signal->deskripsi }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <label for="signal_active_{{ $sid }}" class="inline-flex items-center gap-2 min-h-[44px] px-2 cursor-pointer">
                                <input id="signal_active_{{ $sid }}" type="checkbox" name="is_active" value="1" {{ $signal->is_active ? 'checked' : '' }} class="w-4.5 h-4.5 rounded accent-[var(--color-primary-solid)]">
                                <span class="text-xs sm:text-sm font-semibold theme-text-main">Aktif</span>
                            </label>
                            <button type="submit" class="px-4 py-2 min-h-[44px] rounded-xl theme-primary-btn text-xs sm:text-sm font-semibold">
                                Simpan Perubahan
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-4">
                        <div>
                            <label for="signal_desc_{{ $sid }}" class="block text-xs font-semibold theme-text-main mb-1.5">Keterangan Sinyal</label>
                            <input id="signal_desc_{{ $sid }}" type="text" name="deskripsi" value="{{ $signal->deskripsi }}" required
                                   class="w-full text-xs sm:text-sm rounded-xl border px-3.5 py-2.5 min-h-[44px] theme-input">
                        </div>

                        <div>
                            <div class="flex justify-between items-center gap-2 mb-1.5">
                                <label for="signal_bobot_{{ $sid }}" class="text-xs font-semibold theme-text-main">Bobot Dasar (0.00 - 1.00)</label>
                                @if($signal->bobot > 0 && $signal->is_active)
                                    <x-admin.status-badge variant="gold" :label="'Ternormalisasi: ' . round($normalized * 100, 1) . '%'" />
                                @endif
                            </div>
                            <input id="signal_bobot_{{ $sid }}" type="number" step="0.01" min="0" max="1" name="bobot" value="{{ $signal->bobot }}" required
                                   class="w-full text-xs sm:text-sm rounded-xl border px-3.5 py-2.5 min-h-[44px] theme-input">
                        </div>

                        <div>
                            <p class="block text-xs font-semibold theme-text-main mb-1.5">Ambang Batas</p>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach(($signal->ambang_batas ?? []) as $key => $val)
                                    <div>
                                        <label for="signal_thresh_{{ $sid }}_{{ $key }}" class="text-[11px] uppercase font-semibold theme-text-muted block mb-1">{{ $key }}</label>
                                        <input id="signal_thresh_{{ $sid }}_{{ $key }}" type="text" name="ambang_batas[{{ $key }}]" value="{{ is_scalar($val) ? $val : '' }}" required
                                               class="w-full text-xs rounded-xl border px-3 py-2 min-h-[44px] theme-input">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </form>
            </x-admin.card>
        @empty
            <x-admin.card>
                <x-admin.empty-state
                    title="Belum ada konfigurasi sinyal risiko"
                    description="Tambahkan konfigurasi sinyal melalui seeder atau migrasi awal."
                />
            </x-admin.card>
        @endforelse
    </div>

</div>
@endsection
