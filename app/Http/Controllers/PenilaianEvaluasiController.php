<?php

namespace App\Http\Controllers;

use App\Models\DetailNilaiKriteria;
use App\Models\JadwalLatihan;
use App\Models\JenisSuara;
use App\Models\KriteriaPenilaian;
use App\Models\PenilaianEvaluasi;
use App\Services\EvaluasiWmaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PenilaianEvaluasiController extends Controller
{
    public function __construct(private EvaluasiWmaService $wmaService)
    {
    }

    public function index(): Response
    {
        $jadwal = JadwalLatihan::with('periodeEvaluasi')
            ->orderByDesc('tanggal')
            ->get();

        $evaluasi = PenilaianEvaluasi::with(['jadwalLatihan', 'jenisSuara', 'pelatih'])
            ->latest('id')
            ->get();

        return Inertia::render('Evaluasi/Index', [
            'jadwalList' => $jadwal,
            'evaluasiList' => $evaluasi,
            'jenisSuaraList' => JenisSuara::all(),
            'kriteriaList' => KriteriaPenilaian::orderBy('kode_kriteria')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jadwal_latihan_id' => ['required', 'exists:jadwal_latihan,id'],
            'tipe_evaluasi' => ['required', 'in:tim,sectional'],
            'jenis_suara_id' => ['nullable', 'required_if:tipe_evaluasi,sectional', 'exists:jenis_suara,id'],
            'catatan_pelatih' => ['nullable', 'string'],
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*' => ['required', 'numeric', 'between:0,100'],
        ]);

        $jenisSuaraId = $validated['tipe_evaluasi'] === 'sectional'
            ? (int) $validated['jenis_suara_id']
            : null;

        $jadwal = JadwalLatihan::with('periodeEvaluasi')->findOrFail($validated['jadwal_latihan_id']);
        $kriteriaMap = KriteriaPenilaian::all()->keyBy('id');

        DB::transaction(function () use ($validated, $request, $jenisSuaraId, $kriteriaMap) {
            $rataRata = round(collect($validated['nilai'])->avg(), 2);

            $evaluasi = PenilaianEvaluasi::updateOrCreate(
                [
                    'jadwal_latihan_id' => $validated['jadwal_latihan_id'],
                    'tipe_evaluasi' => $validated['tipe_evaluasi'],
                    'jenis_suara_id' => $jenisSuaraId,
                ],
                [
                    'pelatih_id' => $request->user()->id,
                    'rata_rata_sesi' => $rataRata,
                    'catatan_pelatih' => $validated['catatan_pelatih'] ?? null,
                ]
            );

            foreach ($validated['nilai'] as $kriteriaId => $skor) {
                $kriteria = $kriteriaMap->get($kriteriaId);
                if (! $kriteria) {
                    continue;
                }

                $statusAmbang = ((float) $skor < (float) $kriteria->standar_minimum)
                    ? 'di_bawah_standar'
                    : 'memenuhi';

                DetailNilaiKriteria::updateOrCreate(
                    [
                        'penilaian_evaluasi_id' => $evaluasi->id,
                        'kriteria_penilaian_id' => $kriteriaId,
                    ],
                    [
                        'nilai' => $skor,
                        'status_ambang' => $statusAmbang,
                    ]
                );
            }
        });

        // Otomatis hitung WMA & jalankan Forward Chaining
        $this->wmaService->hitungUntukSesi($jadwal, $validated['tipe_evaluasi'], $jenisSuaraId);

        return redirect()->back()->with('success', 'Evaluasi tersimpan. WMA dan rekomendasi telah diperbarui.');
    }
}