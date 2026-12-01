<?php
// app/Http/Controllers/Web/Admin/DosenController.php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class DosenController extends Controller
{
    public function index(Request $request)
    {
        $query = Dosen::with('user')
        ->when($request->filled('search'), function ($q) use ($request) {
            $search = '%' . $request->search . '%';
            $q->where(function ($sub) use ($search) {
                $sub->whereHas('user', fn ($u) =>
                    $u->where('nama', 'like', $search)
                      ->orWhere('email', 'like', $search)
                )->orWhere('nid', 'like', $search);
            });
        })
        ->when($request->filled('bidang_keahlian'), fn($q) =>
            $q->where('bidang_keahlian', 'like', '%'.$request->bidang_keahlian.'%')
        )
        ->when($request->filled('kuota'), function ($q) use ($request) {
            if ($request->kuota === 'full') {
                // Kuota penuh: bimbingan aktif >= kuota
                $q->whereRaw('kuota_bimbingan <= (
                    SELECT COUNT(*) FROM bimbingan
                    WHERE bimbingan.dosen_id = dosen.dosen_id
                    AND bimbingan.status_bimbingan = "aktif"
                )');
            } elseif ($request->kuota === 'available') {
                // Masih ada sisa
                $q->whereRaw('kuota_bimbingan > (
                    SELECT COUNT(*) FROM bimbingan
                    WHERE bimbingan.dosen_id = dosen.dosen_id
                    AND bimbingan.status_bimbingan = "aktif"
                )');
            }
        })
        ->orderByDesc('created_at');

    $dosen = $query->paginate(12)->withQueryString();

    // Ambil list bidang keahlian unik untuk dropdown filter
    $bidangKeahlianList = Dosen::whereNotNull('bidang_keahlian')
        ->distinct()
        ->pluck('bidang_keahlian')
        ->sort()
        ->values();

    return view('admin.dosen.index', compact('dosen', 'bidangKeahlianList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama'            => 'required|string|max:255',
            'email'           => 'required|email|unique:users,email',
            'password'        => 'required|string|min:8',
            'nid'             => 'required|string|numeric|digits_between:5,20|unique:dosen,nid',
            'bidang_keahlian' => 'nullable|string|max:255',
            'kuota_bimbingan' => 'required|integer|min:0',
            'profil_singkat'  => 'nullable|string|max:1000',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $user = User::create([
                    'nama'          => $request->nama,
                    'email'         => $request->email,
                    'password_hash' => Hash::make($request->password),
                    'role'          => 'dosen',
                    'status_akun'   => 'aktif',
                ]);

                Dosen::create([
                    'user_id'         => $user->user_id,
                    'nid'             => $request->nid,
                    'bidang_keahlian' => $request->bidang_keahlian,
                    'kuota_bimbingan' => $request->kuota_bimbingan,
                    'profil_singkat'  => $request->profil_singkat,
                ]);
            });

            return redirect()->route('admin.dosen.index')
                ->with('success', 'Dosen berhasil ditambahkan.');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Gagal menambahkan dosen. Silakan coba lagi.')->withInput();
        }
    }

    public function update(Request $request, int $id)
    {
        $dosen = Dosen::with('user')->findOrFail($id);

        $nidRules = ['required', 'string', Rule::unique('dosen', 'nid')->ignore($id, 'dosen_id')];
        if ((string) $request->input('nid') !== (string) $dosen->nid) {
            array_splice($nidRules, 2, 0, ['numeric', 'digits_between:5,20']);
        }

        $request->validate([
            'nama'            => 'required|string|max:255',
            'email'           => ['required','email', Rule::unique('users','email')->ignore($dosen->user_id,'user_id')],
            'nid'             => $nidRules,
            'bidang_keahlian' => 'nullable|string|max:255',
            'kuota_bimbingan' => 'required|integer|min:0',
            'profil_singkat'  => 'nullable|string|max:1000',
            'status_akun'     => 'required|in:aktif,nonaktif',
        ]);

        try {
            $result = DB::transaction(function () use ($request, $id) {
                $lockedDosen = Dosen::with('user')
                    ->where('dosen_id', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $bimbinganAktif = $lockedDosen->bimbinganAktif()->count();
                if ((int) $request->kuota_bimbingan < $bimbinganAktif) {
                    return [
                        'error' => "Kuota tidak bisa kurang dari bimbingan aktif saat ini ({$bimbinganAktif}).",
                    ];
                }

                $lockedDosen->user->update([
                    'nama'        => $request->nama,
                    'email'       => $request->email,
                    'status_akun' => $request->status_akun,
                ]);

                if ($request->status_akun === 'nonaktif') {
                    $lockedDosen->user->revokeAllTokensAndDevices();
                }

                $lockedDosen->update([
                    'nid'             => $request->nid,
                    'bidang_keahlian' => $request->bidang_keahlian,
                    'kuota_bimbingan' => $request->kuota_bimbingan,
                    'profil_singkat'  => $request->profil_singkat,
                ]);

                return [];
            });

            if (isset($result['error'])) {
                return back()->with('error', $result['error'])->withInput();
            }

            return redirect()->route('admin.dosen.index')
                ->with('success', 'Data dosen berhasil diperbarui.');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Gagal memperbarui data dosen. Silakan coba lagi.')->withInput();
        }
    }

    public function destroy(int $id)
    {
        try {
            $result = Dosen::destroyLocked($id);

            if ($result['status'] === 404) {
                abort(404);
            }

            if (isset($result['error'])) {
                return back()->with('error', $result['error']);
            }

            return redirect()->route('admin.dosen.index')
                ->with('success', 'Dosen berhasil dihapus.');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Gagal menghapus dosen. Silakan coba lagi.');
        }
    }

    public function updateKuota(Request $request, int $id)
    {
        $request->validate([
            'kuota_bimbingan' => 'required|integer|min:0',
        ]);

        try {
            $result = Dosen::updateKuotaLocked($id, (int) $request->kuota_bimbingan);

            if ($result['status'] === 404) {
                abort(404);
            }

            if (isset($result['error'])) {
                return back()->with('error', $result['error']);
            }

            return back()->with('success', 'Kuota bimbingan berhasil diperbarui.');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Gagal memperbarui kuota bimbingan. Silakan coba lagi.');
        }
    }
}