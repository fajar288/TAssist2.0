@php
    $notifications = $adminNotifications ?? collect();
    $unreadCount = $adminUnreadCount ?? 0;
    $readCount = $adminReadCount ?? 0;

    if (! function_exists('notifTypeConfig')) {
        function notifTypeConfig($type) {
            return match($type) {
                'student' => [
                    'icon' => 'student',
                    'bgClass' => 'bg-[rgba(77,163,255,0.15)]',
                    'textClass' => 'text-[#4DA3FF]',
                ],
                'lecturer' => [
                    'icon' => 'lecturer',
                    'bgClass' => 'bg-[rgba(61,220,151,0.15)]',
                    'textClass' => 'text-[#3DDC97]',
                ],
                'ta' => [
                    'icon' => 'file',
                    'bgClass' => 'bg-[rgba(255,185,0,0.15)]',
                    'textClass' => 'text-[#FFB900]',
                ],
                'quota' => [
                    'icon' => 'gear',
                    'bgClass' => 'bg-[rgba(255,77,77,0.15)]',
                    'textClass' => 'text-[#FF4D4D]',
                ],
                default => [
                    'icon' => 'shield',
                    'bgClass' => 'bg-[rgba(160,168,192,0.15)]',
                    'textClass' => 'text-[#A0A8C0]',
                ],
            };
        }
    }
@endphp

<div
    id="notificationPanel"
    class="hidden absolute top-16 right-0 z-50 w-[min(92vw,440px)] rounded-[24px] overflow-hidden border theme-card"
>
    <!-- Header -->
    <div class="flex items-center justify-between px-5 py-4 border-b theme-border">
        <div class="flex items-center gap-3">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px] text-[var(--color-accent)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
            </svg>

            <span class="theme-text-main text-[18px] font-bold">Notifikasi</span>

            @if ($unreadCount > 0)
                <span class="px-2.5 py-0.5 rounded-full bg-[#FF5A57] text-white text-xs font-bold leading-none">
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
                        class="p-2 rounded-xl theme-text-muted hover:bg-[var(--color-hover)] hover:text-[var(--color-accent)] transition"
                        title="Tandai semua dibaca"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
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
                        class="p-2 rounded-xl theme-text-muted hover:bg-[var(--color-hover)] hover:text-[var(--color-error-text)] transition"
                        title="Bersihkan semua"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-7 0l1 12h6l1-12" />
                        </svg>
                    </button>
                </form>
            @endif

            <button
                type="button"
                onclick="toggleNotificationPanel(false)"
                class="p-2 rounded-xl theme-text-muted hover:bg-[var(--color-hover)] hover:text-[var(--color-text-main)] transition"
                title="Tutup"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Info -->
    <div class="px-5 py-3 border-b theme-border text-sm theme-text-muted">
        @if ($unreadCount > 0)
            {{ $unreadCount }} belum dibaca
            <span class="mx-2 theme-text-faint">&bull;</span>
            {{ $readCount }} dibaca
        @elseif ($notifications->count() > 0)
            Semua notifikasi telah dibaca
        @else
            Tidak ada notifikasi aktif saat ini.
        @endif
    </div>

    <!-- List -->
    <div class="max-h-[420px] overflow-y-auto">
        @forelse ($notifications as $notif)
            @php
                $cfg = notifTypeConfig($notif['type']);
            @endphp

            <div
                class="group relative flex items-start gap-4 px-5 py-4 border-b theme-border-soft hover:bg-[var(--color-hover)] transition {{ !$notif['read'] ? 'bg-[var(--color-primary-soft)]' : '' }}"
            >
                @if (!$notif['read'])
                    <span class="absolute left-2 top-7 w-2 h-2 rounded-full bg-[var(--color-accent)]"></span>
                @endif

                <div
                    class="w-11 h-11 rounded-2xl flex items-center justify-center flex-shrink-0 mt-0.5 {{ $cfg['bgClass'] }} {{ $cfg['textClass'] }}"
                >
                    @if ($cfg['icon'] === 'student')
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5V9L12 4 2 9v11h5m10 0v-5a5 5 0 00-10 0v5m10 0H7" />
                        </svg>
                    @elseif ($cfg['icon'] === 'file')
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z"/>
                        </svg>
                    @elseif ($cfg['icon'] === 'gear')
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.66 18h16.68a1 1 0 00.87-1.5l-7.5-13a1 1 0 00-1.74 0z"/>
                        </svg>
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7l7-4z"/>
                        </svg>
                    @endif
                </div>

                <a href="{{ $notif['url'] }}" class="flex-1 min-w-0 pr-12">
                    <p class="text-[14px] leading-tight {{ $notif['read'] ? 'theme-text-muted font-medium' : 'theme-text-main font-bold' }}">
                        {{ $notif['title'] }}
                    </p>

                    <p class="theme-text-muted text-xs mt-1 leading-5">
                        {{ $notif['message'] }}
                    </p>

                    <p class="text-[var(--color-accent)] text-xs mt-1.5">
                        {{ $notif['time'] }}
                    </p>
                </a>

                <div class="absolute right-3 top-3 flex flex-col gap-1.5">
                    @if (!$notif['read'])
                        <form method="POST" action="{{ route('admin.notifications.read', $notif['id']) }}">
                            @csrf
                            <button
                                type="submit"
                                class="w-7 h-7 rounded-lg bg-[var(--color-primary-soft)] text-[var(--color-accent)] flex items-center justify-center"
                                title="Tandai dibaca"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-[12px] h-[12px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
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
                            class="w-7 h-7 rounded-lg bg-[var(--color-error-bg)] text-[var(--color-error-text)] flex items-center justify-center"
                            title="Sembunyikan notifikasi"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-[12px] h-[12px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="py-12 flex flex-col items-center justify-center gap-3">
                <div class="w-12 h-12 rounded-full bg-[var(--color-primary-soft)] flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 theme-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
                    </svg>
                </div>

                <p class="theme-text-muted text-sm">Tidak ada notifikasi</p>
            </div>
        @endforelse
    </div>

    <!-- Footer -->
    @if ($unreadCount > 0)
        <div class="px-5 py-3 text-center border-t theme-border">
            <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                @csrf
                <button type="submit" class="text-[var(--color-accent)] text-sm font-medium hover:text-[var(--color-primary)] transition">
                    Tandai semua sudah dibaca
                </button>
            </form>
        </div>
    @endif
</div>
