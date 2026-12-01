@extends('layout.admin')

@section('title', 'Manage Profile - TAssist Admin')
@section('page-title', 'Manage Profile')
@section('page-subtitle', 'Perbarui informasi akun dan kata sandi administrator')

@section('content')
@php
    $cardClass = 'rounded-3xl p-6 border theme-card';
    $labelClass = 'block theme-text-muted text-sm font-medium mb-2';
    $inputClass = 'w-full pl-12 pr-4 py-4 rounded-2xl border theme-input text-sm outline-none transition-all duration-200';
    $passwordInputClass = 'w-full pl-12 pr-12 py-4 rounded-2xl border theme-input text-sm outline-none transition-all duration-200';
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

            <!-- Left Section -->
            <div class="space-y-5">

                <!-- Profile Card -->
                <div class="{{ $cardClass }} flex flex-col items-center text-center min-h-[320px] justify-center">
                    <div class="mb-5">
                        <div class="w-28 h-28 rounded-full theme-logo-bg flex items-center justify-center text-white text-4xl font-extrabold">
                            {{ strtoupper(substr($user->nama ?: 'A', 0, 1)) }}
                        </div>
                    </div>

                    <h2 class="theme-text-main text-2xl font-bold">{{ $user->nama }}</h2>
                    <p class="theme-text-muted text-sm mt-1">{{ $user->email }}</p>

                    <span class="mt-4 px-4 py-1.5 rounded-full bg-[var(--color-primary-soft)] text-[var(--color-accent)] text-sm font-medium">
                        {{ $user->admin?->jabatan ?: 'System Administrator' }}
                    </span>
                </div>

                <!-- Account Information -->
                <div class="{{ $cardClass }}">
                    <h3 class="theme-text-main text-xl font-bold mb-5">Informasi Akun</h3>

                    <div class="space-y-0">
                        <div class="flex items-start gap-3 py-4 border-b theme-border">
                            <div class="w-10 h-10 rounded-xl bg-[var(--color-primary-soft)] flex items-center justify-center text-[var(--color-primary)] flex-shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7l7-4z"/>
                                </svg>
                            </div>

                            <div>
                                <p class="theme-text-muted text-sm">Role</p>
                                <p class="theme-text-main text-base font-semibold mt-1 capitalize">{{ $user->role }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 py-4 border-b theme-border">
                            <div class="w-10 h-10 rounded-xl bg-[var(--color-success-bg)] flex items-center justify-center text-[var(--color-success-text)] flex-shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                                    <circle cx="12" cy="12" r="9"/>
                                </svg>
                            </div>

                            <div>
                                <p class="theme-text-muted text-sm">Status</p>
                                <p class="theme-text-main text-base font-semibold mt-1">{{ $statusLabel }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 py-4">
                            <div class="w-10 h-10 rounded-xl bg-[var(--color-primary-soft)] flex items-center justify-center text-[var(--color-accent)] flex-shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A8 8 0 1118.879 17.804M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>

                            <div>
                                <p class="theme-text-muted text-sm">Terdaftar Sejak</p>
                                <p class="theme-text-main text-base font-semibold mt-1">{{ $memberSince }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Section -->
            <div class="lg:col-span-2 space-y-5">

                <!-- Personal Information -->
                <div class="{{ $cardClass }}">
                    <div class="flex items-center gap-2 mb-6">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[var(--color-accent)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A8 8 0 1118.879 17.804M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <h3 class="theme-text-main text-xl font-bold">Informasi Pribadi</h3>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="nama" class="{{ $labelClass }}">Nama Lengkap</label>
                            <div class="relative">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A8 8 0 1118.879 17.804M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>

                                <input
                                    id="nama"
                                    name="nama"
                                    type="text"
                                    required
                                    value="{{ $displayName }}"
                                    class="{{ $inputClass }}"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="email" class="{{ $labelClass }}">Alamat Email</label>
                            <div class="relative">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 12H8m8 0l-8 5m8-5l-8-5m13 10V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2z"/>
                                </svg>

                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    required
                                    value="{{ $displayEmail }}"
                                    class="{{ $inputClass }}"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="jabatan" class="{{ $labelClass }}">Jabatan</label>
                            <div class="relative">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>

                                <input
                                    id="jabatan"
                                    name="jabatan"
                                    type="text"
                                    value="{{ $displayJabatan }}"
                                    placeholder="Contoh: Koordinator TA"
                                    class="{{ $inputClass }}"
                                >
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="{{ $cardClass }}">
                    <div class="flex items-center gap-2 mb-6">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[var(--color-accent)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m6-8V7a6 6 0 10-12 0v2m-1 0h14a1 1 0 011 1v9a1 1 0 01-1 1H5a1 1 0 01-1-1v-9a1 1 0 011-1z"/>
                        </svg>
                        <h3 class="theme-text-main text-xl font-bold">Ubah Password</h3>
                    </div>

                    <div class="space-y-5">
                        <div x-data="{ show: false }">
                            <label for="current_password" class="{{ $labelClass }}">Password Saat Ini</label>
                            <div class="relative">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m6-8V7a6 6 0 10-12 0v2m-1 0h14a1 1 0 011 1v9a1 1 0 01-1 1H5a1 1 0 01-1-1v-9a1 1 0 011-1z"/>
                                </svg>

                                <input
                                    id="current_password"
                                    name="current_password"
                                    :type="show ? 'text' : 'password'"
                                    placeholder="Masukkan password saat ini"
                                    class="{{ $passwordInputClass }}"
                                >

                                <button type="button" @click="show = !show" aria-label="Tampilkan password saat ini" class="absolute right-4 top-1/2 -translate-y-1/2 theme-text-muted hover:text-[var(--color-text-main)] transition">
                                    <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.293-3.95m3.11-2.27A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.132 5.411M3 3l18 18"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div x-data="{ show: false }">
                                <label for="new_password" class="{{ $labelClass }}">Password Baru</label>
                                <div class="relative">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m6-8V7a6 6 0 10-12 0v2m-1 0h14a1 1 0 011 1v9a1 1 0 01-1 1H5a1 1 0 01-1-1v-9a1 1 0 011-1z"/>
                                    </svg>

                                    <input
                                        id="new_password"
                                        name="new_password"
                                        :type="show ? 'text' : 'password'"
                                        placeholder="Minimal 8 karakter"
                                        class="{{ $passwordInputClass }}"
                                    >

                                    <button type="button" @click="show = !show" aria-label="Tampilkan password baru" class="absolute right-4 top-1/2 -translate-y-1/2 theme-text-muted hover:text-[var(--color-text-main)] transition">
                                        <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.293-3.95m3.11-2.27A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.132 5.411M3 3l18 18"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div x-data="{ show: false }">
                                <label for="new_password_confirmation" class="{{ $labelClass }}">Konfirmasi Password</label>
                                <div class="relative">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m6-8V7a6 6 0 10-12 0v2m-1 0h14a1 1 0 011 1v9a1 1 0 01-1 1H5a1 1 0 01-1-1v-9a1 1 0 011-1z"/>
                                    </svg>

                                    <input
                                        id="new_password_confirmation"
                                        name="new_password_confirmation"
                                        :type="show ? 'text' : 'password'"
                                        placeholder="Ulangi password baru"
                                        class="{{ $passwordInputClass }}"
                                    >

                                    <button type="button" @click="show = !show" aria-label="Tampilkan konfirmasi password" class="absolute right-4 top-1/2 -translate-y-1/2 theme-text-muted hover:text-[var(--color-text-main)] transition">
                                        <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.293-3.95m3.11-2.27A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.132 5.411M3 3l18 18"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <p class="theme-text-muted text-sm">
                            Kosongkan kolom password jika tidak ingin mengganti password.
                        </p>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-3">
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl border theme-border theme-text-muted text-sm hover:bg-[var(--color-hover)] transition"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-[16px] h-[16px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Batal
                    </a>

                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl theme-primary-btn text-sm font-semibold transition"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-[16px] h-[16px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-8H7v8"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 3v5h8"/>
                        </svg>
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
