<?php
// app/Http/Controllers/Api/Mahasiswa/PermohonanBimbinganController.php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\PermohonanBimbinganRequest;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PermohonanBimbingan;
use App\Services\NotifikasiService;
use App\Services\SignedUrlService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PermohonanBimbinganController extends Controller
{
    use ApiResponse;

    public function __construct(private SignedUrlService $signedUrls)
    {
    }

    // POST /api/mahasiswa/permohonan
    public function ajukan(PermohonanBimbinganRequest $request): JsonResponse
    {
        $user      = $request->user();
        $mahasiswa = $user->mahasiswa;

        if (!$mahasiswa) {
            return $this->errorResponse('Data mahasiswa tidak ditemukan.', null, 404);
        }

        $fileProposalPath = null;
        try {
            $result = DB::transaction(function () use ($request, $user, $mahasiswa, &$fileProposalPath) {
                $lockedDosen = Dosen::with('user')
                    ->where('dosen_id', $request->dosen_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedMahasiswa = Mahasiswa::where('mahasiswa_id', $mahasiswa->mahasiswa_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Cek apakah mahasiswa sudah punya bimbingan aktif
                if ($lockedMahasiswa->bimbinganAktif()->exists()) {
                    return [
                        'error' => 'Anda sudah memiliki bimbingan aktif. Tidak dapat mengajukan permohonan baru.',
                    ];
                }

                // Cek apakah mahasiswa sudah punya permohonan menunggu
                if ($lockedMahasiswa->permohonanAktif()->lockForUpdate()->exists()) {
                    return [
                        'error' => 'Anda masih memiliki permohonan yang sedang menunggu. Tunggu hingga diproses.',
                    ];
                }

                if (!$lockedDosen->masihAdaKuota()) {
                    return [
                        'error' => 'Kuota bimbingan dosen ini sudah penuh. Pilih dosen lain.',
                    ];
                }

                if ($request->hasFile('file_proposal')) {
                    $file = $request->file('file_proposal');
                    $safeName = time() . '_' . $user->user_id . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
                    $fileProposalPath = $file->storeAs(
                        'proposals/' . $lockedMahasiswa->mahasiswa_id,
                        $safeName,
                        'dokumen'
                    );
                }

                $permohonan = PermohonanBimbingan::create([
                    'mahasiswa_id'     => $lockedMahasiswa->mahasiswa_id,
                    'dosen_id'         => $lockedDosen->dosen_id,
                    'topik_ta'         => $request->topik_ta,
                    'file_proposal'    => $fileProposalPath,
                    'tanggal_pengajuan'=> now()->toDateString(),
                    'status'           => 'menunggu',
                ]);

                return [
                    'permohonan' => $permohonan,
                    'dosen'      => $lockedDosen,
                ];
            });

            if (isset($result['error'])) {
                return $this->errorResponse($result['error'], null, 422);
            }

            $permohonan = $result['permohonan'];
            $dosen      = $result['dosen'];

            // Kirim notifikasi ke dosen
            NotifikasiService::kirim(
                userId   : $dosen->user_id,
                tipe     : 'permohonan_bimbingan',
                judul    : 'Permohonan Bimbingan Baru',
                pesan    : "Mahasiswa {$user->nama} mengajukan permohonan bimbingan dengan topik: {$request->topik_ta}",
                refTabel : 'permohonan_bimbingan',
                refId    : $permohonan->permohonan_id
            );

            return $this->successResponse('Permohonan bimbingan berhasil diajukan', [
                'permohonan_id'     => $permohonan->permohonan_id,
                'dosen'             => [
                    'dosen_id' => $dosen->dosen_id,
                    'nama'     => $dosen->user->nama,
                ],
                'topik_ta'          => $permohonan->topik_ta,
                'file_proposal'     => $permohonan->file_proposal ? basename($permohonan->file_proposal) : null,
                'proposal_url'      => $permohonan->file_proposal
                    ? $this->signedUrls->proposalFileUrl($permohonan->permohonan_id)
                    : null,
                'tanggal_pengajuan' => $permohonan->tanggal_pengajuan->format('Y-m-d'),
                'status'            => $permohonan->status,
            ], 201);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if ($fileProposalPath) {
                Storage::disk('dokumen')->delete($fileProposalPath);
            }
            report($e);
            return $this->errorResponse('Gagal mengajukan permohonan. Silakan coba lagi.', null, 500);
        }
    }

    // GET /api/mahasiswa/permohonan
    public function daftarPermohonan(Request $request): JsonResponse
    {
        $mahasiswa = $request->user()->mahasiswa;

        if (!$mahasiswa) {
            return $this->errorResponse('Data mahasiswa tidak ditemukan.', null, 404);
        }

        $permohonan = PermohonanBimbingan::with(['dosen.user'])
            ->where('mahasiswa_id', $mahasiswa->mahasiswa_id)
            ->orderByDesc('tanggal_pengajuan')
            ->paginate($request->get('per_page', 10));

        $data = $permohonan->through(function ($p) {
            return [
                'permohonan_id'     => $p->permohonan_id,
                'dosen'             => [
                    'dosen_id'        => $p->dosen->dosen_id,
                    'nama'            => $p->dosen->user->nama,
                    'bidang_keahlian' => $p->dosen->bidang_keahlian,
                ],
                'topik_ta'          => $p->topik_ta,
                'file_proposal'     => $p->file_proposal ? basename($p->file_proposal) : null,
                'proposal_url'      => $p->file_proposal
                    ? $this->signedUrls->proposalFileUrl($p->permohonan_id)
                    : null,
                'tanggal_pengajuan' => $p->tanggal_pengajuan->format('Y-m-d'),
                'status'            => $p->status,
                'catatan_respons'   => $p->catatan_respons,
            ];
        });

        return $this->successResponse('Daftar permohonan berhasil diambil', $data);
    }
}