<?php

namespace App\Http\Controllers;

use App\Models\HasilWmaRekomendasi;
use App\Models\JadwalLatihan;
use App\Models\JenisSuara;
use App\Models\KriteriaPenilaian;
use App\Models\PenilaianEvaluasi;
use App\Models\PeriodeEvaluasi;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Laporan evaluasi satu periode, siap dicetak ke PDF atau diunduh sebagai Excel. */
class LaporanController extends Controller
{
    public function index(Request $request): Response
    {
        $periodeList = PeriodeEvaluasi::orderByDesc('tanggal_mulai')->get(['id', 'nama_periode', 'status_periode']);
        $periode = $request->filled('periode')
            ? PeriodeEvaluasi::find((int) $request->query('periode'))
            : (PeriodeEvaluasi::where('status_periode', 'berjalan')->latest('id')->first() ?? PeriodeEvaluasi::orderByDesc('tanggal_mulai')->first());

        $jenisSuaraList = JenisSuara::orderBy('id')->get();
        $target = $request->query('target', 'tim');                 // tim | S | A | T | B
        $suara = $jenisSuaraList->firstWhere('singkatan', $target);
        if (! $suara) {
            $target = 'tim';
        }
        $tipe = $suara ? 'sectional' : 'tim';
        $jenisSuaraId = $suara?->id;
        $labelTarget = $suara ? $suara->nama_suara : 'Tim';

        $kriteriaList = KriteriaPenilaian::orderBy('kode_kriteria')->get(['id', 'kode_kriteria', 'nama_kriteria', 'standar_minimum']);

        if (! $periode) {
            return Inertia::render('Laporan/Index', [
                'periodeList' => $periodeList, 'periode' => null, 'jenisSuaraList' => $jenisSuaraList,
                'kriteriaList' => $kriteriaList, 'target' => $target, 'labelTarget' => $labelTarget,
            ]);
        }

        $jadwalList = JadwalLatihan::where('periode_evaluasi_id', $periode->id)->orderBy('pertemuan_ke')->get();
        $jadwalIds = $jadwalList->pluck('id');

        $semuaHasil = HasilWmaRekomendasi::whereIn('jadwal_latihan_id', $jadwalIds)
            ->with(['detailRekomendasi.aturanForwardChaining'])
            ->get();

        $hasilTarget = $semuaHasil->where('tipe_target', $tipe)
            ->filter(fn ($h) => $jenisSuaraId ? (int) $h->jenis_suara_id === $jenisSuaraId : $h->jenis_suara_id === null);

        // Tabel WMA per pertemuan untuk target terpilih
        $tabel = $jadwalList->map(function ($j) use ($hasilTarget, $kriteriaList) {
            $baris = $hasilTarget->where('jadwal_latihan_id', $j->id);
            if ($baris->isEmpty()) {
                return null;
            }

            return [
                'pertemuan_ke' => $j->pertemuan_ke,
                'tanggal' => $j->tanggal?->toDateString(),
                'materi_lagu' => $j->materi_lagu,
                'nilai' => $kriteriaList->mapWithKeys(function ($k) use ($baris) {
                    $h = $baris->firstWhere('kriteria_penilaian_id', $k->id);

                    return [$k->kode_kriteria => $h ? [
                        'wma' => (float) $h->nilai_wma,
                        'terakhir' => (float) $h->nilai_terakhir,
                        'tren' => $h->status_tren,
                        'peringatan' => (bool) $h->peringatan_dini,
                    ] : null];
                }),
            ];
        })->filter()->values();

        // Ringkasan seluruh target: WMA terakhir per kriteria
        $ringkasanTarget = collect([['tim', null, 'Tim']])
            ->merge($jenisSuaraList->map(fn ($s) => ['sectional', $s->id, $s->nama_suara]))
            ->map(function ($t) use ($semuaHasil, $jadwalList, $kriteriaList) {
                [$tp, $js, $label] = $t;
                $h = $semuaHasil->where('tipe_target', $tp)
                    ->filter(fn ($x) => $js ? (int) $x->jenis_suara_id === $js : $x->jenis_suara_id === null);
                $urutan = $jadwalList->pluck('pertemuan_ke', 'id');

                return [
                    'label' => $label,
                    'rata_wma' => $h->isNotEmpty() ? round($h->avg('nilai_wma'), 2) : null,
                    'peringatan' => $h->where('peringatan_dini', true)->count(),
                    'wma_akhir' => $kriteriaList->mapWithKeys(function ($k) use ($h, $urutan) {
                        $akhir = $h->where('kriteria_penilaian_id', $k->id)->sortByDesc(fn ($x) => $urutan[$x->jadwal_latihan_id] ?? 0)->first();

                        return [$k->kode_kriteria => $akhir ? ['wma' => (float) $akhir->nilai_wma, 'tren' => $akhir->status_tren] : null];
                    }),
                ];
            })->values();

        $kodeKriteria = $kriteriaList->pluck('kode_kriteria', 'id');
        $pertemuanJadwal = $jadwalList->keyBy('id');

        $peringatan = $hasilTarget->where('peringatan_dini', true)
            ->sortBy(fn ($h) => ($pertemuanJadwal[$h->jadwal_latihan_id]->pertemuan_ke ?? 0) * 100 + $h->kriteria_penilaian_id)
            ->map(fn ($h) => [
                'pertemuan_ke' => $pertemuanJadwal[$h->jadwal_latihan_id]->pertemuan_ke ?? null,
                'tanggal' => $pertemuanJadwal[$h->jadwal_latihan_id]->tanggal?->toDateString(),
                'kriteria' => $kodeKriteria[$h->kriteria_penilaian_id] ?? '-',
                'wma' => (float) $h->nilai_wma,
                'tren' => $h->status_tren,
                'rekomendasi' => $h->detailRekomendasi->map(fn ($d) => $d->kode_rule ?? $d->aturanForwardChaining?->kode_rule)->filter()->values(),
            ])->values();

        $rekomendasi = $hasilTarget->flatMap(fn ($h) => $h->detailRekomendasi)
            ->groupBy(fn ($d) => $d->kode_rule ?? $d->aturanForwardChaining?->kode_rule)
            ->map(fn ($grup, $kode) => [
                'kode' => $kode,
                'judul' => $grup->first()->aturanForwardChaining?->judul_rekomendasi,
                'detail' => $grup->first()->aturanForwardChaining?->detail_latihan,
                'jumlah' => $grup->count(),
            ])->sortByDesc('jumlah')->values();

        return Inertia::render('Laporan/Index', [
            'periodeList' => $periodeList,
            'periode' => [
                'id' => $periode->id,
                'nama_periode' => $periode->nama_periode,
                'tanggal_mulai' => $periode->tanggal_mulai?->toDateString(),
                'tanggal_selesai' => $periode->tanggal_selesai?->toDateString(),
                'jumlah_sesi_wma' => $periode->jumlah_sesi_wma,
                'status_periode' => $periode->status_periode,
            ],
            'jenisSuaraList' => $jenisSuaraList,
            'kriteriaList' => $kriteriaList,
            'target' => $target,
            'labelTarget' => $labelTarget,
            'statistik' => [
                'jadwal' => $jadwalList->count(),
                'sesi_dievaluasi' => $tabel->count(),
                'jumlah_evaluasi' => PenilaianEvaluasi::whereIn('jadwal_latihan_id', $jadwalIds)->count(),
                'peringatan_target' => $peringatan->count(),
                'rekomendasi_target' => $rekomendasi->sum('jumlah'),
                'rata_wma_target' => $hasilTarget->isNotEmpty() ? round($hasilTarget->avg('nilai_wma'), 2) : null,
            ],
            'tabel' => $tabel,
            'ringkasanTarget' => $ringkasanTarget,
            'peringatan' => $peringatan,
            'rekomendasi' => $rekomendasi,
            'dicetakOleh' => $request->user()->name,
            'dicetakPada' => now()->translatedFormat('d F Y H:i'),
        ]);
    }
}
