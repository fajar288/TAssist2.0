<?php
// app/Http/Controllers/Web/Admin/MahasiswaController.php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $mahasiswa = Mahasiswa::with('user')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%' . $request->search . '%';
                $q->where(function ($sub) use ($search) {
                    $sub->whereHas('user', fn ($u) =>
                        $u->where('nama', 'like', $search)
                          ->orWhere('email', 'like', $search)
                    )->orWhere('nim', 'like', $search);
                });
            })
            ->when($request->filled('prodi'), fn ($q) =>
                $q->where('prodi', $request->prodi)
            )
            ->when($request->filled('angkatan'), fn ($q) =>
                $q->where('angkatan', $request->angkatan)
            )
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $prodiList = collect(config('tassist.prodi_list', []))
            ->merge(Mahasiswa::whereNotNull('prodi')->distinct()->pluck('prodi'))
            ->map(fn ($p) => trim((string) $p))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('admin.mahasiswa.index', compact('mahasiswa', 'prodiList'));
    }

    public function store(Request $request)
    {
        $maxAngkatan = (int) date('Y') + 1;

        $request->validate([
            'nama'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'nim'      => 'required|string|numeric|digits_between:5,20|unique:mahasiswa,nim',
            'prodi'    => 'required|string|max:255',
            'angkatan' => "required|integer|min:2000|max:{$maxAngkatan}",
            'topik_ta' => 'nullable|string|max:500',
            'judul_ta' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $user = User::create([
                    'nama'          => $request->nama,
                    'email'         => $request->email,
                    'password_hash' => Hash::make($request->password),
                    'role'          => 'mahasiswa',
                    'status_akun'   => 'aktif',
                ]);

                Mahasiswa::create([
                    'user_id'  => $user->user_id,
                    'nim'      => $request->nim,
                    'prodi'    => $request->prodi,
                    'angkatan' => $request->angkatan,
                    'topik_ta' => $request->topik_ta,
                    'judul_ta' => $request->judul_ta,
                ]);
            });

            return redirect()->route('admin.mahasiswa.index')
                ->with('success', 'Mahasiswa berhasil ditambahkan.');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Gagal menambahkan mahasiswa. Silakan coba lagi.')
                ->withInput();
        }
    }

    public function update(Request $request, int $id)
    {
        $mahasiswa = Mahasiswa::with('user')->findOrFail($id);
        $maxAngkatan = (int) date('Y') + 1;

        $nimRules = ['required', 'string', Rule::unique('mahasiswa', 'nim')->ignore($id, 'mahasiswa_id')];
        if ((string) $request->input('nim') !== (string) $mahasiswa->nim) {
            array_splice($nimRules, 2, 0, ['numeric', 'digits_between:5,20']);
        }

        $request->validate([
            'nama'        => 'required|string|max:255',
            'email'       => ['required','email', Rule::unique('users','email')->ignore($mahasiswa->user_id, 'user_id')],
            'nim'         => $nimRules,
            'prodi'       => 'required|string|max:255',
            'angkatan'    => "required|integer|min:2000|max:{$maxAngkatan}",
            'topik_ta'    => 'nullable|string|max:500',
            'judul_ta'    => 'nullable|string|max:500',
            'status_akun' => 'required|in:aktif,nonaktif',
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $lockedMahasiswa = Mahasiswa::with('user')
                    ->where('mahasiswa_id', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedMahasiswa->user->update([
                    'nama'        => $request->nama,
                    'email'       => $request->email,
                    'status_akun' => $request->status_akun,
                ]);

                if ($request->status_akun === 'nonaktif') {
                    $lockedMahasiswa->user->revokeAllTokensAndDevices();
                }

                $lockedMahasiswa->update([
                    'nim'      => $request->nim,
                    'prodi'    => $request->prodi,
                    'angkatan' => $request->angkatan,
                    'topik_ta' => $request->topik_ta,
                    'judul_ta' => $request->judul_ta,
                ]);
            });

            return redirect()->route('admin.mahasiswa.index')
                ->with('success', 'Data mahasiswa berhasil diperbarui.');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Gagal memperbarui data mahasiswa. Silakan coba lagi.')
                ->withInput();
        }
    }

    public function destroy(int $id)
    {
        try {
            $result = Mahasiswa::destroyLocked($id);

            if ($result['status'] === 404) {
                abort(404);
            }

            if (isset($result['error'])) {
                return back()->with('error', $result['error']);
            }

            return redirect()->route('admin.mahasiswa.index')
                ->with('success', 'Mahasiswa berhasil dihapus.');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Gagal menghapus mahasiswa. Silakan coba lagi.');
        }
    }
}