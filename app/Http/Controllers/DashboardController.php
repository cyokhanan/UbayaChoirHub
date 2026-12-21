<?php

namespace App\Http\Controllers;

use App\Models\HasilWmaRekomendasi;
use App\Models\JadwalLatihan;
use App\Models\JenisSuara;
use App\Models\KriteriaPenilaian;
use App\Models\PeriodeEvaluasi;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const WARNA = ['#a78bfa', '#86efac', '#93c5fd', '#fcd34d', '#fca5a5'];

    public function index(Request $request): Response
    {
        $user = $request->user()->load('anggota.jenisSuara');
        $isAnggota = $user->role === 'anggota';

        $periodeAktif = PeriodeEvaluasi::where('status_periode', 'berjalan')->latest('id')->first();
        $jenisSuaraList = JenisSuara::orderBy('id')->get();

        // Target grafik: anggota otomatis Tim + sectional suaranya sendiri (read-only),
        // pelatih memilih satu target lewat filter.
        $filterTarget = $request->query('target', 'tim');
        $filterTarget = in_array($filterTarget, ['tim', 'sectional'], true) ? $filterTarget : 'tim';
        $filterSuara = null;

        if ($isAnggota) {
            $targets = [['tim', null]];
            if ($user->anggota?->jenis_suara_id) {
                $targets[] = ['sectional', (int) $user->anggota->jenis_suara_id];
            }
        } else {
            if ($filterTarget === 'sectional') {
                $filterSuara = $request->filled('jenis_suara_id')
                    ? (int) $request->query('jenis_suara_id')
                    : $jenisSuaraList->first()?->id;
            }
            $targets = [[$filterTarget, $filterSuara]];
        }

        $panels = [];
        $daftarPertemuan = collect();
        $dari = $sampai = null;
        $jadwalMendatang = collect();

        if ($periodeAktif) {
            $semuaJadwal = JadwalLatihan::where('periode_evaluasi_id', $periodeAktif->id)->orderBy('pertemuan_ke')->get();
            $daftarPertemuan = $semuaJadwal->pluck('pertemuan_ke')->values();
            $minP = $daftarPertemuan->first() ?? 1;
            $maxP = $daftarPertemuan->last() ?? 1;

            $dari = max($minP, min($maxP, $request->filled('dari') ? (int) $request->query('dari') : $minP));
            $sampai = max($minP, min($maxP, $request->filled('sampai') ? (int) $request->query('sampai') : $maxP));
            if ($dari > $sampai) {
                [$dari, $sampai] = [$sampai, $dari];
            }

            $jadwalList = $semuaJadwal->whereBetween('pertemuan_ke', [$dari, $sampai])->values();
            $kriteriaList = KriteriaPenilaian::orderBy('kode_kriteria')->get();

            foreach ($targets as [$tipe, $jenisSuaraId]) {
                $panels[] = $this->bangunPanel($jadwalList, $kriteriaList, $jenisSuaraList, $tipe, $jenisSuaraId);
            }

            $jadwalMendatang = $semuaJadwal
                ->filter(fn ($j) => $j->tanggal && $j->tanggal->gte(today()))
                ->take(5)
                ->map(fn ($j) => [
                    'id' => $j->id,
                    'pertemuan_ke' => $j->pertemuan_ke,
                    'tanggal' => $j->tanggal->toDateString(),
                    'jam' => substr((string) $j->jam_mulai, 0, 5) . '–' . substr((string) $j->jam_selesai, 0, 5),
                    'lokasi' => $j->lokasi,
                    'materi_lagu' => $j->materi_lagu,
                    'jenis_latihan' => $j->jenis_latihan,
                ])->values();
        }

        return Inertia::render('Dashboard', [
            'userRole' => $user->role,
            'anggotaInfo' => $isAnggota ? [
                'nama' => $user->name,
                'nrp' => $user->anggota?->nrp,
                'suara' => $user->anggota?->jenisSuara?->nama_suara,
                'singkatan' => $user->anggota?->jenisSuara?->singkatan,
                'status_aktif' => $user->anggota?->status_aktif,
            ] : null,
            'periodeAktif' => $periodeAktif,
            'jenisSuaraList' => $jenisSuaraList,
            'daftarPertemuan' => $daftarPertemuan,
            'filters' => [
                'target' => $filterTarget,
                'jenis_suara_id' => $filterSuara,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
            'panels' => $panels,
            'jadwalMendatang' => $jadwalMendatang,
        ]);
    }

    private function bangunPanel(
        Collection $jadwalList,
        Collection $kriteriaList,
        Collection $jenisSuaraList,
        string $tipe,
        ?int $jenisSuaraId
    ): array {
        $label = $tipe === 'tim' ? 'Tim' : ($jenisSuaraList->firstWhere('id', $jenisSuaraId)?->nama_suara ?? 'Sectional');

        $hasilWma = HasilWmaRekomendasi::with(['kriteriaPenilaian', 'jadwalLatihan', 'detailRekomendasi.aturanForwardChaining'])
            ->whereIn('jadwal_latihan_id', $jadwalList->pluck('id'))
            ->where('tipe_target', $tipe)
            ->when(
                $jenisSuaraId !== null,
                fn ($q) => $q->where('jenis_suara_id', $jenisSuaraId),
                fn ($q) => $q->whereNull('jenis_suara_id')
            )
            ->get();

        $peringatanTerbaru = $hasilWma->where('peringatan_dini', true)
            ->sortByDesc(fn ($h) => $h->jadwalLatihan->pertemuan_ke * 100 + $h->kriteria_penilaian_id)
            ->take(5)
            ->values()
            ->map(fn ($item) => [
                'id' => $item->id,
                'pertemuan' => "P{$item->jadwalLatihan->pertemuan_ke}",
                'tanggal' => $item->jadwalLatihan->tanggal?->toDateString(),
                'kode' => $item->kriteriaPenilaian->kode_kriteria,
                'kriteria' => $item->kriteriaPenilaian->nama_kriteria,
                'nilai_wma' => (float) $item->nilai_wma,
                'standar' => (float) $item->kriteriaPenilaian->standar_minimum,
                'status_tren' => $item->status_tren,
                'rekomendasi' => $item->detailRekomendasi->map(fn ($dr) => [
                    'kode' => $dr->kode_rule ?? $dr->aturanForwardChaining?->kode_rule,
                    'judul' => $dr->aturanForwardChaining?->judul_rekomendasi,
                    'detail' => $dr->aturanForwardChaining?->detail_latihan,
                ])->values(),
            ]);

        $datasets = [];
        foreach ($kriteriaList as $idx => $kriteria) {
            $datasets[] = [
                'label' => $kriteria->kode_kriteria,
                'nama' => $kriteria->nama_kriteria,
                'standar' => (float) $kriteria->standar_minimum,
                'data' => $jadwalList->map(function ($jadwal) use ($hasilWma, $kriteria) {
                    $row = $hasilWma->where('jadwal_latihan_id', $jadwal->id)->firstWhere('kriteria_penilaian_id', $kriteria->id);

                    return $row ? (float) $row->nilai_wma : null;
                })->values(),
                'borderColor' => self::WARNA[$idx % count(self::WARNA)],
                'backgroundColor' => self::WARNA[$idx % count(self::WARNA)],
                'tension' => 0.35,
                'spanGaps' => true,
            ];
        }

        return [
            'key' => $tipe . '-' . ($jenisSuaraId ?? 0),
            'label' => $label,
            'stats' => [
                'totalSesi' => $jadwalList->count(),
                'sesiDievaluasi' => $hasilWma->pluck('jadwal_latihan_id')->unique()->count(),
                'rataWma' => $hasilWma->isNotEmpty() ? round($hasilWma->avg('nilai_wma'), 2) : 0,
                'totalPeringatan' => $hasilWma->where('peringatan_dini', true)->count(),
            ],
            'peringatanTerbaru' => $peringatanTerbaru,
            'chartData' => [
                'labels' => $jadwalList->map(fn ($j) => "P{$j->pertemuan_ke}")->values(),
                'datasets' => $datasets,
            ],
        ];
    }
}
