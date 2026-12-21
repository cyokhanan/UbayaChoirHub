<?php

namespace App\Http\Controllers;

use App\Models\HasilWmaRekomendasi;
use App\Models\JadwalLatihan;
use App\Models\JenisSuara;
use App\Models\KriteriaPenilaian;
use App\Models\PeriodeEvaluasi;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user()->load('anggota.jenisSuara');

        $periodeAktif = PeriodeEvaluasi::where('status_periode', 'berjalan')
            ->latest('id')
            ->first();

        $target = $request->query('target', 'tim');
        if (!in_array($target, ['tim', 'sectional'], true)) {
            $target = 'tim';
        }

        $jenisSuaraId = $target === 'sectional'
            ? ($request->filled('jenis_suara_id') ? (int) $request->query('jenis_suara_id') : null)
            : null;

        $jenisSuaraList = JenisSuara::orderBy('id')->get();

        if ($target === 'sectional' && $jenisSuaraId === null && $jenisSuaraList->isNotEmpty()) {
            $jenisSuaraId = $jenisSuaraList->first()->id;
        }

        $totalSesi = 0;
        $totalPeringatan = 0;
        $rataWma = 0;
        $peringatanTerbaru = [];
        $labels = [];
        $datasets = [];
        $daftarPertemuan = [];
        $dari = null;
        $sampai = null;

        if ($periodeAktif) {
            $semuaJadwal = JadwalLatihan::where('periode_evaluasi_id', $periodeAktif->id)
                ->orderBy('pertemuan_ke')
                ->get();

            $daftarPertemuan = $semuaJadwal->pluck('pertemuan_ke')->values();
            $minP = $daftarPertemuan->first() ?? 1;
            $maxP = $daftarPertemuan->last() ?? 1;

            $dari = $request->filled('dari') ? (int) $request->query('dari') : $minP;
            $sampai = $request->filled('sampai') ? (int) $request->query('sampai') : $maxP;

            // Clamp ke batas valid & tukar jika dari > sampai
            $dari = max($minP, min($maxP, $dari));
            $sampai = max($minP, min($maxP, $sampai));
            if ($dari > $sampai) {
                [$dari, $sampai] = [$sampai, $dari];
            }

            // Filter jadwal berdasarkan rentang pertemuan
            $jadwalList = $semuaJadwal
                ->whereBetween('pertemuan_ke', [$dari, $sampai])
                ->values();

            $totalSesi = $jadwalList->count();
            $labels = $jadwalList->map(fn ($j) => "P{$j->pertemuan_ke}")->values();

            $hasilWma = HasilWmaRekomendasi::with([
                'kriteriaPenilaian',
                'jadwalLatihan',
                'detailRekomendasi.aturanForwardChaining',
            ])
                ->whereIn('jadwal_latihan_id', $jadwalList->pluck('id'))
                ->where('tipe_target', $target)
                ->when(
                    $target === 'sectional' && $jenisSuaraId !== null,
                    fn ($q) => $q->where('jenis_suara_id', $jenisSuaraId),
                    fn ($q) => $q->whereNull('jenis_suara_id')
                )
                ->get();

            if ($hasilWma->isNotEmpty()) {
                $rataWma = round($hasilWma->avg('nilai_wma'), 2);
                $totalPeringatan = $hasilWma->where('peringatan_dini', true)->count();

                $peringatanTerbaru = $hasilWma
                    ->where('peringatan_dini', true)
                    ->sortByDesc('id')
                    ->take(5)
                    ->values()
                    ->map(fn ($item) => [
                        'id' => $item->id,
                        'pertemuan' => "Pertemuan {$item->jadwalLatihan->pertemuan_ke}",
                        'kriteria' => $item->kriteriaPenilaian->nama_kriteria,
                        'nilai_wma' => (float) $item->nilai_wma,
                        'status_tren' => $item->status_tren,
                        'rekomendasi' => $item->detailRekomendasi
                            ->map(fn ($dr) => $dr->aturanForwardChaining->judul_rekomendasi)
                            ->values(),
                    ]);
            }

            $kriteriaList = KriteriaPenilaian::orderBy('kode_kriteria')->get();
            $colors = ['#a78bfa', '#86efac', '#93c5fd', '#fcd34d', '#fca5a5'];

            foreach ($kriteriaList as $idx => $kriteria) {
                $data = $jadwalList->map(function ($jadwal) use ($hasilWma, $kriteria) {
                    $row = $hasilWma
                        ->where('jadwal_latihan_id', $jadwal->id)
                        ->firstWhere('kriteria_penilaian_id', $kriteria->id);

                    return $row ? (float) $row->nilai_wma : null;
                })->values();

                $datasets[] = [
                    'label' => $kriteria->kode_kriteria,
                    'nama' => $kriteria->nama_kriteria,
                    'standar' => (float) $kriteria->standar_minimum,
                    'data' => $data,
                    'borderColor' => $colors[$idx % count($colors)],
                    'backgroundColor' => $colors[$idx % count($colors)],
                    'tension' => 0.35,
                    'spanGaps' => true,
                ];
            }
        }

        return Inertia::render('Dashboard', [
            'userRole' => $user->role,
            'periodeAktif' => $periodeAktif,
            'jenisSuaraList' => $jenisSuaraList,
            'daftarPertemuan' => $daftarPertemuan,
            'filters' => [
                'target' => $target,
                'jenis_suara_id' => $jenisSuaraId,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
            'stats' => [
                'totalSesi' => $totalSesi,
                'rataWmaTim' => $rataWma,
                'totalPeringatan' => $totalPeringatan,
            ],
            'peringatanTerbaru' => $peringatanTerbaru,
            'chartData' => [
                'labels' => $labels,
                'datasets' => $datasets,
            ],
        ]);
    }
}