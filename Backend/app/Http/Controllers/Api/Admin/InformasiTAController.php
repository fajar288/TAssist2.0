<?php
// app/Http/Controllers/Api/Admin/InformasiTAController.php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InformasiTARequest;
use App\Models\InformasiTA;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\NotifikasiService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InformasiTAController extends Controller
{
    use ApiResponse;

    // GET /api/admin/informasi-ta
    public function index(Request $request): JsonResponse
    {
        $informasi = InformasiTA::with('admin.user')
            ->when(
                $request->filled('kategori'),
                fn ($q) => $q->where('kategori', $request->kategori)
            )
            ->when(
                $request->filled('search'),
                function ($q) use ($request) {
                    $search = '%' . $request->search . '%';
                    $q->where(function ($sub) use ($search) {
                        $sub->where('judul', 'like', $search)
                            ->orWhere('konten_or_file', 'like', $search);
                    });
                }
            )
            ->orderByDesc('published_at')
            ->paginate($request->get('per_page', 10));

        $data = $informasi->through(fn ($i) => [
            'info_id'        => $i->info_id,
            'kategori'       => $i->kategori,
            'judul'          => $i->judul,
            'konten_or_file' => $i->konten_or_file,
            'published_at'   => $i->published_at?->format('Y-m-d H:i:s'),
            'created_at'     => $i->created_at->format('Y-m-d H:i:s'),
            'admin'          => [
                'admin_id' => $i->admin?->admin_id,
                'nama'     => $i->admin?->user?->nama ?? 'Admin',
            ],
        ]);

        return $this->successResponse('Daftar informasi TA berhasil diambil', $data);
    }

    // POST /api/admin/informasi-ta
    public function store(InformasiTARequest $request): JsonResponse
    {
        $admin = $request->user()->admin;

        if (! $admin) {
            return $this->errorResponse('Data admin tidak ditemukan.', null, 404);
        }

        $publishedAt = $request->filled('published_at')
            ? $request->input('published_at')
            : null;

        $informasi = InformasiTA::create([
            'admin_id'       => $admin->admin_id,
            'kategori'       => $request->kategori,
            'judul'          => $request->judul,
            'konten_or_file' => $request->konten_or_file,
            'published_at'   => $publishedAt,
        ]);

        $informasi->refresh();

        if ($this->isPublishedNow($informasi)) {
            $this->kirimNotifikasiInformasiTA($informasi);
        }

        return $this->successResponse('Informasi TA berhasil ditambahkan', [
            'info_id'        => $informasi->info_id,
            'kategori'       => $informasi->kategori,
            'judul'          => $informasi->judul,
            'konten_or_file' => $informasi->konten_or_file,
            'published_at'   => $informasi->published_at?->format('Y-m-d H:i:s'),
        ], 201);
    }

    // PUT /api/admin/informasi-ta/{id}
    public function update(InformasiTARequest $request, int $id): JsonResponse
    {
        $admin = $request->user()->admin;

        if (! $admin) {
            return $this->errorResponse('Data admin tidak ditemukan.', null, 404);
        }

        $informasi = InformasiTA::findOrFail($id);
        $wasPublished = $this->isPublishedNow($informasi);

        $publishedAt = $request->exists('published_at')
            ? ($request->filled('published_at') ? $request->input('published_at') : null)
            : $informasi->published_at;

        DB::transaction(function () use ($informasi, $request, $publishedAt, $wasPublished) {
            $informasi->update([
                'kategori'       => $request->kategori,
                'judul'          => $request->judul,
                'konten_or_file' => $request->konten_or_file,
                'published_at'   => $publishedAt,
            ]);

            $informasi->refresh();
            $nowPublished = $this->isPublishedNow($informasi);

            if ($wasPublished && ! $nowPublished) {
                $this->hapusNotifikasiInformasiTA($informasi);
            } elseif ($wasPublished && $nowPublished) {
                $this->updateNotifikasiInformasiTA($informasi);
            }
        });

        $informasi->refresh();
        $nowPublished = $this->isPublishedNow($informasi);

        if (! $wasPublished && $nowPublished) {
            $this->kirimNotifikasiInformasiTA($informasi);
        }

        return $this->successResponse('Informasi TA berhasil diperbarui', [
            'info_id'        => $informasi->info_id,
            'kategori'       => $informasi->kategori,
            'judul'          => $informasi->judul,
            'konten_or_file' => $informasi->konten_or_file,
            'published_at'   => $informasi->published_at?->format('Y-m-d H:i:s'),
        ]);
    }

    // DELETE /api/admin/informasi-ta/{id}
    public function destroy(int $id): JsonResponse
    {
        $informasi = InformasiTA::findOrFail($id);
        $judul = $informasi->judul;

        DB::transaction(function () use ($informasi) {
            $this->hapusNotifikasiInformasiTA($informasi);
            $informasi->delete();
        });

        return $this->successResponse("Informasi TA \"{$judul}\" berhasil dihapus.");
    }

    private function isPublishedNow(InformasiTA $informasi): bool
    {
        return $informasi->published_at !== null && $informasi->published_at->lte(now());
    }

    private function hapusNotifikasiInformasiTA(InformasiTA $informasi): void
    {
        Notifikasi::where('ref_tabel', 'informasi_ta')
            ->where('ref_id', $informasi->info_id)
            ->delete();
    }

    private function buildPesanInformasiTA(InformasiTA $informasi): string
    {
        $konten = trim((string) $informasi->konten_or_file);

        return $konten !== ''
            ? $konten
            : "Informasi TA kategori {$informasi->kategori} telah dipublikasikan.";
    }

    private function kirimNotifikasiInformasiTA(InformasiTA $informasi): void
    {
        $this->hapusNotifikasiInformasiTA($informasi);

        $userIds = User::whereIn('role', ['mahasiswa', 'dosen'])
            ->where('status_akun', 'aktif')
            ->pluck('user_id')
            ->toArray();

        if (empty($userIds)) {
            return;
        }

        NotifikasiService::kirimKeBanyak(
            userIds: $userIds,
            tipe: 'informasi_ta',
            judul: 'Informasi TA: ' . $informasi->judul,
            pesan: $this->buildPesanInformasiTA($informasi),
            refTabel: 'informasi_ta',
            refId: $informasi->info_id
        );
    }

    private function updateNotifikasiInformasiTA(InformasiTA $informasi): void
    {
        Notifikasi::where('ref_tabel', 'informasi_ta')
            ->where('ref_id', $informasi->info_id)
            ->update([
                'tipe_notifikasi' => 'informasi_ta',
                'judul'           => 'Informasi TA: ' . $informasi->judul,
                'pesan'           => $this->buildPesanInformasiTA($informasi),
            ]);
    }
}
