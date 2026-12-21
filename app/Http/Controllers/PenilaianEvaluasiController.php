<?php

namespace App\Http\Controllers;

use App\Models\DetailNilaiKriteria;
use App\Models\HasilWmaRekomendasi;
use App\Models\JadwalLatihan;
use App\Models\JenisSuara;
use App\Models\KriteriaPenilaian;
use App\Models\PenilaianEvaluasi;
use App\Models\PeriodeEvaluasi;
use App\Services\EvaluasiWmaService;
use Illuminate\Http\JsonResponse;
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

    public function index(Request $request): Response
    {
        $periodeList = PeriodeEvaluasi::orderByDesc('tanggal_mulai')->get(['id', 'nama_periode', 'status_periode', 'jumlah_sesi_wma']);
        $periode = $this->pilihPeriode($request, $periodeList);

        $jadwalList = $periode
            ? JadwalLatihan::where('periode_evaluasi_id', $periode->id)
                ->orderBy('pertemuan_ke')
                ->get(['id', 'periode_evaluasi_id', 'pertemuan_ke', 'tanggal', 'materi_lagu', 'jenis_latihan'])
            : collect();
        $daftarPertemuan = $jadwalList->pluck('pertemuan_ke')->values();

        // Filter target: semua | tim | singkatan jenis suara (S/A/T/B)
        $jenisSuaraList = JenisSuara::orderBy('id')->get();
        $target = $request->query('target', 'semua');
        $suaraTarget = $jenisSuaraList->firstWhere('singkatan', $target);

        $dari = $request->filled('dari') ? (int) $request->query('dari') : null;
        $sampai = $request->filled('sampai') ? (int) $request->query('sampai') : null;
        if ($dari && $sampai && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $evaluasi = PenilaianEvaluasi::query()
            ->select('penilaian_evaluasi.*')
            ->join('jadwal_latihan', 'jadwal_latihan.id', '=', 'penilaian_evaluasi.jadwal_latihan_id')
            ->where('jadwal_latihan.periode_evaluasi_id', $periode?->id ?? 0)
            ->when($target === 'tim', fn ($q) => $q->where('penilaian_evaluasi.tipe_evaluasi', 'tim'))
            ->when($suaraTarget, fn ($q) => $q->where('penilaian_evaluasi.tipe_evaluasi', 'sectional')
                ->where('penilaian_evaluasi.jenis_suara_id', $suaraTarget->id))
            ->when($dari, fn ($q) => $q->where('jadwal_latihan.pertemuan_ke', '>=', $dari))
            ->when($sampai, fn ($q) => $q->where('jadwal_latihan.pertemuan_ke', '<=', $sampai))
            ->with([
                'jadwalLatihan:id,pertemuan_ke,tanggal,materi_lagu',
                'jenisSuara:id,nama_suara,singkatan',
                'pelatih:id,name',
                'detailNilaiKriteria:id,penilaian_evaluasi_id,kriteria_penilaian_id,nilai,status_ambang',
            ])
            ->orderByDesc('jadwal_latihan.pertemuan_ke')
            ->orderBy('penilaian_evaluasi.tipe_evaluasi')
            ->orderBy('penilaian_evaluasi.jenis_suara_id')
            ->paginate(20)
            ->withQueryString();

        // Tandai evaluasi yang memiliki peringatan dini pada hasil WMA-nya
        $peringatan = HasilWmaRekomendasi::query()
            ->whereIn('jadwal_latihan_id', $evaluasi->getCollection()->pluck('jadwal_latihan_id'))
            ->where('peringatan_dini', true)
            ->get(['jadwal_latihan_id', 'tipe_target', 'jenis_suara_id']);
        $evaluasi->getCollection()->transform(function ($e) use ($peringatan) {
            $e->jumlah_peringatan = $peringatan
                ->where('jadwal_latihan_id', $e->jadwal_latihan_id)
                ->where('tipe_target', $e->tipe_evaluasi)
                ->where('jenis_suara_id', $e->jenis_suara_id)
                ->count();

            return $e;
        });

        return Inertia::render('Evaluasi/Index', [
            'periodeList' => $periodeList,
            'periodeId' => $periode?->id,
            'jadwalList' => $jadwalList,
            'daftarPertemuan' => $daftarPertemuan,
            'evaluasiList' => $evaluasi,
            'jenisSuaraList' => $jenisSuaraList,
            'kriteriaList' => KriteriaPenilaian::orderBy('kode_kriteria')->get(),
            'filters' => [
                'target' => $target,
                'dari' => $dari,
                'sampai' => $sampai,
                'jadwal' => $request->filled('jadwal') ? (int) $request->query('jadwal') : null,
            ],
        ]);
    }

    /** Detail satu evaluasi beserta hasil WMA dan jejak inferensi Forward Chaining (JSON untuk modal). */
    public function show(PenilaianEvaluasi $penilaian): JsonResponse
    {
        $penilaian->load([
            'jadwalLatihan.periodeEvaluasi:id,nama_periode,jumlah_sesi_wma',
            'jenisSuara:id,nama_suara,singkatan',
            'pelatih:id,name',
            'detailNilaiKriteria.kriteriaPenilaian',
        ]);

        $hasil = HasilWmaRekomendasi::query()
            ->where('jadwal_latihan_id', $penilaian->jadwal_latihan_id)
            ->where('tipe_target', $penilaian->tipe_evaluasi)
            ->when(
                $penilaian->jenis_suara_id,
                fn ($q) => $q->where('jenis_suara_id', $penilaian->jenis_suara_id),
                fn ($q) => $q->whereNull('jenis_suara_id')
            )
            ->with(['kriteriaPenilaian', 'detailRekomendasi.aturanForwardChaining'])
            ->get()
            ->sortBy(fn ($h) => $h->kriteriaPenilaian->kode_kriteria)
            ->values();

        $kriteria = $penilaian->detailNilaiKriteria
            ->sortBy(fn ($d) => $d->kriteriaPenilaian->kode_kriteria)
            ->map(function ($d) use ($hasil) {
                $h = $hasil->firstWhere('kriteria_penilaian_id', $d->kriteria_penilaian_id);

                return [
                    'kode' => $d->kriteriaPenilaian->kode_kriteria,
                    'nama' => $d->kriteriaPenilaian->nama_kriteria,
                    'standar' => (float) $d->kriteriaPenilaian->standar_minimum,
                    'nilai' => (float) $d->nilai,
                    'status_ambang' => $d->status_ambang,
                    'wma' => $h ? (float) $h->nilai_wma : null,
                    'wma_sebelumnya' => $h && $h->nilai_wma_sebelumnya !== null ? (float) $h->nilai_wma_sebelumnya : null,
                    'status_tren' => $h?->status_tren,
                    'peringatan_dini' => (bool) $h?->peringatan_dini,
                ];
            })->values();

        $jejak = $hasil->flatMap(fn ($h) => $h->detailRekomendasi->map(fn ($dr) => [
            'kriteria' => $h->kriteriaPenilaian->kode_kriteria,
            'kode_rule' => $dr->kode_rule ?? $dr->aturanForwardChaining?->kode_rule,
            'kondisi_if' => $dr->kondisi_if ?? sprintf(
                'IF WMA %s (%s) %s %s AND tren %s',
                $h->kriteriaPenilaian->kode_kriteria,
                $h->nilai_wma,
                $dr->aturanForwardChaining?->operator,
                $dr->aturanForwardChaining?->batas_skor,
                $h->status_tren
            ),
            'nilai_wma' => (float) $h->nilai_wma,
            'status_tren' => $h->status_tren,
            'judul' => $dr->aturanForwardChaining?->judul_rekomendasi,
            'kesimpulan_then' => $dr->kesimpulan_then
                ?? ('THEN ' . $dr->aturanForwardChaining?->judul_rekomendasi . ': ' . $dr->aturanForwardChaining?->detail_latihan),
            'waktu' => optional($dr->created_at)->toDateTimeString(),
        ]))->values();

        return response()->json([
            'id' => $penilaian->id,
            'pertemuan_ke' => $penilaian->jadwalLatihan->pertemuan_ke,
            'tanggal' => $penilaian->jadwalLatihan->tanggal?->toDateString(),
            'materi_lagu' => $penilaian->jadwalLatihan->materi_lagu,
            'periode' => $penilaian->jadwalLatihan->periodeEvaluasi?->nama_periode,
            'jumlah_sesi_wma' => $penilaian->jadwalLatihan->periodeEvaluasi?->jumlah_sesi_wma,
            'target' => $penilaian->tipe_evaluasi === 'tim' ? 'Tim' : ($penilaian->jenisSuara?->nama_suara ?? 'Sectional'),
            'pelatih' => $penilaian->pelatih?->name,
            'rata_rata_sesi' => (float) $penilaian->rata_rata_sesi,
            'catatan_pelatih' => $penilaian->catatan_pelatih,
            'kriteria' => $kriteria,
            'jejak_inferensi' => $jejak,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi(true));

        $jenisSuaraId = $validated['tipe_evaluasi'] === 'sectional' ? (int) $validated['jenis_suara_id'] : null;
        $jadwal = JadwalLatihan::with('periodeEvaluasi')->findOrFail($validated['jadwal_latihan_id']);

        DB::transaction(function () use ($validated, $request, $jenisSuaraId) {
            $evaluasi = PenilaianEvaluasi::updateOrCreate(
                [
                    'jadwal_latihan_id' => $validated['jadwal_latihan_id'],
                    'tipe_evaluasi' => $validated['tipe_evaluasi'],
                    'jenis_suara_id' => $jenisSuaraId,
                ],
                [
                    'pelatih_id' => $request->user()->id,
                    'rata_rata_sesi' => round(collect($validated['nilai'])->avg(), 2),
                    'catatan_pelatih' => $validated['catatan_pelatih'] ?? null,
                ]
            );
            $this->simpanNilai($evaluasi, $validated['nilai']);
        });

        $this->wmaService->hitungUlangMulai($jadwal, $validated['tipe_evaluasi'], $jenisSuaraId);

        return redirect()->back()->with('success', "Evaluasi P{$jadwal->pertemuan_ke} tersimpan. WMA dan rekomendasi P{$jadwal->pertemuan_ke} dan sesi sesudahnya telah dihitung ulang.");
    }

    public function update(Request $request, PenilaianEvaluasi $penilaian): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi(false));

        DB::transaction(function () use ($validated, $request, $penilaian) {
            $penilaian->update([
                'pelatih_id' => $request->user()->id,
                'rata_rata_sesi' => round(collect($validated['nilai'])->avg(), 2),
                'catatan_pelatih' => $validated['catatan_pelatih'] ?? null,
            ]);
            $this->simpanNilai($penilaian, $validated['nilai']);
        });

        $jadwal = $penilaian->jadwalLatihan()->with('periodeEvaluasi')->first();
        $this->wmaService->hitungUlangMulai($jadwal, $penilaian->tipe_evaluasi, $penilaian->jenis_suara_id);

        return redirect()->back()->with('success', "Evaluasi P{$jadwal->pertemuan_ke} diperbarui. Riwayat WMA telah disinkronkan.");
    }

    public function destroy(PenilaianEvaluasi $penilaian): RedirectResponse
    {
        $jadwal = $penilaian->jadwalLatihan()->with('periodeEvaluasi')->first();
        $tipe = $penilaian->tipe_evaluasi;
        $jenisSuaraId = $penilaian->jenis_suara_id;

        DB::transaction(function () use ($penilaian) {
            // Hapus eksplisit agar tetap bersih walau FK database tidak ber-cascade
            DetailNilaiKriteria::where('penilaian_evaluasi_id', $penilaian->id)->delete();
            $penilaian->delete();
        });

        // Hasil WMA & detail_rekomendasi sesi ini ikut terhapus, sesi sesudahnya dihitung ulang
        $this->wmaService->hitungUlangMulai($jadwal, $tipe, $jenisSuaraId);

        return redirect()->back()->with('success', "Evaluasi P{$jadwal->pertemuan_ke} dihapus. WMA sesi sesudahnya telah dihitung ulang.");
    }

    private function aturanValidasi(bool $baru): array
    {
        $aturan = [
            'catatan_pelatih' => ['nullable', 'string', 'max:2000'],
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*' => ['required', 'numeric', 'between:0,100'],
        ];
        if ($baru) {
            $aturan += [
                'jadwal_latihan_id' => ['required', 'exists:jadwal_latihan,id'],
                'tipe_evaluasi' => ['required', 'in:tim,sectional'],
                'jenis_suara_id' => ['nullable', 'required_if:tipe_evaluasi,sectional', 'exists:jenis_suara,id'],
            ];
        }

        return $aturan;
    }

    private function simpanNilai(PenilaianEvaluasi $evaluasi, array $nilai): void
    {
        $kriteriaMap = KriteriaPenilaian::all()->keyBy('id');
        foreach ($nilai as $kriteriaId => $skor) {
            $kriteria = $kriteriaMap->get($kriteriaId);
            if (! $kriteria) {
                continue;
            }
            DetailNilaiKriteria::updateOrCreate(
                ['penilaian_evaluasi_id' => $evaluasi->id, 'kriteria_penilaian_id' => $kriteria->id],
                [
                    'nilai' => $skor,
                    'status_ambang' => (float) $skor < (float) $kriteria->standar_minimum ? 'di_bawah_standar' : 'memenuhi',
                ]
            );
        }
    }

    private function pilihPeriode(Request $request, $periodeList): ?PeriodeEvaluasi
    {
        if ($request->filled('periode')) {
            return PeriodeEvaluasi::find((int) $request->query('periode'));
        }
        if ($request->filled('jadwal')) {
            $jadwal = JadwalLatihan::find((int) $request->query('jadwal'));
            if ($jadwal) {
                return PeriodeEvaluasi::find($jadwal->periode_evaluasi_id);
            }
        }

        return PeriodeEvaluasi::where('status_periode', 'berjalan')->latest('id')->first()
            ?? PeriodeEvaluasi::orderByDesc('tanggal_mulai')->first();
    }
}
