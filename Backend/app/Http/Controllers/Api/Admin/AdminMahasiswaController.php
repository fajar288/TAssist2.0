<?php
// app/Http/Controllers/Api/Admin/AdminMahasiswaController.php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMahasiswaRequest;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminMahasiswaController extends Controller
{
    use ApiResponse;

    // GET /api/admin/mahasiswa
    public function index(Request $request): JsonResponse
    {
        $mahasiswa = Mahasiswa::with('user')
            ->when(
                $request->filled('prodi'),
                fn($q) => $q->where('prodi', 'like', '%' . $request->prodi . '%')
            )
            ->when(
                $request->filled('angkatan'),
                fn($q) => $q->where('angkatan', $request->angkatan)
            )
            ->when(
                $request->filled('search'),
                function ($q) use ($request) {
                    $search = '%' . $request->search . '%';
                    $q->where(function ($sub) use ($search) {
                        $sub->whereHas('user', function ($u) use ($search) {
                            $u->where('nama', 'like', $search)
                              ->orWhere('email', 'like', $search);
                        })->orWhere('nim', 'like', $search);
                    });
                }
            )
            ->orderByDesc('created_at')
            ->paginate($request->get('per_page', 15));

        $data = $mahasiswa->through(fn($m) => [
            'mahasiswa_id' => $m->mahasiswa_id,
            'nim'          => $m->nim,
            'prodi'        => $m->prodi,
            'angkatan'     => $m->angkatan,
            'topik_ta'     => $m->topik_ta,
            'judul_ta'     => $m->judul_ta,
            'user'         => [
                'user_id'     => $m->user?->user_id,
                'nama'        => $m->user?->nama,
                'email'       => $m->user?->email,
                'status_akun' => $m->user?->status_akun,
                'created_at'  => $m->user?->created_at?->format('Y-m-d H:i:s'),
            ],
        ]);

        return $this->successResponse('Daftar mahasiswa berhasil diambil', $data);
    }

    // POST /api/admin/mahasiswa
    public function store(Request $request): JsonResponse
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
            $created = DB::transaction(function () use ($request) {
                $user = User::create([
                    'nama'          => $request->nama,
                    'email'         => $request->email,
                    'password_hash' => Hash::make($request->password),
                    'role'          => 'mahasiswa',
                    'status_akun'   => 'aktif',
                ]);

                $mahasiswa = Mahasiswa::create([
                    'user_id'  => $user->user_id,
                    'nim'      => $request->nim,
                    'prodi'    => $request->prodi,
                    'angkatan' => $request->angkatan,
                    'topik_ta' => $request->topik_ta,
                    'judul_ta' => $request->judul_ta,
                ]);

                return ['user' => $user, 'mahasiswa' => $mahasiswa];
            });

            $user = $created['user'];
            $mahasiswa = $created['mahasiswa'];

            return $this->successResponse('Mahasiswa berhasil ditambahkan', [
                'mahasiswa_id' => $mahasiswa->mahasiswa_id,
                'nim'          => $mahasiswa->nim,
                'prodi'        => $mahasiswa->prodi,
                'angkatan'     => $mahasiswa->angkatan,
                'user'         => [
                    'user_id' => $user->user_id,
                    'nama'    => $user->nama,
                    'email'   => $user->email,
                ],
            ], 201);
        } catch (\Throwable $e) {
            report($e);
            return $this->errorResponse('Gagal menambahkan mahasiswa. Silakan coba lagi.', null, 500);
        }
    }

    // PUT /api/admin/mahasiswa/{id}
    public function update(UpdateMahasiswaRequest $request, int $id): JsonResponse
    {
        try {
            $result = DB::transaction(function () use ($request, $id) {
                $mahasiswa = Mahasiswa::with('user')
                    ->where('mahasiswa_id', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$mahasiswa) {
                    return [
                        'status' => 404,
                        'error'  => 'Data mahasiswa tidak ditemukan.',
                    ];
                }

                // Update user fields
                $userFields = [];
                if ($request->filled('nama'))        $userFields['nama']        = $request->nama;
                if ($request->filled('email'))       $userFields['email']       = $request->email;
                if ($request->filled('status_akun')) $userFields['status_akun'] = $request->status_akun;
                if (!empty($userFields)) {
                    $mahasiswa->user->update($userFields);
                }

                if (($userFields['status_akun'] ?? null) === 'nonaktif') {
                    $mahasiswa->user->revokeAllTokensAndDevices();
                }

                // Update mahasiswa fields
                $mahasiswaFields = [];
                if ($request->filled('nim'))      $mahasiswaFields['nim']      = $request->nim;
                if ($request->filled('prodi'))    $mahasiswaFields['prodi']    = $request->prodi;
                if ($request->filled('angkatan')) $mahasiswaFields['angkatan'] = $request->angkatan;
                if ($request->has('topik_ta'))    $mahasiswaFields['topik_ta'] = $request->topik_ta;
                if ($request->has('judul_ta'))    $mahasiswaFields['judul_ta'] = $request->judul_ta;
                if (!empty($mahasiswaFields)) {
                    $mahasiswa->update($mahasiswaFields);
                }

                return [
                    'status'    => 200,
                    'mahasiswa' => $mahasiswa->fresh(['user']),
                ];
            });

            if (isset($result['error'])) {
                return $this->errorResponse($result['error'], null, $result['status']);
            }

            $mahasiswa = $result['mahasiswa'];

            return $this->successResponse('Data mahasiswa berhasil diperbarui', [
                'mahasiswa_id' => $mahasiswa->mahasiswa_id,
                'nim'          => $mahasiswa->nim,
                'prodi'        => $mahasiswa->prodi,
                'angkatan'     => $mahasiswa->angkatan,
                'topik_ta'     => $mahasiswa->topik_ta,
                'judul_ta'     => $mahasiswa->judul_ta,
                'user'         => [
                    'user_id'     => $mahasiswa->user->user_id,
                    'nama'        => $mahasiswa->user->nama,
                    'email'       => $mahasiswa->user->email,
                    'status_akun' => $mahasiswa->user->status_akun,
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);
            return $this->errorResponse('Gagal memperbarui data mahasiswa. Silakan coba lagi.', null, 500);
        }
    }

    // DELETE /api/admin/mahasiswa/{id}
    public function destroy(int $id): JsonResponse
    {
        try {
            $result = Mahasiswa::destroyLocked($id);

            if (isset($result['error'])) {
                return $this->errorResponse($result['error'], null, $result['status']);
            }

            return $this->successResponse("Mahasiswa {$result['nama']} berhasil dihapus.");
        } catch (\Throwable $e) {
            report($e);
            return $this->errorResponse('Gagal menghapus mahasiswa. Silakan coba lagi.', null, 500);
        }
    }
}