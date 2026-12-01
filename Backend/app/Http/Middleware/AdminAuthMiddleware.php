<?php
// app/Http/Middleware/AdminAuthMiddleware.php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Cek session login admin
        if (!session()->has('admin_user')) {
            return redirect()->route('admin.login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $adminSession = session('admin_user');

        if (!is_array($adminSession) || ($adminSession['role'] ?? null) !== 'admin') {
            session()->forget('admin_user');
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->with('error', 'Akses ditolak. Hanya admin yang diizinkan.');
        }

        $user = User::with('admin')
            ->where('user_id', $adminSession['user_id'] ?? null)
            ->where('role', 'admin')
            ->first();

        if (!$user || $user->status_akun !== 'aktif' || !$user->admin) {
            session()->forget('admin_user');
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->with('error', 'Session tidak valid atau akun admin tidak aktif.');
        }

        return $next($request);
    }
}