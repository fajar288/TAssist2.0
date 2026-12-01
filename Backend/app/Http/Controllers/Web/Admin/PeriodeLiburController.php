<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeLibur;
use Illuminate\Http\Request;

class PeriodeLiburController extends Controller
{
    public function index(Request $request)
    {
        $periodeLibur = PeriodeLibur::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where('keterangan', 'like', '%' . $request->search . '%');
            })
            ->orderByDesc('mulai')
            ->paginate(15)
            ->withQueryString();

        return view('admin.periode-libur.index', compact('periodeLibur'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'mulai'      => ['required', 'date'],
            'selesai'    => ['required', 'date', 'after_or_equal:mulai'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'mulai.required'          => 'Tanggal mulai libur wajib diisi.',
            'selesai.required'        => 'Tanggal selesai libur wajib diisi.',
            'selesai.after_or_equal'  => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'keterangan.required'     => 'Keterangan periode libur wajib diisi.',
        ]);

        PeriodeLibur::create($validated);

        return redirect()->route('admin.periode-libur.index')
            ->with('success', 'Periode libur akademik berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $periode = PeriodeLibur::findOrFail($id);

        $validated = $request->validate([
            'mulai'      => ['required', 'date'],
            'selesai'    => ['required', 'date', 'after_or_equal:mulai'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'mulai.required'          => 'Tanggal mulai libur wajib diisi.',
            'selesai.required'        => 'Tanggal selesai libur wajib diisi.',
            'selesai.after_or_equal'  => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'keterangan.required'     => 'Keterangan periode libur wajib diisi.',
        ]);

        $periode->update($validated);

        return redirect()->route('admin.periode-libur.index')
            ->with('success', 'Periode libur akademik berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $periode = PeriodeLibur::findOrFail($id);
        $periode->delete();

        return redirect()->route('admin.periode-libur.index')
            ->with('success', 'Periode libur akademik berhasil dihapus.');
    }
}
