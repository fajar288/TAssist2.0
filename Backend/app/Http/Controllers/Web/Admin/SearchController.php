<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\InformasiTA;
use App\Models\Mahasiswa;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $mahasiswaResults = collect();
        $dosenResults = collect();
        $informasiResults = collect();

        if ($q !== '') {
            $like = '%' . $q . '%';

            $mahasiswaResults = Mahasiswa::with('user')
                ->where(function ($query) use ($like) {
                    $query->where('nim', 'like', $like)
                        ->orWhere('prodi', 'like', $like)
                        ->orWhere('topik_ta', 'like', $like)
                        ->orWhere('judul_ta', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', $like)->orWhere('email', 'like', $like));
                })
                ->limit(10)
                ->get();

            $dosenResults = Dosen::with('user')
                ->where(function ($query) use ($like) {
                    $query->where('nid', 'like', $like)
                        ->orWhere('bidang_keahlian', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', $like)->orWhere('email', 'like', $like));
                })
                ->limit(10)
                ->get();

            $informasiResults = InformasiTA::where(function ($query) use ($like) {
                    $query->where('judul', 'like', $like)
                        ->orWhere('kategori', 'like', $like)
                        ->orWhere('konten_or_file', 'like', $like);
                })
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();
        }

        return view('admin.search.index', compact(
            'q',
            'mahasiswaResults',
            'dosenResults',
            'informasiResults'
        ));
    }
}
