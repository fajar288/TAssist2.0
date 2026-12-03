@php
    $notifications = $adminNotifications ?? collect();
    $unreadCount = $adminUnreadCount ?? 0;
    $readCount = $adminReadCount ?? 0;

    if (! function_exists('notifTypeConfig')) {
        function notifTypeConfig($type) {
            return match($type) {
                'student' => [
                    'icon' => 'student',
                    'badgeClass' => 'theme-badge-info',
                ],
                'lecturer' => [
                    'icon' => 'lecturer',
                    'badgeClass' => 'theme-badge-success',
                ],
                'ta' => [
                    'icon' => 'file',
                    'badgeClass' => 'theme-badge-warning',
                ],
                'quota' => [
                    'icon' => 'gear',
                    'badgeClass' => 'theme-badge-danger',
                ],
                default => [
                    'icon' => 'shield',
                    'badgeClass' => 'theme-badge-neutral',
                ],
            };
        }
    }
@endphp

<div
    id="notificationPanel"
    role="region"
    aria-label="Daftar notifikasi"
    class="hidden absolute top-14 right-0 z-50 w-[min(92vw,420px)] rounded-2xl overflow-hidden border theme-panel"
>
    {{-- Header --}}
    <div class="flex items-center justify-between px-4 sm:px-5 py-3.5 border-b theme-border">
        <div class="flex items-center gap-2.5">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5 text-[var(--color-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
            </svg>

            <h2 class="theme-text-main text-base font-bold">Notifikasi</h2>

            @if ($unreadCount > 0)
                <span class="px-2 py-0.5 rounded-lg bg-[#B42318] text-white text-xs font-semibold leading-none">
                    {{ $unreadCount }}
                </span>
            @endif
        </div>

        <div class="flex items-center gap-1">
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-11 h-11 rounded-xl theme-text-muted hover:bg-[var(--color-hover)] hover:text-[var(--color-primary)] flex items-center justify-center transition"
                        title="Tandai semua dibaca"
                        aria-label="Tandai semua notifikasi dibaca"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M13 8l2 2 4-4"/>
                        </svg>
                    </button>
                </form>
            @endif

            @if ($notifications->count() > 0)
                <form method="POST" action="{{ route('admin.notifications.clear-all') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-11 h-11 rounded-xl theme-text-muted hover:bg-[var(--color-danger-bg)] hover:text-[var(--color-error-text)] flex items-center justify-center transition"
                        title="Bersihkan semua"
                        aria-label="Bersihkan semua notifikasi"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-7 0l1 12h6l1-12" />
                        </svg>
                    </button>
                </form>
            @endif

            <button
                type="button"
                onclick="toggleNotificationPanel(false, true)"
                class="w-11 h-11 rounded-xl theme-text-muted hover:bg-[var(--color-hover)] hover:text-[var(--color-text-main)] flex items-center justify-center transition"
                title="Tutup panel notifikasi"
                aria-label="Tutup panel notifikasi"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Status Bar --}}
    <div class="px-4 sm:px-5 py-2.5 border-b theme-border text-xs sm:text-sm theme-text-muted theme-bg-variant">
        @if ($unreadCount > 0)
            {{ $unreadCount }} belum dibaca
            <span class="mx-2" aria-hidden="true">&bull;</span>
            {{ $readCount }} dibaca
        @elseif ($notifications->count() > 0)
            Semua notifikasi telah dibaca
        @else
            Tidak ada notifikasi aktif saat ini.
        @endif
    </div>

    {{-- List --}}
    <div class="max-h-[400px] overflow-y-auto divide-y theme-border">
        @forelse ($notifications as $notif)
            @php
                $cfg = notifTypeConfig($notif['type']);
            @endphp

            <div class="relative flex items-start gap-3.5 px-4 sm:px-5 py-3.5 hover:bg-[var(--color-hover)] transition {{ !$notif['read'] ? 'bg-[var(--color-primary-soft)]' : '' }}">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5 {{ $cfg['badgeClass'] }}" aria-hidden="true">
                    @if ($cfg['icon'] === 'student')
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5V9L12 4 2 9v11h5m10 0v-5a5 5 0 00-10 0v5m10 0H7" />
                        </svg>
                    @elseif ($cfg['icon'] === 'file')
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z"/>
                        </svg>
                    @elseif ($cfg['icon'] === 'gear')
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.66 18h16.68a1 1 0 00.87-1.5l-7.5-13a1 1 0 00-1.74 0z"/>
                        </svg>
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7l7-4z"/>
                        </svg>
                    @endif
                </div>

                <a href="{{ $notif['url'] }}" class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        @if (!$notif['read'])
                            <span class="w-2 h-2 rounded-full bg-[var(--color-primary)] flex-shrink-0" aria-label="Belum dibaca"></span>
                        @endif
                        <p class="text-sm leading-snug {{ $notif['read'] ? 'theme-text-secondary font-medium' : 'theme-text-main font-semibold' }}">
                            {{ $notif['title'] }}
                        </p>
                    </div>

                    <p class="theme-text-muted text-xs mt-1 leading-relaxed">
                        {{ $notif['message'] }}
                    </p>

                    <p class="text-[var(--color-primary)] text-xs font-medium mt-1.5">
                        {{ $notif['time'] }}
                    </p>
                </a>

                <div class="flex flex-col gap-1 flex-shrink-0">
                    @if (!$notif['read'])
                        <form method="POST" action="{{ route('admin.notifications.read', $notif['id']) }}">
                            @csrf
                            <button
                                type="submit"
                                class="w-11 h-11 rounded-lg theme-badge-info flex items-center justify-center hover:opacity-90 transition"
                                title="Tandai dibaca"
                                aria-label="Tandai notifikasi ini sudah dibaca"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('admin.notifications.dismiss', $notif['id']) }}">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="w-11 h-11 rounded-lg theme-badge-danger flex items-center justify-center hover:opacity-90 transition"
                            title="Sembunyikan notifikasi"
                            aria-label="Hapus notifikasi ini"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="py-12 px-6 flex flex-col items-center justify-center text-center gap-2.5">
                <div class="w-11 h-11 rounded-xl theme-badge-neutral flex items-center justify-center" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
                    </svg>
                </div>
                <p class="theme-text-main text-sm font-semibold">Belum ada notifikasi</p>
                <p class="theme-text-muted text-xs">Aktivitas permohonan, kuota, dan dokumen terbaru akan muncul di sini.</p>
            </div>
        @endforelse
    </div>

    {{-- Footer --}}
    @if ($unreadCount > 0)
        <div class="px-5 py-3 text-center border-t theme-border theme-bg-variant">
            <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                @csrf
                <button type="submit" class="min-h-[44px] px-4 text-[var(--color-primary)] text-sm font-semibold hover:underline">
                    Tandai semua sudah dibaca
                </button>
            </form>
        </div>
    @endif
</div>
