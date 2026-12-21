<?php

namespace App\Services;

use App\Models\AturanForwardChaining;
use App\Models\DetailRekomendasi;
use App\Models\HasilWmaRekomendasi;
use App\Models\JadwalLatihan;
use App\Models\KriteriaPenilaian;
use App\Models\PenilaianEvaluasi;
use Illuminate\Support\Facades\DB;

class EvaluasiWmaService
{
    public function hitungUntukSesi(
        JadwalLatihan $jadwal,
        string $tipeTarget,
        ?int $jenisSuaraId = null
    ): void {
        $periode = $jadwal->periodeEvaluasi;
        $jumlahSesiWma = max(2, (int) $periode->jumlah_sesi_wma);

        // Ambil maksimal n sesi terakhir (termasuk sesi acuan) dalam periode yang sama
        $riwayatEvaluasi = PenilaianEvaluasi::query()
            ->join('jadwal_latihan', 'jadwal_latihan.id', '=', 'penilaian_evaluasi.jadwal_latihan_id')
            ->where('jadwal_latihan.periode_evaluasi_id', $periode->id)
            ->where('jadwal_latihan.pertemuan_ke', '<=', $jadwal->pertemuan_ke)
            ->where('penilaian_evaluasi.tipe_evaluasi', $tipeTarget)
            ->when(
                $tipeTarget === 'sectional',
                fn ($q) => $q->where('penilaian_evaluasi.jenis_suara_id', $jenisSuaraId),
                fn ($q) => $q->whereNull('penilaian_evaluasi.jenis_suara_id')
            )
            ->orderByDesc('jadwal_latihan.pertemuan_ke')
            ->limit($jumlahSesiWma)
            ->select('penilaian_evaluasi.*', 'jadwal_latihan.pertemuan_ke')
            ->with('detailNilaiKriteria')
            ->get()
            ->sortBy('pertemuan_ke')
            ->values();

        if ($riwayatEvaluasi->isEmpty()) {
            return;
        }

        $daftarKriteria = KriteriaPenilaian::all();
        $aturanAktif = AturanForwardChaining::where('status_aktif', true)->get();

        DB::transaction(function () use (
            $jadwal,
            $tipeTarget,
            $jenisSuaraId,
            $riwayatEvaluasi,
            $daftarKriteria,
            $aturanAktif
        ) {
            foreach ($daftarKriteria as $kriteria) {
                $deretNilai = [];
                foreach ($riwayatEvaluasi as $eval) {
                    $detail = $eval->detailNilaiKriteria
                        ->firstWhere('kriteria_penilaian_id', $kriteria->id);

                    if ($detail !== null) {
                        $deretNilai[] = (float) $detail->nilai;
                    }
                }

                if (empty($deretNilai)) {
                    continue;
                }

                // Hitung WMA: bobot 1..k (nilai terbaru mendapat bobot terbesar)
                $totalBobot = 0;
                $totalTerbobot = 0.0;
                foreach ($deretNilai as $idx => $nilai) {
                    $bobot = $idx + 1;
                    $totalBobot += $bobot;
                    $totalTerbobot += $nilai * $bobot;
                }

                $nilaiTerakhir = end($deretNilai);
                $nilaiWma = round($totalTerbobot / $totalBobot, 2);

                // Ambil WMA sebelumnya (pada pertemuan sebelumnya di periode yang sama)
                $wmaSebelumnya = HasilWmaRekomendasi::query()
                    ->join('jadwal_latihan', 'jadwal_latihan.id', '=', 'hasil_wma_rekomendasi.jadwal_latihan_id')
                    ->where('jadwal_latihan.periode_evaluasi_id', $jadwal->periode_evaluasi_id)
                    ->where('jadwal_latihan.pertemuan_ke', '<', $jadwal->pertemuan_ke)
                    ->where('hasil_wma_rekomendasi.tipe_target', $tipeTarget)
                    ->when(
                        $tipeTarget === 'sectional',
                        fn ($q) => $q->where('hasil_wma_rekomendasi.jenis_suara_id', $jenisSuaraId),
                        fn ($q) => $q->whereNull('hasil_wma_rekomendasi.jenis_suara_id')
                    )
                    ->where('hasil_wma_rekomendasi.kriteria_penilaian_id', $kriteria->id)
                    ->orderByDesc('jadwal_latihan.pertemuan_ke')
                    ->value('hasil_wma_rekomendasi.nilai_wma');

                $statusTren = 'stabil';
                if ($wmaSebelumnya !== null) {
                    $selisih = $nilaiWma - (float) $wmaSebelumnya;
                    if ($selisih > 0.5) {
                        $statusTren = 'naik';
                    } elseif ($selisih < -0.5) {
                        $statusTren = 'menurun';
                    }
                }

                $peringatanDini = ($statusTren === 'menurun' || $nilaiWma < (float) $kriteria->standar_minimum);

                $hasil = HasilWmaRekomendasi::updateOrCreate(
                    [
                        'jadwal_latihan_id' => $jadwal->id,
                        'tipe_target' => $tipeTarget,
                        'jenis_suara_id' => $jenisSuaraId,
                        'kriteria_penilaian_id' => $kriteria->id,
                    ],
                    [
                        'nilai_terakhir' => $nilaiTerakhir,
                        'nilai_wma' => $nilaiWma,
                        'nilai_wma_sebelumnya' => $wmaSebelumnya,
                        'status_tren' => $statusTren,
                        'peringatan_dini' => $peringatanDini,
                    ]
                );

                // Reset jejak inferensi lama untuk baris ini lalu evaluasi ulang rule
                DetailRekomendasi::where('hasil_wma_rekomendasi_id', $hasil->id)->delete();

                $kandidatAturan = $aturanAktif->where('kriteria_penilaian_id', $kriteria->id);
                foreach ($kandidatAturan as $aturan) {
                    $skorCocok = match ($aturan->operator) {
                        '<' => $nilaiWma < (float) $aturan->batas_skor,
                        '<=' => $nilaiWma <= (float) $aturan->batas_skor,
                        default => false,
                    };

                    $trenCocok = $aturan->kondisi_tren_wma === 'semua'
                        || $aturan->kondisi_tren_wma === $statusTren;

                    if ($skorCocok && $trenCocok) {
                        DetailRekomendasi::create([
                            'hasil_wma_rekomendasi_id' => $hasil->id,
                            'aturan_forward_chaining_id' => $aturan->id,
                        ]);
                    }
                }
            }
        });
    }
}