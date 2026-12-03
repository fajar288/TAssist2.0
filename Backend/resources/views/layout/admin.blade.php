<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $title ?? 'Panel Admin - TAssist')</title>
    <script>
        (function () {
            const savedTheme = localStorage.getItem('tassist-theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="theme-bg-main theme-text-main min-h-screen antialiased">
    <a href="#main-content" class="skip-link">Langsung ke konten utama</a>

    <div class="flex min-h-screen">
        @include('components.sidebar')

        <div class="flex-1 flex flex-col min-w-0">
            @include('components.navbar')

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
        (function () {
            const modalTriggers = new Map();

            window.openAdminModal = function (modalId, triggerEl = null) {
                const modal = document.getElementById(modalId);
                if (!modal) return;

                modalTriggers.set(modalId, triggerEl || document.activeElement);
                modal.classList.remove('hidden');

                const firstFocusable = modal.querySelector('input:not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])');
                if (firstFocusable) firstFocusable.focus();
            };

            window.closeAdminModal = function (modalId) {
                const modal = document.getElementById(modalId);
                if (!modal) return;

                modal.classList.add('hidden');
                const trigger = modalTriggers.get(modalId);
                if (trigger && typeof trigger.focus === 'function') {
                    trigger.focus();
                }
                modalTriggers.delete(modalId);
            };
        })();

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;

            const openModals = document.querySelectorAll('.tassist-modal:not(.hidden)');
            if (openModals.length > 0) {
                const topModal = openModals[openModals.length - 1];
                window.closeAdminModal(topModal.id);
                return;
            }

            if (typeof window.toggleMobileSidebar === 'function') {
                const sidebar = document.getElementById('adminSidebar');
                if (sidebar && !sidebar.classList.contains('-translate-x-full')) {
                    window.toggleMobileSidebar(false, true);
                }
            }

            if (typeof window.toggleNotificationPanel === 'function') {
                const panel = document.getElementById('notificationPanel');
                if (panel && !panel.classList.contains('hidden')) {
                    window.toggleNotificationPanel(false, true);
                }
            }

            if (typeof window.toggleProfileMenu === 'function') {
                const menu = document.getElementById('adminProfileMenu');
                if (menu && !menu.classList.contains('hidden')) {
                    window.toggleProfileMenu(false, true);
                }
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
