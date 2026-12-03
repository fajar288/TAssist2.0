@extends('layout.dosen')

@section('title', 'Permohonan Bimbingan - Portal Dosen TAssist')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <x-admin.card padding="p-5 sm:p-6">
        <div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-5">
            <div>
                <x-admin.status-badge variant="gold" label="Permohonan" class="mb-3" />
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight theme-text-main">
                    Permohonan Bimbingan
                </h1>
                <p class="text-sm theme-text-muted mt-1.5 max-w-2xl">
                    Tinjau pengajuan pembimbing tugas akhir dari mahasiswa. Terima permohonan yang sesuai atau tulis alasan penolakan.
                </p>
            </div>

            <form method="GET" action="{{ route('dosen.permohonan.index') }}" class="flex flex-col sm:flex-row gap-2.5">
                <div class="w-full sm:min-w-[180px]">
                    <label for="filterPermohonanStatus" class="sr-only">Filter status permohonan</label>
                    <select id="filterPermohonanStatus" name="status" class="w-full px-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm">
                        <option value="">Semua Status</option>
                        <option value="menunggu" {{ $status === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                        <option value="diterima" {{ $status === 'diterima' ? 'selected' : '' }}>Diterima</option>
                        <option value="ditolak" {{ $status === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>

                <button type="submit" class="px-5 py-2.5 min-h-[44px] rounded-xl theme-primary-btn text-sm font-semibold">
                    Filter
                </button>

                @if($status)
                    <a href="{{ route('dosen.permohonan.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Atur Ulang
                    </a>
                @endif
            </form>
        </div>
    </x-admin.card>

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('dosen.permohonan.index') }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Semua</p>
            <p class="text-2xl sm:text-3xl font-bold theme-text-main mt-1.5">{{ $stats['semua'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Total permohonan masuk</p>
        </a>

        <a href="{{ route('dosen.permohonan.index', ['status' => 'menunggu']) }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Menunggu</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-warning-text)] mt-1.5">{{ $stats['menunggu'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Perlu diproses</p>
        </a>

        <a href="{{ route('dosen.permohonan.index', ['status' => 'diterima']) }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Diterima</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-success-text)] mt-1.5">{{ $stats['diterima'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Sudah menjadi bimbingan</p>
        </a>

        <a href="{{ route('dosen.permohonan.index', ['status' => 'ditolak']) }}" class="block rounded-2xl border theme-card p-5 hover:border-[var(--color-primary)] transition">
            <p class="text-xs sm:text-sm theme-text-muted font-medium">Ditolak</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--color-error-text)] mt-1.5">{{ $stats['ditolak'] }}</p>
            <p class="text-xs theme-text-muted mt-2">Tidak disetujui</p>
        </a>
    </div>

    {{-- List --}}
    <x-admin.card padding="p-0" class="overflow-hidden">
        <div class="p-5 sm:p-6 border-b theme-border">
            <h2 class="font-bold text-lg theme-text-main">Daftar Permohonan</h2>
            <p class="text-xs sm:text-sm theme-text-muted mt-1">
                Data permohonan bimbingan untuk akun dosen yang sedang aktif.
            </p>
        </div>

        <div class="p-4 sm:p-5 space-y-4">
            @forelse($permohonan as $item)
                <div class="rounded-xl border theme-border p-4 sm:p-5 hover:bg-[var(--color-hover)] transition">
                    <div class="flex flex-col xl:flex-row xl:items-start xl:justify-between gap-5">
                        <div class="flex items-start gap-4 flex-1 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-[#082E6B] border border-[#D4A64A] text-white flex items-center justify-center font-bold text-sm flex-shrink-0">
                                {{ strtoupper(substr($item->mahasiswa->user->nama ?? 'M', 0, 1)) }}
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-bold text-base theme-text-main">
                                        {{ $item->mahasiswa->user->nama ?? '-' }}
                                    </h3>
                                    <x-admin.status-badge :status="$item->status ?? 'menunggu'" />
                                </div>

                                <p class="text-xs sm:text-sm theme-text-muted mt-1">
                                    {{ $item->mahasiswa->nim ?? '-' }}
                                    &bull; {{ $item->mahasiswa->prodi ?? '-' }}
                                    &bull; Angkatan {{ $item->mahasiswa->angkatan ?? '-' }}
                                </p>

                                <div class="mt-3.5 rounded-xl border theme-border theme-bg-variant p-4">
                                    <p class="text-xs font-semibold theme-text-muted">Topik TA</p>
                                    <p class="mt-1 text-sm theme-text-main font-medium leading-relaxed">
                                        {{ $item->topik_ta ?? '-' }}
                                    </p>
                                </div>

                                <p class="text-xs theme-text-muted mt-3">
                                    Diajukan pada {{ optional($item->tanggal_pengajuan)->format('d M Y') ?? '-' }}
                                </p>

                                @if($item->catatan_respons)
                                    <div class="mt-3 p-4 rounded-xl border theme-border theme-bg-variant">
                                        <p class="text-xs font-semibold theme-text-muted">Catatan Respons</p>
                                        <p class="text-sm mt-1 theme-text-main leading-relaxed">
                                            {{ $item->catatan_respons }}
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row xl:flex-col gap-2 xl:w-48 flex-shrink-0">
                            <a href="{{ route('dosen.permohonan.show', $item->permohonan_id) }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                                Detail
                            </a>

                            @if($item->status === 'menunggu')
                                <form method="POST"
                                      action="{{ route('dosen.permohonan.terima', $item->permohonan_id) }}"
                                      onsubmit="return confirm('Terima permohonan bimbingan ini?')">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="w-full px-4 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                                        Terima
                                    </button>
                                </form>

                                <details class="rounded-xl border theme-input-border theme-bg-surface">
                                    <summary class="px-4 py-2.5 min-h-[44px] flex items-center justify-center text-sm font-semibold theme-text-main">
                                        Tolak
                                    </summary>

                                    <form method="POST"
                                          action="{{ route('dosen.permohonan.tolak', $item->permohonan_id) }}"
                                          class="p-3 pt-1 space-y-2.5 border-t theme-border">
                                        @csrf
                                        @method('PUT')
                                        <label for="tolak_catatan_{{ $item->permohonan_id }}" class="sr-only">Alasan penolakan</label>
                                        <textarea id="tolak_catatan_{{ $item->permohonan_id }}"
                                                  name="catatan_respons"
                                                  rows="3"
                                                  required
                                                  placeholder="Tulis alasan penolakan..."
                                                  class="w-full px-3 py-2 rounded-xl border theme-input text-sm"></textarea>

                                        <button type="submit" class="w-full px-4 py-2.5 min-h-[44px] tassist-danger-btn text-sm font-semibold">
                                            Kirim Penolakan
                                        </button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <x-admin.empty-state
                    title="Belum ada permohonan bimbingan"
                    description="Permohonan pembimbing dari mahasiswa akan muncul di halaman ini."
                />
            @endforelse
        </div>

        <x-admin.pagination :paginator="$permohonan" label="permohonan" />
    </x-admin.card>
</div>
@endsection
