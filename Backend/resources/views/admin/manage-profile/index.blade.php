@extends('layout.admin')

@section('title', 'Kelola Profil - TAssist Admin')
@section('page-title', 'Kelola Profil')
@section('page-subtitle', 'Perbarui informasi akun dan kata sandi administrator')

@section('content')
@php
    $labelClass = 'block theme-text-main text-sm font-medium mb-1.5';
    $inputClass = 'w-full pl-11 pr-4 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm';
    $passwordInputClass = 'w-full pl-11 pr-14 py-2.5 min-h-[44px] rounded-xl border theme-input text-sm';
    $displayName = old('nama', $user->nama);
    $displayEmail = old('email', $user->email);
    $displayJabatan = old('jabatan', $user->admin?->jabatan ?? 'System Administrator');
    $memberSince = $user->created_at ? $user->created_at->translatedFormat('M Y') : '-';
    $statusLabel = $user->status_akun === 'aktif' ? 'Aktif' : 'Nonaktif';
@endphp

<div class="max-w-6xl">
    <form method="POST" action="{{ route('admin.manage-profile.update') }}">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

            {{-- Kolom Kiri --}}
            <div class="space-y-5">
                <x-admin.card padding="p-6" class="flex flex-col items-center text-center">
                    <div class="mb-4">
                        <div class="w-24 h-24 rounded-2xl bg-[#082E6B] border-2 border-[#D4A64A] flex items-center justify-center text-white text-3xl font-bold">
                            {{ strtoupper(substr($user->nama ?: 'A', 0, 1)) }}
                        </div>
                    </div>

                    <h2 class="theme-text-main text-xl font-bold">{{ $user->nama }}</h2>
                    <p class="theme-text-muted text-sm mt-1 break-all">{{ $user->email }}</p>

                    <div class="mt-3">
                        <x-admin.status-badge variant="gold" :label="$user->admin?->jabatan ?: 'System Administrator'" />
                    </div>
                </x-admin.card>

                <x-admin.card padding="p-6">
                    <h3 class="theme-text-main text-base font-bold mb-4">Informasi Akun</h3>

                    <div class="divide-y theme-border">
                        <div class="flex items-start gap-3 py-3.5">
                            <div class="w-10 h-10 rounded-xl theme-badge-info flex items-center justify-center flex-shrink-0" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7l7-4z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="theme-text-muted text-xs">Peran</p>
                                <p class="theme-text-main text-sm font-semibold mt-0.5 capitalize">{{ $user->role }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 py-3.5">
                            <div class="w-10 h-10 rounded-xl theme-badge-success flex items-center justify-center flex-shrink-0" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                                    <circle cx="12" cy="12" r="9"/>
                                </svg>
                            </div>
                            <div>
                                <p class="theme-text-muted text-xs">Status Akun</p>
                                <p class="theme-text-main text-sm font-semibold mt-0.5">{{ $statusLabel }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 pt-3.5">
                            <div class="w-10 h-10 rounded-xl theme-badge-gold flex items-center justify-center flex-shrink-0" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A8 8 0 1118.879 17.804M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="theme-text-muted text-xs">Terdaftar Sejak</p>
                                <p class="theme-text-main text-sm font-semibold mt-0.5">{{ $memberSince }}</p>
                            </div>
                        </div>
                    </div>
                </x-admin.card>
            </div>

            {{-- Kolom Kanan --}}
            <div class="lg:col-span-2 space-y-5">
                <x-admin.card padding="p-6">
                    <div class="flex items-center gap-2 mb-5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 text-[var(--color-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A8 8 0 1118.879 17.804M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <h3 class="theme-text-main text-base font-bold">Informasi Pribadi</h3>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="nama" class="{{ $labelClass }}">Nama Lengkap</label>
                            <div class="relative">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A8 8 0 1118.879 17.804M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <input id="nama" name="nama" type="text" required value="{{ $displayName }}" class="{{ $inputClass }}">
                            </div>
                        </div>

                        <div>
                            <label for="email" class="{{ $labelClass }}">Alamat Email</label>
                            <div class="relative">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 12H8m8 0l-8 5m8-5l-8-5m13 10V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2z"/>
                                </svg>
                                <input id="email" name="email" type="email" required value="{{ $displayEmail }}" class="{{ $inputClass }}">
                            </div>
                        </div>

                        <div>
                            <label for="jabatan" class="{{ $labelClass }}">Jabatan</label>
                            <div class="relative">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                                <input id="jabatan" name="jabatan" type="text" value="{{ $displayJabatan }}" placeholder="Contoh: Koordinator TA" class="{{ $inputClass }}">
                            </div>
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card padding="p-6">
                    <div class="flex items-center gap-2 mb-5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 text-[var(--color-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m6-8V7a6 6 0 10-12 0v2m-1 0h14a1 1 0 011 1v9a1 1 0 01-1 1H5a1 1 0 01-1-1v-9a1 1 0 011-1z"/>
                        </svg>
                        <h3 class="theme-text-main text-base font-bold">Ubah Kata Sandi</h3>
                    </div>

                    <div class="space-y-4">
                        <div x-data="{ show: false }">
                            <label for="current_password" class="{{ $labelClass }}">Kata Sandi Saat Ini</label>
                            <div class="relative">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m6-8V7a6 6 0 10-12 0v2m-1 0h14a1 1 0 011 1v9a1 1 0 01-1 1H5a1 1 0 01-1-1v-9a1 1 0 011-1z"/>
                                </svg>

                                <input id="current_password" name="current_password" :type="show ? 'text' : 'password'" placeholder="Masukkan kata sandi saat ini" class="{{ $passwordInputClass }}">

                                <button type="button" @click="show = !show" :aria-pressed="show.toString()" aria-label="Tampilkan atau sembunyikan kata sandi saat ini"
                                        class="absolute right-1 top-1/2 -translate-y-1/2 w-10 h-10 rounded-lg theme-text-muted hover:text-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] flex items-center justify-center transition">
                                    <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.293-3.95m3.11-2.27A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.132 5.411M3 3l18 18"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div x-data="{ show: false }">
                                <label for="new_password" class="{{ $labelClass }}">Kata Sandi Baru</label>
                                <div class="relative">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m6-8V7a6 6 0 10-12 0v2m-1 0h14a1 1 0 011 1v9a1 1 0 01-1 1H5a1 1 0 01-1-1v-9a1 1 0 011-1z"/>
                                    </svg>

                                    <input id="new_password" name="new_password" :type="show ? 'text' : 'password'" placeholder="Minimal 8 karakter" class="{{ $passwordInputClass }}">

                                    <button type="button" @click="show = !show" :aria-pressed="show.toString()" aria-label="Tampilkan atau sembunyikan kata sandi baru"
                                            class="absolute right-1 top-1/2 -translate-y-1/2 w-10 h-10 rounded-lg theme-text-muted hover:text-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] flex items-center justify-center transition">
                                        <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.293-3.95m3.11-2.27A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.132 5.411M3 3l18 18"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div x-data="{ show: false }">
                                <label for="new_password_confirmation" class="{{ $labelClass }}">Konfirmasi Kata Sandi</label>
                                <div class="relative">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m6-8V7a6 6 0 10-12 0v2m-1 0h14a1 1 0 011 1v9a1 1 0 01-1 1H5a1 1 0 01-1-1v-9a1 1 0 011-1z"/>
                                    </svg>

                                    <input id="new_password_confirmation" name="new_password_confirmation" :type="show ? 'text' : 'password'" placeholder="Ulangi kata sandi baru" class="{{ $passwordInputClass }}">

                                    <button type="button" @click="show = !show" :aria-pressed="show.toString()" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                            class="absolute right-1 top-1/2 -translate-y-1/2 w-10 h-10 rounded-lg theme-text-muted hover:text-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] flex items-center justify-center transition">
                                        <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.293-3.95m3.11-2.27A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.132 5.411M3 3l18 18"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <p class="theme-text-muted text-xs sm:text-sm">
                            Kosongkan kolom kata sandi jika tidak ingin mengganti kata sandi saat ini.
                        </p>
                    </div>
                </x-admin.card>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3">
                    <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] theme-secondary-btn text-sm font-semibold">
                        Batal
                    </a>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] theme-primary-btn text-sm font-semibold">
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
