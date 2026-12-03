@php
    $adminName = session('admin_user.nama', 'Administrator');
    $adminJabatan = session('admin_user.jabatan') ?: 'Admin';
    $adminInitial = strtoupper(substr($adminName, 0, 1));
    $unreadCount = $adminUnreadCount ?? 0;
@endphp

<header class="min-h-[5rem] border-b theme-border theme-bg-surface px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-3">
    {{-- Left: Mobile trigger + Page Heading --}}
    <div class="flex items-center gap-3 min-w-0">
        <button
            id="mobileSidebarOpenBtn"
            type="button"
            onclick="toggleMobileSidebar(true)"
            aria-label="Buka menu navigasi"
            aria-controls="adminSidebar"
            aria-expanded="false"
            class="md:hidden w-11 h-11 rounded-xl border theme-icon-button flex items-center justify-center flex-shrink-0"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <div class="min-w-0">
            <h1 class="theme-text-main text-lg sm:text-xl md:text-2xl font-bold leading-tight truncate">@hasSection('page-title')@yield('page-title')@else{{ $pageTitle ?? 'Dashboard' }}@endif</h1>
            <p class="text-xs sm:text-sm theme-text-muted mt-0.5 truncate">@hasSection('page-subtitle')@yield('page-subtitle')@else Selamat datang, {{ $adminName }} @endif</p>
        </div>
    </div>

    {{-- Right: Search + Theme + Notifications + Profile --}}
    <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
        <form method="GET" action="{{ route('admin.search') }}" role="search" class="hidden md:flex items-center w-60 lg:w-72 min-h-[44px] rounded-xl border theme-input-border theme-bg-input px-3.5 py-2 focus-within:border-[var(--color-primary)]">
            <label for="globalAdminSearch" class="sr-only">Pencarian global</label>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 theme-text-muted mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input
                id="globalAdminSearch"
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari mahasiswa, dosen, info..."
                class="w-full bg-transparent text-sm theme-transparent-input"
            >
        </form>

        <a
            href="{{ route('admin.search') }}"
            aria-label="Pencarian global"
            class="md:hidden w-11 h-11 rounded-xl border theme-icon-button flex items-center justify-center"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </a>

        @include('components.theme-switcher')

        {{-- Notifications --}}
        <div class="relative">
            <button
                id="notificationTriggerBtn"
                type="button"
                onclick="toggleNotificationPanel()"
                aria-label="Buka panel notifikasi{{ $unreadCount > 0 ? ' (' . $unreadCount . ' belum dibaca)' : '' }}"
                aria-controls="notificationPanel"
                aria-expanded="false"
                class="relative w-11 h-11 rounded-xl border theme-icon-button flex items-center justify-center"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
                </svg>

                @if($unreadCount > 0)
                    <span class="absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1.5 rounded-full bg-[#B42318] text-white text-[11px] font-semibold flex items-center justify-center">
                        {{ $unreadCount }}
                    </span>
                @endif
            </button>
            @include('components.notification-panel')
        </div>

        {{-- Profile Dropdown --}}
        <div class="relative">
            <button
                id="adminProfileTriggerBtn"
                type="button"
                onclick="toggleProfileMenu()"
                aria-label="Menu profil admin"
                aria-controls="adminProfileMenu"
                aria-expanded="false"
                class="min-h-[44px] flex items-center gap-2.5 pl-1 pr-2 py-1 rounded-xl border border-transparent hover:border-[var(--color-border)] hover:bg-[var(--color-hover)] transition"
            >
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#082E6B] border border-[#D4A64A] flex items-center justify-center text-white text-sm font-bold flex-shrink-0">
                    {{ $adminInitial }}
                </div>

                <div class="hidden md:block text-left">
                    <p class="theme-text-main text-sm font-semibold leading-tight">{{ $adminName }}</p>
                    <p class="text-xs theme-text-muted mt-0.5">{{ $adminJabatan }}</p>
                </div>

                <svg xmlns="http://www.w3.org/2000/svg" class="hidden md:block w-4 h-4 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <div
                id="adminProfileMenu"
                role="menu"
                aria-labelledby="adminProfileTriggerBtn"
                class="hidden absolute right-0 top-14 z-50 w-56 rounded-2xl border theme-panel overflow-hidden py-1.5"
            >
                <div class="px-4 py-2.5 border-b theme-border">
                    <p class="text-sm font-semibold theme-text-main truncate">{{ $adminName }}</p>
                    <p class="text-xs theme-text-muted truncate">{{ session('admin_user.email', '') }}</p>
                </div>

                <a href="{{ route('admin.manage-profile.index') }}" role="menuitem" class="flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] text-sm theme-text-main hover:bg-[var(--color-hover)] transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    Kelola Profil
                </a>

                <form method="POST" action="{{ route('admin.logout') }}" class="border-t theme-border mt-1 pt-1">
                    @csrf
                    <button type="submit" role="menuitem" class="w-full flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] text-sm text-[var(--color-danger-text)] hover:bg-[var(--color-danger-bg)] transition text-left">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

<script>
    window.toggleNotificationPanel = function (force = null, restoreFocus = false) {
        const panel = document.getElementById('notificationPanel');
        const profileMenu = document.getElementById('adminProfileMenu');
        const trigger = document.getElementById('notificationTriggerBtn');
        const profileTrigger = document.getElementById('adminProfileTriggerBtn');
        if (!panel) return;

        if (profileMenu) {
            profileMenu.classList.add('hidden');
            if (profileTrigger) profileTrigger.setAttribute('aria-expanded', 'false');
        }

        const shouldOpen = force === true ? true : force === false ? false : panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !shouldOpen);
        if (trigger) {
            trigger.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
            if (!shouldOpen && restoreFocus) trigger.focus();
        }
    };

    window.toggleProfileMenu = function (force = null, restoreFocus = false) {
        const menu = document.getElementById('adminProfileMenu');
        const panel = document.getElementById('notificationPanel');
        const trigger = document.getElementById('adminProfileTriggerBtn');
        const notifTrigger = document.getElementById('notificationTriggerBtn');
        if (!menu) return;

        if (panel) {
            panel.classList.add('hidden');
            if (notifTrigger) notifTrigger.setAttribute('aria-expanded', 'false');
        }

        const shouldOpen = force === true ? true : force === false ? false : menu.classList.contains('hidden');
        menu.classList.toggle('hidden', !shouldOpen);
        if (trigger) {
            trigger.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
            if (!shouldOpen && restoreFocus) trigger.focus();
        }
    };

    document.addEventListener('click', function (e) {
        const panel = document.getElementById('notificationPanel');
        const clickedNotif = e.target.closest('#notificationTriggerBtn');
        if (panel && !panel.contains(e.target) && !clickedNotif) {
            panel.classList.add('hidden');
            const notifTrigger = document.getElementById('notificationTriggerBtn');
            if (notifTrigger) notifTrigger.setAttribute('aria-expanded', 'false');
        }

        const profileMenu = document.getElementById('adminProfileMenu');
        const clickedProfile = e.target.closest('#adminProfileTriggerBtn');
        if (profileMenu && !profileMenu.contains(e.target) && !clickedProfile) {
            profileMenu.classList.add('hidden');
            const profileTrigger = document.getElementById('adminProfileTriggerBtn');
            if (profileTrigger) profileTrigger.setAttribute('aria-expanded', 'false');
        }
    });
</script>
