<?php

namespace App\Http\Controllers;

use App\Models\AturanForwardChaining;
use App\Models\KriteriaPenilaian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AturanForwardChainingController extends Controller
{
    public function index(): Response
    {
        $aturanList = AturanForwardChaining::with('kriteriaPenilaian')
            ->orderBy('kode_rule')
            ->get();

        $kriteriaList = KriteriaPenilaian::orderBy('kode_kriteria')->get();

        return Inertia::render('Aturan/Index', [
            'aturanList' => $aturanList,
            'kriteriaList' => $kriteriaList,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_rule' => ['required', 'string', 'max:15', 'unique:aturan_forward_chaining,kode_rule'],
            'kriteria_penilaian_id' => ['required', 'exists:kriteria_penilaian,id'],
            'operator' => ['required', 'in:<,<='],
            'batas_skor' => ['required', 'numeric', 'between:0,100'],
            'kondisi_tren_wma' => ['required', 'in:naik,stabil,menurun,semua'],
            'judul_rekomendasi' => ['required', 'string', 'max:150'],
            'detail_latihan' => ['required', 'string'],
        ]);

        $validated['status_aktif'] = true;

        AturanForwardChaining::create($validated);

        return redirect()->back()->with('success', 'Aturan forward chaining berhasil ditambahkan.');
    }

    public function update(Request $request, AturanForwardChaining $aturan): RedirectResponse
    {
        $validated = $request->validate([
            'operator' => ['required', 'in:<,<='],
            'batas_skor' => ['required', 'numeric', 'between:0,100'],
            'kondisi_tren_wma' => ['required', 'in:naik,stabil,menurun,semua'],
            'judul_rekomendasi' => ['required', 'string', 'max:150'],
            'detail_latihan' => ['required', 'string'],
            'status_aktif' => ['required', 'boolean'],
        ]);

        $aturan->update($validated);

        return redirect()->back()->with('success', 'Aturan ' . $aturan->kode_rule . ' berhasil diperbarui.');
    }

    public function destroy(AturanForwardChaining $aturan): RedirectResponse
    {
        $aturan->delete();

        return redirect()->back()->with('success', 'Aturan berhasil dihapus.');
    }
}