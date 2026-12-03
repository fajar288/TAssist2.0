@extends('layout.admin')

@section('title', 'Konfigurasi Rekomendasi Dosen - TAssist Admin')
@section('page-title', 'Rekomendasi Dosen Pembimbing')
@section('page-subtitle', 'Pengaturan bobot pemeringkatan dan log pencarian topik skor rendah')

@section('content')
<div class="space-y-6">

    {{-- Pengaturan Bobot --}}
    <x-admin.card padding="p-5 sm:p-6" x-data="{
        alpha: @json((float) old('bobot_kemiripan', $config->bobot_kemiripan)),
        beta: @json((float) old('bobot_kuota', $config->bobot_kuota)),
        gamma: @json((float) old('bobot_beban', $config->bobot_beban)),
        threshold: @json((float) old('ambang_skor_rendah', $config->ambang_skor_rendah)),
        get total() { return (parseFloat(this.alpha || 0) + parseFloat(this.beta || 0) + parseFloat(this.gamma || 0)).toFixed(2); },
        resetDefaults() {
            this.alpha = 0.60;
            this.beta = 0.25;
            this.gamma = 0.15;
            this.threshold = 0.30;
        }
    }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b theme-border">
            <div>
                <h2 class="text-base font-bold theme-text-main">Bobot Komponen Rekomendasi (F-SUP-06)</h2>
                <p class="text-xs theme-text-muted mt-1">
                    Formula: <code class="px-1.5 py-0.5 rounded theme-bg-variant border theme-border">skor_total = α·kemiripan_topik + β·ketersediaan_kuota + γ·(1 - beban_aktif)</code>. Total α + β + γ wajib bernilai <strong>1.00</strong>.
                </p>
            </div>
            <div class="flex items-center gap-2.5 flex-shrink-0">
                <span class="px-3 py-1.5 rounded-lg text-xs font-bold"
                      :class="Math.abs(parseFloat(total) - 1.0) <= 0.001 ? 'theme-badge-success' : 'theme-badge-danger'">
                    Total: <span x-text="total"></span>
                </span>
                <button type="button" @click="resetDefaults()"
                        class="px-3.5 py-2 min-h-[44px] theme-secondary-btn text-xs font-semibold">
                    Atur ke Bawaan
                </button>
            </div>
        </div>

        <form action="{{ route('admin.rekomendasi.update') }}" method="POST" class="pt-5 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label for="bobot_kemiripan" class="block text-xs font-semibold theme-text-main mb-1.5">α &middot; Kemiripan Topik (TF-IDF)</label>
                    <input id="bobot_kemiripan" type="number" step="0.01" min="0" max="1" name="bobot_kemiripan" x-model="alpha" required
                           class="w-full text-sm rounded-xl border px-3.5 py-2.5 min-h-[44px] theme-input">
                </div>

                <div>
                    <label for="bobot_kuota" class="block text-xs font-semibold theme-text-main mb-1.5">β &middot; Ketersediaan Kuota</label>
                    <input id="bobot_kuota" type="number" step="0.01" min="0" max="1" name="bobot_kuota" x-model="beta" required
                           class="w-full text-sm rounded-xl border px-3.5 py-2.5 min-h-[44px] theme-input">
                </div>

                <div>
                    <label for="bobot_beban" class="block text-xs font-semibold theme-text-main mb-1.5">γ &middot; Beban Aktif Rendah</label>
                    <input id="bobot_beban" type="number" step="0.01" min="0" max="1" name="bobot_beban" x-model="gamma" required
                           class="w-full text-sm rounded-xl border px-3.5 py-2.5 min-h-[44px] theme-input">
                </div>

                <div>
                    <label for="ambang_skor_rendah" class="block text-xs font-semibold theme-text-main mb-1.5">Ambang Log Skor Rendah</label>
                    <input id="ambang_skor_rendah" type="number" step="0.01" min="0" max="1" name="ambang_skor_rendah" x-model="threshold" required
                           class="w-full text-sm rounded-xl border px-3.5 py-2.5 min-h-[44px] theme-input">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="px-5 py-2.5 min-h-[44px] rounded-xl theme-primary-btn text-xs sm:text-sm font-semibold">
                    Simpan Konfigurasi Bobot
                </button>
            </div>
        </form>
    </x-admin.card>

    {{-- Anonymized Low-Score Search Logs --}}
    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-5 sm:p-6 border-b theme-border">
            <div>
                <h2 class="text-base font-bold theme-text-main">Log Pencarian Topik Skor Rendah (Anonim)</h2>
                <p class="text-xs theme-text-muted mt-0.5">
                    Mencatat pencarian topik dengan kemiripan tertinggi di bawah {{ number_format($config->ambang_skor_rendah * 100, 0) }}% untuk memetakan kesenjangan keahlian dosen.
                </p>
            </div>
            <x-admin.status-badge variant="gold" :label="'Total Log: ' . $logs->total()" />
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm border-collapse">
                <thead>
                    <tr class="tassist-table-head text-xs font-semibold">
                        <th class="py-3.5 px-5">Topik Pencarian</th>
                        <th class="py-3.5 px-5">Kata Kunci (Stemmed)</th>
                        <th class="py-3.5 px-5">Kemiripan Tertinggi</th>
                        <th class="py-3.5 px-5">Kandidat</th>
                        <th class="py-3.5 px-5">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($logs as $log)
                        <tr class="tassist-table-row">
                            <td class="py-3.5 px-5 font-semibold theme-text-main max-w-xs">{{ $log->topik_kueri }}</td>
                            <td class="py-3.5 px-5">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach(($log->kata_kunci_stemmed ?? []) as $kw)
                                        <span class="px-2 py-0.5 rounded-lg theme-bg-variant theme-text-main border theme-border text-xs">{{ $kw }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3.5 px-5 font-bold text-[var(--color-gold)]">
                                {{ number_format($log->skor_tertinggi * 100, 1) }}%
                            </td>
                            <td class="py-3.5 px-5 theme-text-main font-medium">{{ $log->jumlah_kandidat }}</td>
                            <td class="py-3.5 px-5 theme-text-muted whitespace-nowrap">
                                {{ $log->created_at ? $log->created_at->format('d M Y H:i') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty-state
                                    title="Belum ada log pencarian topik skor rendah"
                                    description="Pencarian topik mahasiswa yang menghasilkan skor kemiripan di bawah ambang akan tercatat di sini secara anonim."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination :paginator="$logs" label="log" />
    </x-admin.card>

</div>
@endsection
