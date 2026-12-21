<?php

namespace App\Http\Controllers;

use App\Models\KriteriaPenilaian;
use App\Services\EvaluasiWmaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KriteriaPenilaianController extends Controller
{
    public function __construct(private EvaluasiWmaService $wmaService)
    {
    }

    public function index(): Response
    {
        return Inertia::render('Kriteria/Index', [
            'kriteriaList' => KriteriaPenilaian::withCount(['aturanForwardChaining', 'detailNilaiKriteria'])
                ->orderBy('kode_kriteria')
                ->get(),
        ]);
    }

    public function update(Request $request, KriteriaPenilaian $kriteria): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kriteria' => ['required', 'string', 'max:100'],
            'standar_minimum' => ['required', 'numeric', 'between:0,100'],
            'deskripsi_rubrik' => ['nullable', 'string', 'max:2000'],
        ]);

        $standarLama = (float) $kriteria->standar_minimum;
        $kriteria->update($validated);

        $pesan = "Kriteria {$kriteria->kode_kriteria} berhasil diperbarui.";
        if ($standarLama !== (float) $kriteria->standar_minimum) {
            $this->wmaService->perbaruiAmbangKriteria($kriteria);
            $pesan .= ' Status ambang nilai dan peringatan dini telah disesuaikan dengan standar baru.';
        }

        return redirect()->back()->with('success', $pesan);
    }
}
