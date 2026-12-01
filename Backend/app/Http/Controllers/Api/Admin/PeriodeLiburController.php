<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeLibur;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PeriodeLiburController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $items = PeriodeLibur::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where('keterangan', 'like', '%' . $request->search . '%');
            })
            ->orderByDesc('mulai')
            ->paginate($request->get('per_page', 15));

        $data = $items->through(fn (PeriodeLibur $item) => [
            'periode_libur_id' => $item->periode_libur_id,
            'mulai'            => $item->mulai?->format('Y-m-d'),
            'selesai'          => $item->selesai?->format('Y-m-d'),
            'keterangan'       => $item->keterangan,
            'is_berlangsung'   => $item->isBerlangsung(),
        ]);

        return $this->successResponse('Daftar periode libur berhasil diambil', $data);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mulai'      => ['required', 'date'],
            'selesai'    => ['required', 'date', 'after_or_equal:mulai'],
            'keterangan' => ['required', 'string', 'max:255'],
        ]);

        $item = PeriodeLibur::create($validated);

        return $this->successResponse('Periode libur berhasil ditambahkan', [
            'periode_libur_id' => $item->periode_libur_id,
            'mulai'            => $item->mulai?->format('Y-m-d'),
            'selesai'          => $item->selesai?->format('Y-m-d'),
            'keterangan'       => $item->keterangan,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = PeriodeLibur::findOrFail($id);

        $validated = $request->validate([
            'mulai'      => ['sometimes', 'required', 'date'],
            'selesai'    => ['sometimes', 'required', 'date', 'after_or_equal:mulai'],
            'keterangan' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $mulai = $validated['mulai'] ?? $item->mulai?->format('Y-m-d');
        $selesai = $validated['selesai'] ?? $item->selesai?->format('Y-m-d');

        if ($mulai && $selesai && $selesai < $mulai) {
            return $this->errorResponse('Validasi gagal', [
                'selesai' => ['Tanggal selesai harus sama dengan atau setelah tanggal mulai.'],
            ], 422);
        }

        $item->update($validated);
        $item->refresh();

        return $this->successResponse('Periode libur berhasil diperbarui', [
            'periode_libur_id' => $item->periode_libur_id,
            'mulai'            => $item->mulai?->format('Y-m-d'),
            'selesai'          => $item->selesai?->format('Y-m-d'),
            'keterangan'       => $item->keterangan,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $item = PeriodeLibur::findOrFail($id);
        $item->delete();

        return $this->successResponse('Periode libur berhasil dihapus');
    }
}
