@extends('layout.admin')

@section('title', 'Edit Basis Pengetahuan - TAssist Admin')
@section('page-title', 'Ubah Entri Pengetahuan')
@section('page-subtitle', 'Perbarui panduan atau FAQ untuk asisten chatbot')

@section('content')
<div class="max-w-3xl space-y-4">
    <div>
        <a href="{{ route('admin.basis-pengetahuan.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--color-primary)] hover:underline py-1">
            &larr; Kembali ke Basis Pengetahuan
        </a>
    </div>

    <x-admin.card padding="p-6">
        <form method="POST" action="{{ route('admin.basis-pengetahuan.update', $item->id) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="kb_edit_kategori" class="block text-sm font-medium theme-text-main mb-1.5">Kategori <span class="text-[var(--color-error-text)]">*</span></label>
                <select id="kb_edit_kategori" name="kategori" required class="w-full px-4 py-2.5 min-h-[44px] border rounded-xl text-sm theme-input">
                    <option value="prosedur" {{ old('kategori', $item->kategori) == 'prosedur' ? 'selected' : '' }}>Prosedur</option>
                    <option value="format" {{ old('kategori', $item->kategori) == 'format' ? 'selected' : '' }}>Format Penulisan</option>
                    <option value="jadwal" {{ old('kategori', $item->kategori) == 'jadwal' ? 'selected' : '' }}>Jadwal / Kalender</option>
                    <option value="faq" {{ old('kategori', $item->kategori) == 'faq' ? 'selected' : '' }}>FAQ</option>
                    <option value="umum" {{ old('kategori', $item->kategori) == 'umum' ? 'selected' : '' }}>Umum</option>
                </select>
                @error('kategori') <p class="text-[var(--color-error-text)] text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="kb_edit_judul" class="block text-sm font-medium theme-text-main mb-1.5">Judul <span class="text-[var(--color-error-text)]">*</span></label>
                <input id="kb_edit_judul" type="text" name="judul" value="{{ old('judul', $item->judul) }}" required
                       class="w-full px-4 py-2.5 min-h-[44px] border rounded-xl text-sm theme-input" />
                @error('judul') <p class="text-[var(--color-error-text)] text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="kb_edit_konten" class="block text-sm font-medium theme-text-main mb-1.5">Konten / Isi Lengkap <span class="text-[var(--color-error-text)]">*</span></label>
                <textarea id="kb_edit_konten" name="konten" rows="8" required
                          class="w-full px-4 py-2.5 border rounded-xl text-sm theme-input">{{ old('konten', $item->konten) }}</textarea>
                @error('konten') <p class="text-[var(--color-error-text)] text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="kb_edit_tags" class="block text-sm font-medium theme-text-main mb-1.5">Kata Kunci / Tags (pisahkan dengan koma)</label>
                <input id="kb_edit_tags" type="text" name="tags" value="{{ old('tags', is_array($item->tags) ? implode(', ', $item->tags) : '') }}"
                       class="w-full px-4 py-2.5 min-h-[44px] border rounded-xl text-sm theme-input" />
            </div>

            <div class="flex items-center gap-2.5 min-h-[44px]">
                <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $item->is_active) ? 'checked' : '' }} class="w-4.5 h-4.5 rounded accent-[var(--color-primary-solid)]" />
                <label for="is_active" class="text-sm font-medium theme-text-main">Aktifkan untuk pencarian Chatbot</label>
            </div>

            <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 pt-4 border-t theme-border">
                <a href="{{ route('admin.basis-pengetahuan.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">Batal</a>
                <button type="submit" class="px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </x-admin.card>
</div>
@endsection
