@php
    $navItems = [
        [
            'section' => 'Menu Utama',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'grid'],
                ['label' => 'Mahasiswa', 'route' => 'admin.mahasiswa.index', 'active' => 'admin.mahasiswa.*', 'icon' => 'users'],
                ['label' => 'Dosen', 'route' => 'admin.dosen.index', 'active' => 'admin.dosen.*', 'icon' => 'academic'],
                ['label' => 'Kuota Pembimbing', 'route' => 'admin.supervisor-quota.index', 'active' => 'admin.supervisor-quota.*', 'icon' => 'chart'],
                ['label' => 'Informasi TA', 'route' => 'admin.informasi-ta.index', 'active' => 'admin.informasi-ta.*', 'icon' => 'book'],
                ['label' => 'Kelola Profil', 'route' => 'admin.manage-profile.index', 'active' => 'admin.manage-profile.*', 'icon' => 'user'],
            ],
        ],
        [
            'section' => 'Monitoring',
            'items' => [
                ['label' => 'Permohonan', 'route' => 'admin.monitoring.permohonan', 'active' => 'admin.monitoring.permohonan', 'icon' => 'inbox'],
                ['label' => 'Bimbingan', 'route' => 'admin.monitoring.bimbingan', 'active' => 'admin.monitoring.bimbingan', 'icon' => 'users'],
                ['label' => 'Jadwal', 'route' => 'admin.monitoring.jadwal', 'active' => 'admin.monitoring.jadwal', 'icon' => 'calendar'],
                ['label' => 'Dokumen TA', 'route' => 'admin.monitoring.dokumen', 'active' => 'admin.monitoring.dokumen', 'icon' => 'doc'],
                ['label' => 'Progres TA', 'route' => 'admin.monitoring.progres', 'active' => 'admin.monitoring.progres', 'icon' => 'check'],
            ],
        ],
        [
            'section' => 'Analitik & Risiko',
            'items' => [
                ['label' => 'Dashboard Analitik', 'route' => 'admin.analytics.index', 'active' => 'admin.analytics.*', 'icon' => 'trend'],
                ['label' => 'Konfigurasi Risiko', 'route' => 'admin.risiko.index', 'active' => 'admin.risiko.*', 'icon' => 'sliders'],
                ['label' => 'Periode Libur', 'route' => 'admin.periode-libur.index', 'active' => 'admin.periode-libur.*', 'icon' => 'calendar'],
            ],
        ],
        [
            'section' => 'Asisten Chatbot',
            'items' => [
                ['label' => 'Basis Pengetahuan', 'route' => 'admin.basis-pengetahuan.index', 'active' => 'admin.basis-pengetahuan.*', 'icon' => 'book'],
                ['label' => 'Analitik Chatbot', 'route' => 'admin.chatbot-analytics.index', 'active' => 'admin.chatbot-analytics.*', 'icon' => 'chat'],
            ],
        ],
        [
            'section' => 'Rekomendasi Dosen',
            'items' => [
                ['label' => 'Bobot & Log Topik', 'route' => 'admin.rekomendasi.index', 'active' => 'admin.rekomendasi.*', 'icon' => 'compass'],
            ],
        ],
    ];
@endphp

{{-- Mobile Drawer Backdrop --}}
<div
    id="mobileSidebarBackdrop"
    onclick="toggleMobileSidebar(false, true)"
    class="hidden fixed inset-0 z-40 bg-[#091322]/60 md:hidden"
    aria-hidden="true"
></div>

<aside
    id="adminSidebar"
    aria-label="Navigasi panel admin"
    class="fixed inset-y-0 left-0 z-50 w-72 md:w-64 theme-bg-sidebar border-r theme-border flex flex-col -translate-x-full md:translate-x-0 md:static transition-transform duration-200"
>
    {{-- Brand Header --}}
    <div class="px-5 py-4 border-b theme-border flex items-center justify-between gap-3 min-h-[5rem]">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
            <x-admin.brand-mark size="md" />
            <div class="min-w-0">
                <p class="theme-text-main text-base font-bold tracking-tight leading-tight truncate">TAssist</p>
                <p class="text-xs theme-text-muted truncate">Manajemen Tugas Akhir</p>
            </div>
        </a>

        <button
            type="button"
            onclick="toggleMobileSidebar(false, true)"
            aria-label="Tutup menu navigasi"
            class="md:hidden w-11 h-11 rounded-xl border theme-icon-button flex items-center justify-center flex-shrink-0"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto" aria-label="Menu utama admin">
        @foreach ($navItems as $group)
            <p class="text-[11px] font-semibold uppercase tracking-wider theme-text-muted px-3 {{ !$loop->first ? 'mt-5' : '' }} mb-1.5">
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
                    @elseif ($item['icon'] === 'users')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                        </svg>
                    @elseif ($item['icon'] === 'academic')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 3.741-3.342" />
                        </svg>
                    @elseif ($item['icon'] === 'chart')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                    @elseif ($item['icon'] === 'book')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                    @elseif ($item['icon'] === 'user')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    @elseif ($item['icon'] === 'inbox')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z" />
                        </svg>
                    @elseif ($item['icon'] === 'calendar')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                    @elseif ($item['icon'] === 'doc')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    @elseif ($item['icon'] === 'check')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    @elseif ($item['icon'] === 'trend')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5m.75-9 3-3 2.148 2.148A12.061 12.061 0 0 1 16.5 7.605" />
                        </svg>
                    @elseif ($item['icon'] === 'sliders')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                        </svg>
                    @elseif ($item['icon'] === 'chat')
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                        </svg>
                    @else
                        <svg class="w-4.5 h-4.5 flex-shrink-0 {{ $isActive ? 'theme-nav-icon-active' : 'theme-nav-icon' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm3.5-12.5-2.1 5.6-5.6 2.1 2.1-5.6 5.6-2.1Z" />
                        </svg>
                    @endif
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        @endforeach
    </nav>

    {{-- Logout --}}
    <div class="px-3 py-4 border-t theme-border">
        <form method="POST" action="{{ route('admin.logout') }}">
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

<script>
    window.toggleMobileSidebar = function (open, restoreFocus = false) {
        const sidebar = document.getElementById('adminSidebar');
        const backdrop = document.getElementById('mobileSidebarBackdrop');
        const trigger = document.getElementById('mobileSidebarOpenBtn');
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
</script>
