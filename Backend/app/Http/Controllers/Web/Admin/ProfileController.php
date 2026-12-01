<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function index()
    {
        $adminSession = session('admin_user');
        $user = User::with('admin')->findOrFail($adminSession['user_id']);

        return view('admin.manage-profile.index', compact('user'));
    }

    public function update(Request $request)
    {
        $adminSession = session('admin_user');
        $user = User::with('admin')->findOrFail($adminSession['user_id']);

        $rules = [
            'nama'    => ['required', 'string', 'max:255'],
            'email'   => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'jabatan' => ['nullable', 'string', 'max:255'],
        ];

        $changingPassword = $request->filled('new_password')
            || $request->filled('current_password')
            || $request->filled('new_password_confirmation');

        if ($changingPassword) {
            $rules['current_password'] = ['required', 'string'];
            $rules['new_password'] = ['required', 'string', 'min:8', 'confirmed'];
        }

        $validated = $request->validate($rules, [
            'nama.required'             => 'Nama lengkap wajib diisi.',
            'email.required'            => 'Email wajib diisi.',
            'email.unique'              => 'Email sudah digunakan oleh akun lain.',
            'current_password.required' => 'Password saat ini wajib diisi untuk mengubah password.',
            'new_password.required'     => 'Password baru wajib diisi.',
            'new_password.min'          => 'Password baru minimal 8 karakter.',
            'new_password.confirmed'    => 'Konfirmasi password baru tidak cocok.',
        ]);

        if ($changingPassword && ! Hash::check($validated['current_password'], $user->password_hash)) {
            return back()
                ->withErrors(['current_password' => 'Password saat ini tidak sesuai.'])
                ->withInput($request->except(['current_password', 'new_password', 'new_password_confirmation']));
        }

        DB::transaction(function () use ($user, $validated, $changingPassword) {
            $userPayload = [
                'nama'  => $validated['nama'],
                'email' => $validated['email'],
            ];

            if ($changingPassword) {
                $userPayload['password_hash'] = Hash::make($validated['new_password']);
            }

            $user->update($userPayload);

            if ($user->admin) {
                $user->admin->update([
                    'jabatan' => $validated['jabatan'] ?? $user->admin->jabatan,
                ]);
            }
        });

        $user->refresh()->load('admin');

        session([
            'admin_user' => [
                'user_id'  => $user->user_id,
                'nama'     => $user->nama,
                'email'    => $user->email,
                'role'     => $user->role,
                'admin_id' => $user->admin?->admin_id ?? ($adminSession['admin_id'] ?? null),
                'jabatan'  => $user->admin?->jabatan ?? ($adminSession['jabatan'] ?? 'Admin'),
            ],
        ]);

        return redirect()->route('admin.manage-profile.index')
            ->with('success', 'Profil admin berhasil diperbarui.');
    }
}
