<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $title ?? 'Portal Dosen - TAssist')</title>

    <script>
        (function () {
            const savedTheme = localStorage.getItem('tassist-theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    $navItems = [
        [
            'section' => 'Menu Utama',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dosen.dashboard', 'active' => 'dosen.dashboard', 'icon' => 'grid'],
                ['label' => 'Permohonan Bimbingan', 'route' => 'dosen.permohonan.index', 'active' => 'dosen.permohonan.*', 'icon' => 'inbox'],
                ['label' => 'Mahasiswa Bimbingan', 'route' => 'dosen.mahasiswa-bimbingan.index', 'active' => 'dosen.mahasiswa-bimbingan.*', 'icon' => 'users'],
                ['label' => 'Jadwal Bimbingan', 'route' => 'dosen.jadwal.index', 'active' => 'dosen.jadwal.*', 'icon' => 'calendar'],
                ['label' => 'Dokumen & Feedback', 'route' => 'dosen.dokumen.index', 'active' => 'dosen.dokumen.*', 'icon' => 'doc'],
                ['label' => 'Progres & Checklist', 'route' => 'dosen.progress-checklist.index', 'active' => 'dosen.progress-checklist.*', 'icon' => 'check'],
            ],
        ],
    ];
    $dosenName = session('dosen_user.nama', 'Dosen Pembimbing');
    $dosenEmail = session('dosen_user.email', '');
    $dosenInitial = strtoupper(substr($dosenName, 0, 1));
@endphp

<body class="theme-bg-main theme-text-main min-h-screen antialiased">
    <a href="#main-content" class="skip-link">Langsung ke konten utama</a>

    <div class="min-h-screen flex">
        {{-- Mobile Drawer Backdrop --}}
        <div
            id="dosenMobileBackdrop"
            onclick="toggleDosenSidebar(false, true)"
            class="hidden fixed inset-0 z-40 bg-[#091322]/60 md:hidden"
            aria-hidden="true"
        ></div>

        {{-- Sidebar --}}
        <aside
            id="dosenSidebar"
            aria-label="Navigasi portal dosen"
            class="fixed inset-y-0 left-0 z-50 w-72 md:w-64 theme-bg-sidebar border-r theme-border flex flex-col -translate-x-full md:translate-x-0 md:static transition-transform duration-200"
        >
            {{-- Brand Header --}}
            <div class="px-5 py-4 border-b theme-border flex items-center justify-between gap-3 min-h-[5rem]">
                <a href="{{ route('dosen.dashboard') }}" class="flex items-center gap-3 min-w-0">
                    <x-admin.brand-mark size="md" />
                    <div class="min-w-0">
                        <p class="theme-text-main text-base font-bold tracking-tight leading-tight truncate">TAssist</p>
                        <p class="text-xs theme-text-muted truncate">Portal Dosen</p>
                    </div>
                </a>

                <button
                    type="button"
                    onclick="toggleDosenSidebar(false, true)"
                    aria-label="Tutup menu navigasi"
                    class="md:hidden w-11 h-11 rounded-xl border theme-icon-button flex items-center justify-center flex-shrink-0"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto" aria-label="Menu utama dosen">
                @foreach ($navItems as $group)
                    <p class="text-[11px] font-semibold uppercase tracking-wider theme-text-muted px-3 mb-1.5">
                        {{ $group['section'] }}
                    </p>

                    @foreach ($group['items'] as $item)
                        @php $isActive = request()->routeIs($item['active']); @endphp
                        <a href="{{ route($item['route']) }}"
                           @if($isActive) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl border text-sm font-medium {{ $isActive ? 'theme-nav-active' : 'theme-nav-link' }}">
                            @if ($item['icon'] === 'grid')
                                <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                </svg>
                            @elseif ($item['icon'] === 'inbox')
                                <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z" />
                                </svg>
                            @elseif ($item['icon'] === 'users')
                                <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                </svg>
                            @elseif ($item['icon'] === 'calendar')
                                <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                </svg>
                            @elseif ($item['icon'] === 'doc')
                                <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                            @else
                                <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            @endif
                            <span class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                @endforeach
            </nav>

            {{-- Account + Logout --}}
            <div class="px-3 py-4 border-t theme-border space-y-3">
                <div class="px-3 py-2.5 rounded-xl theme-bg-variant border theme-border">
                    <p class="text-[11px] font-semibold uppercase tracking-wider theme-text-muted">Masuk sebagai</p>
                    <p class="text-sm font-semibold theme-text-main truncate mt-0.5">{{ $dosenName }}</p>
                    @if($dosenEmail)
                        <p class="text-xs theme-text-muted truncate">{{ $dosenEmail }}</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('dosen.logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl border theme-logout-link text-sm font-medium">
                        <svg class="w-4.5 h-4.5 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="min-h-[5rem] border-b theme-border theme-bg-surface px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        id="dosenMobileOpenBtn"
                        type="button"
                        onclick="toggleDosenSidebar(true)"
                        aria-label="Buka menu navigasi"
                        aria-controls="dosenSidebar"
                        aria-expanded="false"
                        class="md:hidden w-11 h-11 rounded-xl border theme-icon-button flex items-center justify-center flex-shrink-0"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-[var(--color-gold)]">Portal Dosen</p>
                        <p class="theme-text-main text-base sm:text-lg font-bold leading-tight truncate">{{ $dosenName }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
                    @include('components.theme-switcher')

                    <div class="hidden sm:flex items-center gap-2.5 pl-1">
                        <div class="w-10 h-10 rounded-xl bg-[#082E6B] border border-[#D4A64A] flex items-center justify-center text-white text-sm font-bold flex-shrink-0">
                            {{ $dosenInitial }}
                        </div>
                    </div>

                    <form method="POST" action="{{ route('dosen.logout') }}" class="sm:block md:hidden">
                        @csrf
                        <button
                            type="submit"
                            class="px-3.5 py-2 min-h-[44px] rounded-xl border theme-logout-link text-xs font-semibold"
                        >
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <main id="main-content" tabindex="-1" class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 focus:outline-none">
                <div class="max-w-7xl mx-auto">
                    @if(session('success'))
                        <div role="status" class="mb-5 flex items-center gap-3 px-4 py-3.5 rounded-xl text-sm font-medium border theme-alert-success">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if(session('error'))
                        <div role="alert" class="mb-5 flex items-center gap-3 px-4 py-3.5 rounded-xl text-sm font-medium border theme-alert-error">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM10.29 3.86 2.82 16.86A1.5 1.5 0 0 0 4.12 19h15.76a1.5 1.5 0 0 0 1.3-2.14L13.71 3.86a1.5 1.5 0 0 0-2.42 0Z"/>
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div role="alert" class="mb-5 p-4 rounded-xl text-sm border theme-alert-error">
                            <p class="font-semibold mb-1.5">Periksa kembali isian berikut:</p>
                            <ul class="list-disc list-inside space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        window.toggleDosenSidebar = function (open, restoreFocus = false) {
            const sidebar = document.getElementById('dosenSidebar');
            const backdrop = document.getElementById('dosenMobileBackdrop');
            const trigger = document.getElementById('dosenMobileOpenBtn');
            if (!sidebar || !backdrop) return;

            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
                if (trigger) trigger.setAttribute('aria-expanded', 'true');
                const closeBtn = sidebar.querySelector('button[aria-label="Tutup menu navigasi"]');
                if (closeBtn) closeBtn.focus();
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                if (trigger) {
                    trigger.setAttribute('aria-expanded', 'false');
                    if (restoreFocus) trigger.focus();
                }
            }
        };

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            const sidebar = document.getElementById('dosenSidebar');
            if (sidebar && !sidebar.classList.contains('-translate-x-full')) {
                window.toggleDosenSidebar(false, true);
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
