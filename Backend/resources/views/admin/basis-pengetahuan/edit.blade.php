@extends('layout.admin')

@section('title', 'Edit Basis Pengetahuan - TAssist Admin')
@section('page-title', 'Edit Entri Pengetahuan')
@section('page-subtitle', 'Perbarui panduan atau FAQ untuk asisten chatbot AI')

@section('content')
<div class="max-w-3xl">
    <div class="theme-card rounded-2xl border theme-border p-6">
        <form method="POST" action="{{ route('admin.basis-pengetahuan.update', $item->id) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-semibold theme-text-muted mb-1">Kategori *</label>
                <select name="kategori" required class="w-full px-4 py-2 border rounded-xl text-sm theme-input outline-none">
                    <option value="prosedur" {{ old('kategori', $item->kategori) == 'prosedur' ? 'selected' : '' }}>Prosedur</option>
                    <option value="format" {{ old('kategori', $item->kategori) == 'format' ? 'selected' : '' }}>Format Penulisan</option>
                    <option value="jadwal" {{ old('kategori', $item->kategori) == 'jadwal' ? 'selected' : '' }}>Jadwal / Kalender</option>
                    <option value="faq" {{ old('kategori', $item->kategori) == 'faq' ? 'selected' : '' }}>FAQ</option>
                    <option value="umum" {{ old('kategori', $item->kategori) == 'umum' ? 'selected' : '' }}>Umum</option>
                </select>
                @error('kategori') <p class="text-[var(--color-error-text)] text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold theme-text-muted mb-1">Judul *</label>
                <input type="text" name="judul" value="{{ old('judul', $item->judul) }}" required
                       class="w-full px-4 py-2 border rounded-xl text-sm theme-input outline-none" />
                @error('judul') <p class="text-[var(--color-error-text)] text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold theme-text-muted mb-1">Konten / Isi Lengkap *</label>
                <textarea name="konten" rows="8" required
                          class="w-full px-4 py-2 border rounded-xl text-sm theme-input outline-none">{{ old('konten', $item->konten) }}</textarea>
                @error('konten') <p class="text-[var(--color-error-text)] text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold theme-text-muted mb-1">Tags (Pisahkan dengan koma)</label>
                <input type="text" name="tags" value="{{ old('tags', is_array($item->tags) ? implode(', ', $item->tags) : '') }}"
                       class="w-full px-4 py-2 border rounded-xl text-sm theme-input outline-none" />
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $item->is_active) ? 'checked' : '' }} class="rounded border theme-border" />
                <label for="is_active" class="text-sm font-medium theme-text-main">Aktifkan untuk pencarian Chatbot</label>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t theme-border-soft">
                <a href="{{ route('admin.basis-pengetahuan.index') }}" class="px-5 py-2 border theme-border rounded-xl text-sm theme-text-muted hover:bg-[var(--color-hover)] transition">Batal</a>
                <button type="submit" class="px-5 py-2 theme-primary-btn rounded-xl text-sm font-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
