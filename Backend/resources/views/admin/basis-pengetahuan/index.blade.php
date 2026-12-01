@extends('layout.admin')

@section('title', 'Basis Pengetahuan TA - TAssist Admin')
@section('page-title', 'Basis Pengetahuan TA')
@section('page-subtitle', 'Kelola artikel panduan, prosedur, format, dan FAQ untuk asisten chatbot AI')

@section('content')
<div class="space-y-6">
    {{-- Filter & Action Bar --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <form method="GET" action="{{ route('admin.basis-pengetahuan.index') }}" class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul atau isi..."
                   class="px-4 py-2 border rounded-xl theme-input text-sm focus:outline-none w-full sm:w-64" />
            <select name="kategori" class="px-4 py-2 border rounded-xl theme-input text-sm focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ request('kategori') == $cat ? 'selected' : '' }}>{{ ucfirst($cat) }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 theme-primary-btn rounded-xl text-sm font-semibold">
                Filter
            </button>
        </form>

        <a href="{{ route('admin.basis-pengetahuan.create') }}" class="px-4 py-2 theme-primary-btn rounded-xl text-sm font-semibold flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Entri Pengetahuan
        </a>
    </div>

    {{-- Table List --}}
    <div class="theme-card rounded-2xl border theme-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="theme-bg-card border-b theme-border theme-text-muted font-semibold">
                    <tr>
                        <th class="px-6 py-4">Kategori</th>
                        <th class="px-6 py-4">Judul</th>
                        <th class="px-6 py-4">Tags</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border-soft">
                    @forelse($items as $item)
                        <tr class="hover:bg-[var(--color-hover)] transition">
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-[var(--color-primary-soft)] text-[var(--color-accent)]">
                                    {{ ucfirst($item->kategori) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold theme-text-main">{{ $item->judul }}</div>
                                <div class="text-xs theme-text-muted truncate max-w-md mt-0.5">{{ Str::limit($item->konten, 80) }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @if(!empty($item->tags) && is_array($item->tags))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($item->tags as $t)
                                            <span class="px-2 py-0.5 text-xs theme-bg-input theme-text-muted border theme-border-soft rounded">{{ $t }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="theme-text-subtle text-xs">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($item->is_active)
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-[var(--color-success-bg)] text-[var(--color-success-text)]">Aktif</span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-lg theme-bg-input theme-text-muted">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <a href="{{ route('admin.basis-pengetahuan.edit', $item->id) }}" class="text-[var(--color-accent)] hover:underline font-medium text-xs">Edit</a>
                                <form action="{{ route('admin.basis-pengetahuan.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus entri ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[var(--color-error-text)] hover:underline font-medium text-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center theme-text-muted">
                                Belum ada data basis pengetahuan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="px-6 py-4 border-t theme-border">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
