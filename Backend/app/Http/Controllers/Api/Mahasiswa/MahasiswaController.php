<?php
// app/Http/Controllers/Api/Mahasiswa/MahasiswaController.php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\UpdateMahasiswaProfileRequest;
use App\Models\Mahasiswa;
use App\Models\Dosen;
use App\Services\SupervisorRecommendationService;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MahasiswaController extends Controller
{
    use ApiResponse;

    // GET /api/mahasiswa/complete-profile
    public function completeProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user || $user->role !== 'mahasiswa') {
            return $this->errorResponse(
                'Hanya mahasiswa yang dapat melengkapi profil.',
                null,
                403
            );
        }

        if ($user->mahasiswa) {
            return $this->errorResponse(
                'Profil mahasiswa sudah pernah dilengkapi.',
                null,
                409
            );
        }

        $validated = $request->validate([
            'nim'      => ['required', 'string', 'numeric', 'digits_between:5,20', 'unique:mahasiswa,nim'],
            'prodi'    => ['required', 'string', 'max:100'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:' . (date('Y') + 1)],
            'topik_ta' => ['nullable', 'string', 'max:255'],
            'judul_ta' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $mahasiswa = DB::transaction(function () use ($user, $validated) {
                return Mahasiswa::create([
                    'user_id'  => $user->user_id,
                    'nim'      => $validated['nim'],
                    'prodi'    => $validated['prodi'],
                    'angkatan' => $validated['angkatan'],
                    'topik_ta' => $validated['topik_ta'] ?? null,
                    'judul_ta' => $validated['judul_ta'] ?? null,
                ]);
            });

            return $this->successResponse('Profil mahasiswa berhasil dilengkapi.', [
                'profile' => [
                    'mahasiswa_id' => $mahasiswa->mahasiswa_id,
                    'nim'          => $mahasiswa->nim,
                    'prodi'        => $mahasiswa->prodi,
                    'angkatan'     => $mahasiswa->angkatan,
                    'topik_ta'     => $mahasiswa->topik_ta,
                    'judul_ta'     => $mahasiswa->judul_ta,
                ],
            ], 201);

        } catch (\Throwable $e) {
            report($e);
            return $this->errorResponse(
                'Gagal melengkapi profil. Silakan coba lagi.',
                null,
                500
            );
        }
    }

    // PUT /api/mahasiswa/profile
    public function updateProfile(UpdateMahasiswaProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!$user || $user->role !== 'mahasiswa') {
            return $this->errorResponse('Hanya mahasiswa yang dapat memperbarui profil.', null, 403);
        }

        $mahasiswa = $user->mahasiswa;

        if (!$mahasiswa) {
            return $this->errorResponse('Data mahasiswa tidak ditemukan.', null, 404);
        }

        try {
            DB::transaction(function () use ($request, $user, $mahasiswa) {
                if ($request->hasFile('avatar')) {
                    if ($user->avatar && !preg_match('/^https?:\/\//i', $user->avatar)) {
                        Storage::disk('public')->delete($user->avatar);
                    }
                    $path = $request->file('avatar')->store('avatars', 'public');
                    $user->avatar = $path;
                    $user->save();
                }

                $mahasiswaFields = array_filter([
                    'topik_ta' => $request->topik_ta,
                    'judul_ta' => $request->judul_ta,
                ], fn($v) => $v !== null);

                if (!empty($mahasiswaFields)) {
                    $mahasiswa->update($mahasiswaFields);
                }
            });

            $user->refresh();
            $mahasiswa->refresh();

            $avatarUrl = $user->avatar
                ? (preg_match('/^https?:\/\//i', $user->avatar) ? $user->avatar : Storage::url($user->avatar))
                : null;

            return $this->successResponse('Profil mahasiswa berhasil diperbarui', [
                'user' => [
                    'user_id' => $user->user_id,
                    'nama'    => $user->nama,
                    'email'   => $user->email,
                    'avatar'  => $avatarUrl,
                ],
                'profile' => [
                    'mahasiswa_id' => $mahasiswa->mahasiswa_id,
                    'nim'          => $mahasiswa->nim,
                    'prodi'        => $mahasiswa->prodi,
                    'angkatan'     => $mahasiswa->angkatan,
                    'topik_ta'     => $mahasiswa->topik_ta,
                    'judul_ta'     => $mahasiswa->judul_ta,
                ],
            ]);

        } catch (\Throwable $e) {
            report($e);
            return $this->errorResponse(
                'Gagal memperbarui profil. Silakan coba lagi.',
                null,
                500
            );
        }
    }

    // Lihat daftar semua dosen beserta profil, keahlian, kuota
    public function daftarDosen(Request $request): JsonResponse
    {
        $query = Dosen::with('user')
            ->whereHas('user', fn($q) => $q->where('status_akun', 'aktif'));

        // Filter by bidang keahlian jika ada
        if ($request->filled('bidang_keahlian')) {
            $query->where('bidang_keahlian', 'like', '%' . $request->bidang_keahlian . '%');
        }

        // Filter hanya yang masih ada kuota
        if ($request->boolean('ada_kuota')) {
            $query->whereRaw('kuota_bimbingan > (
                SELECT COUNT(*) FROM bimbingan
                WHERE bimbingan.dosen_id = dosen.dosen_id
                AND bimbingan.status_bimbingan = "aktif"
            )');
        }

        $dosen = $query->paginate($request->get('per_page', 10));

        $data = $dosen->through(function ($d) {
            $bimbinganAktif = $d->bimbinganAktif()->count();
            $rawAvatar = $d->user->avatar;
            $avatarUrl = $rawAvatar
                ? (preg_match('/^https?:\/\//i', $rawAvatar) ? $rawAvatar : Storage::url($rawAvatar))
                : null;
            return [
                'dosen_id'        => $d->dosen_id,
                'nama'            => $d->user->nama,
                'email'           => $d->user->email,
                'avatar'          => $avatarUrl,
                'nid'             => $d->nid,
                'bidang_keahlian' => $d->bidang_keahlian,
                'kuota_bimbingan' => $d->kuota_bimbingan,
                'sisa_kuota'      => max(0, $d->kuota_bimbingan - $bimbinganAktif),
                'profil_singkat'  => $d->profil_singkat,
            ];
        });

        return $this->successResponse('Daftar dosen berhasil diambil', $data);
    }

    /**
     * Topic-based supervisor recommendation (Wave 6: T-48, T-49, T-50, F-SUP-06).
     * GET /api/v1/mahasiswa/dosen/rekomendasi?topik={text}
     */
    public function rekomendasiDosen(Request $request, SupervisorRecommendationService $recommendationService): JsonResponse
    {
        $validated = $request->validate([
            'topik' => ['required', 'string', 'min:1', 'max:500'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $result = $recommendationService->recommend(
            topic: $validated['topik'],
            logLowScore: true,
            limit: isset($validated['limit']) ? (int) $validated['limit'] : null,
        );

        return $this->successResponse('Rekomendasi dosen pembimbing berhasil dihitung', $result);
    }
}