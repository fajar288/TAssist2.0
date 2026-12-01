<?php
// app/Http/Controllers/Web/Admin/SupervisorQuotaController.php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupervisorQuotaController extends Controller
{
    public function index(Request $request)
    {
        $query = Dosen::with('user')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%' . $request->search . '%';
                $q->where(function ($sub) use ($search) {
                    $sub->whereHas('user', fn ($u) =>
                        $u->where('nama', 'like', $search)
                    )->orWhere('bidang_keahlian', 'like', $search);
                });
            });

        // Hitung statistik global dari seluruh dosen (tidak terpengaruh filter pencarian)
        $semuaDosen = Dosen::withCount(['bimbingan as bimbingan_aktif_count' => function ($q) {
            $q->where('status_bimbingan', 'aktif');
        }])->get();

        $totalLecturers  = $semuaDosen->count();
        $totalSlots      = $semuaDosen->sum('kuota_bimbingan');
        $usedSlots       = $semuaDosen->sum('bimbingan_aktif_count');
        $availableSlots  = max(0, $totalSlots - $usedSlots);
        $usedPercent     = $totalSlots > 0 ? min(100, round(($usedSlots / $totalSlots) * 100)) : 0;

        // Paginate untuk tabel
        $dosen = $query->paginate(15)->withQueryString();

        return view('admin.supervisor-quota.index', compact(
            'dosen',
            'totalLecturers',
            'totalSlots',
            'usedSlots',
            'availableSlots',
            'usedPercent'
        ));
    }

    public function updateKuota(Request $request, int $id)
    {
        $request->validate([
            'kuota_bimbingan' => 'required|integer|min:0',
        ], [
            'kuota_bimbingan.required' => 'Kuota bimbingan wajib diisi.',
            'kuota_bimbingan.min'      => 'Kuota tidak boleh negatif.',
        ]);

        try {
            $result = Dosen::updateKuotaLocked($id, (int) $request->kuota_bimbingan);

            if ($result['status'] === 404) {
                abort(404);
            }

            if (isset($result['error'])) {
                return back()->with('error', $result['error']);
            }

            $dosen = $result['dosen'];
            $dosenNama = $dosen->user?->nama ?? 'Dosen';

            return back()->with('success',
                "Kuota bimbingan {$dosenNama} berhasil diperbarui menjadi {$dosen->kuota_bimbingan}."
            );
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Gagal memperbarui kuota bimbingan. Silakan coba lagi.');
        }
    }
}