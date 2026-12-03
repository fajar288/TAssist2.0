<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Dosen - TAssist</title>
    <script>
        (function () {
            const savedTheme = localStorage.getItem('tassist-theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col theme-bg-main theme-text-main antialiased">
    {{-- Top Navy Academic Bar --}}
    <header class="w-full bg-[#082E6B] border-b border-[#D4A64A]/50 px-4 sm:px-8 py-4">
        <div class="max-w-5xl mx-auto flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-admin.brand-mark size="sm" />
                <div>
                    <p class="text-white text-sm sm:text-base font-bold leading-tight">TAssist</p>
                    <p class="text-[#D4A64A] text-xs font-medium">Portal Pembimbingan Dosen</p>
                </div>
            </div>

            <div>
                @include('components.theme-switcher')
            </div>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-8 sm:py-12">
        <div class="w-full max-w-md rounded-2xl border theme-card overflow-hidden">
            {{-- Navy + Gold Identity Strip --}}
            <div class="bg-[#082E6B] px-6 sm:px-8 py-6 border-b border-[#D4A64A]/40">
                <div class="flex items-center gap-4">
                    <x-admin.brand-mark size="lg" />
                    <div>
                        <h1 class="text-white text-xl sm:text-2xl font-bold leading-tight">Masuk Dosen</h1>
                        <p class="text-[#E8F0FB] text-xs sm:text-sm mt-1">
                            Sistem Pembimbingan Tugas Akhir
                        </p>
                    </div>
                </div>
            </div>

            <div class="p-6 sm:p-8">
                <form method="POST" action="{{ route('dosen.login.post') }}" class="space-y-5">
                    @csrf

                    @if ($errors->any())
                        <div role="alert" class="flex items-start gap-2.5 p-3.5 rounded-xl text-sm border theme-alert-error">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.66 18h16.68a1 1 0 00.87-1.5l-7.5-13a1 1 0 00-1.74 0z"/>
                            </svg>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    @if (session('error'))
                        <div role="alert" class="flex items-start gap-2.5 p-3.5 rounded-xl text-sm border theme-alert-error">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.66 18h16.68a1 1 0 00.87-1.5l-7.5-13a1 1 0 00-1.74 0z"/>
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @if (session('success'))
                        <div role="status" class="flex items-start gap-2.5 p-3.5 rounded-xl text-sm border theme-alert-success">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    <div>
                        <label for="email" class="block text-sm mb-2 theme-text-main font-medium">
                            Alamat Email
                        </label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="dosen@kampus.ac.id"
                            autocomplete="email"
                            required
                            class="w-full px-4 py-3 min-h-[44px] rounded-xl text-sm border theme-input"
                        >
                    </div>

                    <div x-data="{ show: false }">
                        <label for="password" class="block text-sm mb-2 theme-text-main font-medium">
                            Kata Sandi
                        </label>

                        <div class="relative">
                            <input
                                :type="show ? 'text' : 'password'"
                                id="password"
                                name="password"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                                class="w-full px-4 py-3 pr-14 min-h-[44px] rounded-xl text-sm border theme-input"
                            >

                            <button
                                type="button"
                                @click="show = !show"
                                :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                :aria-pressed="show.toString()"
                                class="absolute right-1.5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-lg theme-text-muted hover:text-[var(--color-primary)] hover:bg-[var(--color-primary-soft)] flex items-center justify-center transition"
                            >
                                <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>

                                <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.293-3.95m3.11-2.27A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.97 9.97 0 01-4.132 5.411M15 12a3 3 0 00-3-3m0 0a3 3 0 00-3 3m3-3v3m0 0l6.364 6.364M12 12L5.636 18.364M3 3l18 18"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-3 px-4 rounded-xl text-sm font-semibold theme-primary-btn flex items-center justify-center"
                    >
                        Masuk ke Portal Dosen
                    </button>
                </form>
            </div>
        </div>
    </main>

    <footer class="py-4 px-4 text-center text-xs theme-text-muted">
        TAssist &middot; Akses khusus dosen pembimbing
    </footer>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</body>
</html>
