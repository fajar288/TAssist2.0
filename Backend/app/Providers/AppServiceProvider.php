<?php

namespace App\Providers;

use App\Models\AnotasiDokumen;
use App\Models\Bimbingan;
use App\Models\DosenKetersediaan;
use App\Models\PermohonanBimbingan;
use App\Models\VersiDokumen;
use App\Policies\AnotasiDokumenPolicy;
use App\Policies\BimbinganPolicy;
use App\Policies\DosenKetersediaanPolicy;
use App\Policies\PermohonanBimbinganPolicy;
use App\Policies\VersiDokumenPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use App\Services\AdminNotificationService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(VersiDokumen::class, VersiDokumenPolicy::class);
        Gate::policy(AnotasiDokumen::class, AnotasiDokumenPolicy::class);
        Gate::policy(PermohonanBimbingan::class, PermohonanBimbinganPolicy::class);
        Gate::policy(DosenKetersediaan::class, DosenKetersediaanPolicy::class);
        Gate::policy(Bimbingan::class, BimbinganPolicy::class);

        // T-34 (F-BOT-04): Per-user daily rate limit (50 messages/day)
        RateLimiter::for('chatbot', function (Request $request) {
            $limit = (int) config('chatbot.per_user_daily_limit', 50);
            $userId = $request->user()?->user_id ?? $request->ip();

            return Limit::perDay($limit)->by($userId)->response(function (Request $request, array $headers) {
                return response()->json([
                    'success' => false,
                    'message' => 'Batas harian tercapai. Silakan coba lagi besok.',
                ], 429, $headers);
            });
        });

        // T-112: Auth login brute-force protection
        RateLimiter::for('auth-login', function (Request $request) {
            $key = strtolower((string) $request->input('email', '')) . '|' . $request->ip();

            return Limit::perMinute(10)->by($key)->response(function (Request $request, array $headers) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Terlalu banyak percobaan login. Silakan coba lagi nanti.',
                    ], 429, $headers);
                }

                return back()
                    ->withErrors(['email' => 'Terlalu banyak percobaan login. Silakan coba lagi beberapa saat.'])
                    ->withInput($request->only('email'));
            });
        });

        // T-112: Registration rate limit
        RateLimiter::for('auth-register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip())->response(function (Request $request, array $headers) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak percobaan registrasi. Silakan coba lagi nanti.',
                ], 429, $headers);
            });
        });

        // T-112: Berita Acara PIN approval brute-force protection
        RateLimiter::for('berita-acara-approve', function (Request $request) {
            $userId = $request->user()?->user_id ?? $request->ip();
            $baId = (string) ($request->route('id') ?? '0');

            return Limit::perMinute(5)->by($userId . '|' . $baId)->response(function (Request $request, array $headers) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak percobaan persetujuan Berita Acara. Silakan coba lagi nanti.',
                ], 429, $headers);
            });
        });

        // T-97: Real DB notifications for Admin Web navbar & panel
        View::composer(['components.navbar', 'components.notification-panel'], function ($view) {
            if (session()->has('admin_user')) {
                $notifData = app(AdminNotificationService::class)->getNotifications();
                $view->with('adminNotifications', $notifData['items'])
                     ->with('adminUnreadCount', $notifData['unread_count'])
                     ->with('adminReadCount', $notifData['read_count']);
            }
        });
    }
}
