@props([
    'title',
    'heading',
    'subtitle',
    'action',
    'emailPlaceholder' => 'user@kampus.ac.id',
    'submitLabel' => 'Masuk',
])

<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="tassist-login-stage min-h-screen flex items-center justify-center px-4 py-8 theme-text-main antialiased"
      style="background-image: url('{{ asset('images/login-bg.webp') }}');">
    <div class="tassist-login-scrim" aria-hidden="true"></div>

    <main class="relative z-10 w-full max-w-md rounded-2xl tassist-login-glass p-6 sm:p-8">
        <div class="flex flex-col items-center text-center mb-6">
            <x-admin.brand-mark size="lg" />
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight theme-text-main mt-3.5">
                {{ $heading }}
            </h1>
            <p class="text-xs sm:text-sm tassist-login-glass-muted mt-1">
                {{ $subtitle }}
            </p>
        </div>

        <form method="POST" action="{{ $action }}" class="space-y-5">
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
                    placeholder="{{ $emailPlaceholder }}"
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
                class="w-full py-3 px-4 min-h-[44px] rounded-xl text-sm font-semibold theme-primary-btn flex items-center justify-center"
            >
                {{ $submitLabel }}
            </button>
        </form>
    </main>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</body>
</html>
