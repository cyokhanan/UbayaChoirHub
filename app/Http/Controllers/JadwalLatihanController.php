<?php

namespace App\Http\Controllers;

use App\Models\JadwalLatihan;
use App\Models\PeriodeEvaluasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JadwalLatihanController extends Controller
{
    public function index(): Response
    {
        $jadwal = JadwalLatihan::with('periodeEvaluasi')
            ->orderByDesc('tanggal')
            ->orderByDesc('pertemuan_ke')
            ->get();

        $periodeList = PeriodeEvaluasi::orderByDesc('id')->get();

        return Inertia::render('Jadwal/Index', [
            'jadwalList' => $jadwal,
            'periodeList' => $periodeList,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'periode_evaluasi_id' => ['required', 'exists:periode_evaluasi,id'],
            'nama_event' => ['required', 'string', 'max:150'],
            'pertemuan_ke' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required'],
            'jam_selesai' => ['required', 'after:jam_mulai'],
            'lokasi' => ['required', 'string', 'max:150'],
            'materi_lagu' => ['required', 'string', 'max:255'],
            'jenis_latihan' => ['required', 'in:rutin,sectional,intensif'],
        ]);

        // Cek duplikasi pertemuan_ke dalam periode yang sama
        $exists = JadwalLatihan::where('periode_evaluasi_id', $validated['periode_evaluasi_id'])
            ->where('pertemuan_ke', $validated['pertemuan_ke'])
            ->exists();

        if ($exists) {
            return redirect()->back()->withErrors([
                'pertemuan_ke' => 'Pertemuan ke-' . $validated['pertemuan_ke'] . ' sudah ada di periode ini.',
            ]);
        }

        JadwalLatihan::create($validated);

        return redirect()->back()->with('success', 'Jadwal latihan berhasil ditambahkan.');
    }

    public function destroy(JadwalLatihan $jadwalLatihan): RedirectResponse
    {
        $jadwalLatihan->delete();

        return redirect()->back()->with('success', 'Jadwal latihan berhasil dihapus.');
    }
}