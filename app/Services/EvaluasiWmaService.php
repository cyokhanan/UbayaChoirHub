<?php

namespace App\Services;

use App\Models\AturanForwardChaining;
use App\Models\DetailNilaiKriteria;
use App\Models\DetailRekomendasi;
use App\Models\HasilWmaRekomendasi;
use App\Models\JadwalLatihan;
use App\Models\JenisSuara;
use App\Models\KriteriaPenilaian;
use App\Models\PenilaianEvaluasi;
use App\Models\PeriodeEvaluasi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Perhitungan Weighted Moving Average (WMA), status tren, peringatan dini,
 * dan inferensi Forward Chaining.
 *
 * Prinsip utama: setiap perubahan data pada sesi P_n (tambah, ubah, hapus)
 * menghitung ulang hasil P_n dan seluruh sesi sesudahnya (P_n+1 dst.) untuk
 * target yang sama, karena nilai WMA dan status tren sesi berikutnya
 * bergantung pada sesi-sesi sebelumnya.
 */
class EvaluasiWmaService
{
    /** Selisih WMA minimal agar dianggap naik/menurun (bukan fluktuasi kecil). */
    public const TOLERANSI_TREN = 0.5;

    /**
     * Dipertahankan untuk kompatibilitas: hitung sesi $jadwal beserta seluruh
     * sesi sesudahnya untuk target yang sama.
     */
    public function hitungUntukSesi(JadwalLatihan $jadwal, string $tipeTarget, ?int $jenisSuaraId = null): void
    {
        $this->hitungUlangMulai($jadwal, $tipeTarget, $jenisSuaraId);
    }

    /** Hitung ulang target mulai dari sesi $jadwal (P_n) sampai sesi terakhir periode. */
    public function hitungUlangMulai(JadwalLatihan $jadwal, string $tipeTarget, ?int $jenisSuaraId = null): void
    {
        $periode = $jadwal->periodeEvaluasi ?? PeriodeEvaluasi::find($jadwal->periode_evaluasi_id);
        if (! $periode) {
            return;
        }

        $this->hitungUlangTarget($periode, $tipeTarget, $jenisSuaraId, (int) $jadwal->pertemuan_ke);
    }

    /**
     * Hitung ulang seluruh target (tim + semua sectional) dalam satu periode,
     * opsional hanya mulai pertemuan tertentu (misalnya setelah jadwal diubah).
     */
    public function hitungUlangPeriode(PeriodeEvaluasi $periode, ?int $mulaiPertemuan = null): void
    {
        $this->hitungUlangTarget($periode, 'tim', null, $mulaiPertemuan);
        foreach (JenisSuara::pluck('id') as $id) {
            $this->hitungUlangTarget($periode, 'sectional', (int) $id, $mulaiPertemuan);
        }
    }

    /**
     * Inti perhitungan. Deret dihitung di memori dari awal periode agar nilai
     * WMA sebelumnya selalu konsisten, tetapi hanya sesi dengan
     * pertemuan_ke >= $mulaiPertemuan yang ditulis ulang ke database.
     */
    public function hitungUlangTarget(
        PeriodeEvaluasi $periode,
        string $tipeTarget,
        ?int $jenisSuaraId,
        ?int $mulaiPertemuan = null
    ): void {
        $jenisSuaraId = $tipeTarget === 'sectional' ? $jenisSuaraId : null;
        $n = max(2, (int) $periode->jumlah_sesi_wma);

        $jadwalList = JadwalLatihan::where('periode_evaluasi_id', $periode->id)
            ->orderBy('pertemuan_ke')
            ->get();

        $penilaianPerJadwal = PenilaianEvaluasi::query()
            ->whereIn('jadwal_latihan_id', $jadwalList->pluck('id'))
            ->where('tipe_evaluasi', $tipeTarget)
            ->when(
                $jenisSuaraId !== null,
                fn ($q) => $q->where('jenis_suara_id', $jenisSuaraId),
                fn ($q) => $q->whereNull('jenis_suara_id')
            )
            ->with('detailNilaiKriteria')
            ->get()
            ->keyBy('jadwal_latihan_id');

        $daftarKriteria = KriteriaPenilaian::orderBy('kode_kriteria')->get();
        $aturanAktif = AturanForwardChaining::where('status_aktif', true)->orderBy('kode_rule')->get();

        DB::transaction(function () use (
            $jadwalList, $penilaianPerJadwal, $daftarKriteria, $aturanAktif,
            $tipeTarget, $jenisSuaraId, $mulaiPertemuan, $n
        ) {
            $jendela = [];        // n penilaian terakhir yang sudah dilalui
            $wmaSebelumnya = [];  // kriteria_id => nilai WMA sesi evaluasi sebelumnya

            foreach ($jadwalList as $jadwal) {
                $tulis = $mulaiPertemuan === null || $jadwal->pertemuan_ke >= $mulaiPertemuan;
                $penilaian = $penilaianPerJadwal->get($jadwal->id);

                if (! $penilaian) {
                    if ($tulis) {
                        $this->hapusHasil($jadwal->id, $tipeTarget, $jenisSuaraId);
                    }
                    continue;
                }

                $jendela[] = $penilaian;
                if (count($jendela) > $n) {
                    array_shift($jendela);
                }

                foreach ($daftarKriteria as $kriteria) {
                    $deret = [];
                    foreach ($jendela as $item) {
                        $detail = $item->detailNilaiKriteria->firstWhere('kriteria_penilaian_id', $kriteria->id);
                        if ($detail !== null) {
                            $deret[] = (float) $detail->nilai;
                        }
                    }

                    if (empty($deret)) {
                        if ($tulis) {
                            $this->hapusHasil($jadwal->id, $tipeTarget, $jenisSuaraId, $kriteria->id);
                        }
                        continue;
                    }

                    $nilaiWma = $this->hitungWma($deret);
                    $sebelumnya = $wmaSebelumnya[$kriteria->id] ?? null;
                    $statusTren = $this->tentukanTren($nilaiWma, $sebelumnya);
                    $peringatan = $statusTren === 'menurun' || $nilaiWma < (float) $kriteria->standar_minimum;
                    $wmaSebelumnya[$kriteria->id] = $nilaiWma;

                    if (! $tulis) {
                        continue;
                    }

                    $hasil = HasilWmaRekomendasi::updateOrCreate(
                        [
                            'jadwal_latihan_id' => $jadwal->id,
                            'tipe_target' => $tipeTarget,
                            'jenis_suara_id' => $jenisSuaraId,
                            'kriteria_penilaian_id' => $kriteria->id,
                        ],
                        [
                            'nilai_terakhir' => end($deret),
                            'nilai_wma' => $nilaiWma,
                            'nilai_wma_sebelumnya' => $sebelumnya,
                            'status_tren' => $statusTren,
                            'peringatan_dini' => $peringatan,
                        ]
                    );

                    $this->jalankanInferensi($hasil, $kriteria, $aturanAktif);
                }
            }
        });
    }

    /** WMA dengan bobot 1..k, nilai terbaru (indeks terakhir) berbobot terbesar. */
    public function hitungWma(array $deret): float
    {
        $totalBobot = 0;
        $totalTerbobot = 0.0;
        foreach (array_values($deret) as $i => $nilai) {
            $bobot = $i + 1;
            $totalBobot += $bobot;
            $totalTerbobot += $nilai * $bobot;
        }

        return round($totalTerbobot / $totalBobot, 2);
    }

    public function tentukanTren(float $nilaiWma, ?float $wmaSebelumnya): string
    {
        if ($wmaSebelumnya === null) {
            return 'stabil';
        }
        $selisih = round($nilaiWma - $wmaSebelumnya, 2);
        if ($selisih > self::TOLERANSI_TREN) {
            return 'naik';
        }
        if ($selisih < -self::TOLERANSI_TREN) {
            return 'menurun';
        }

        return 'stabil';
    }

    /**
     * Forward Chaining: fakta (nilai WMA, status tren) dicocokkan dengan premis
     * IF setiap aturan aktif pada kriteria terkait. Aturan yang terpicu dicatat
     * beserta salinan kondisi IF dan kesimpulan THEN sebagai jejak audit.
     */
    public function jalankanInferensi(HasilWmaRekomendasi $hasil, KriteriaPenilaian $kriteria, Collection $aturanAktif): void
    {
        DetailRekomendasi::where('hasil_wma_rekomendasi_id', $hasil->id)->delete();

        $wma = (float) $hasil->nilai_wma;
        foreach ($aturanAktif->where('kriteria_penilaian_id', $kriteria->id) as $aturan) {
            $batas = (float) $aturan->batas_skor;
            $skorCocok = match ($aturan->operator) {
                '<' => $wma < $batas,
                '<=' => $wma <= $batas,
                default => false,
            };
            $trenCocok = $aturan->kondisi_tren_wma === 'semua' || $aturan->kondisi_tren_wma === $hasil->status_tren;

            if ($skorCocok && $trenCocok) {
                DetailRekomendasi::create([
                    'hasil_wma_rekomendasi_id' => $hasil->id,
                    'aturan_forward_chaining_id' => $aturan->id,
                    'kode_rule' => $aturan->kode_rule,
                    'kondisi_if' => sprintf(
                        'IF WMA %s (%s) %s %s AND tren %s %s',
                        $kriteria->kode_kriteria,
                        number_format($wma, 2, ',', '.'),
                        $aturan->operator,
                        number_format($batas, 2, ',', '.'),
                        $hasil->status_tren,
                        $aturan->kondisi_tren_wma === 'semua' ? '(syarat tren: semua)' : '= ' . $aturan->kondisi_tren_wma
                    ),
                    'kesimpulan_then' => 'THEN ' . $aturan->judul_rekomendasi . ': ' . $aturan->detail_latihan,
                ]);
            }
        }
    }

    /** Jalankan ulang inferensi pada seluruh hasil WMA (misalnya setelah basis aturan diubah). */
    public function terapkanUlangAturan(?PeriodeEvaluasi $periode = null): int
    {
        $aturanAktif = AturanForwardChaining::where('status_aktif', true)->orderBy('kode_rule')->get();
        $kriteria = KriteriaPenilaian::all()->keyBy('id');
        $jumlah = 0;

        HasilWmaRekomendasi::query()
            ->when($periode, fn ($q) => $q->whereHas(
                'jadwalLatihan',
                fn ($j) => $j->where('periode_evaluasi_id', $periode->id)
            ))
            ->chunkById(500, function ($chunk) use ($aturanAktif, $kriteria, &$jumlah) {
                DB::transaction(function () use ($chunk, $aturanAktif, $kriteria, &$jumlah) {
                    foreach ($chunk as $hasil) {
                        $k = $kriteria->get($hasil->kriteria_penilaian_id);
                        if ($k) {
                            $this->jalankanInferensi($hasil, $k, $aturanAktif);
                            $jumlah++;
                        }
                    }
                });
            });

        return $jumlah;
    }

    /**
     * Setelah standar minimum kriteria diubah: perbarui status ambang nilai
     * mentah dan peringatan dini hasil WMA tanpa harus menghitung ulang WMA.
     */
    public function perbaruiAmbangKriteria(KriteriaPenilaian $kriteria): void
    {
        $standar = (float) $kriteria->standar_minimum;

        DB::transaction(function () use ($kriteria, $standar) {
            DetailNilaiKriteria::where('kriteria_penilaian_id', $kriteria->id)
                ->update(['status_ambang' => DB::raw(
                    "CASE WHEN nilai < {$standar} THEN 'di_bawah_standar' ELSE 'memenuhi' END"
                )]);

            HasilWmaRekomendasi::where('kriteria_penilaian_id', $kriteria->id)
                ->update(['peringatan_dini' => DB::raw(
                    "CASE WHEN status_tren = 'menurun' OR nilai_wma < {$standar} THEN 1 ELSE 0 END"
                )]);
        });
    }

    private function hapusHasil(int $jadwalId, string $tipeTarget, ?int $jenisSuaraId, ?int $kriteriaId = null): void
    {
        HasilWmaRekomendasi::where('jadwal_latihan_id', $jadwalId)
            ->where('tipe_target', $tipeTarget)
            ->when(
                $jenisSuaraId !== null,
                fn ($q) => $q->where('jenis_suara_id', $jenisSuaraId),
                fn ($q) => $q->whereNull('jenis_suara_id')
            )
            ->when($kriteriaId, fn ($q) => $q->where('kriteria_penilaian_id', $kriteriaId))
            ->get()
            ->each(function (HasilWmaRekomendasi $h) {
                DetailRekomendasi::where('hasil_wma_rekomendasi_id', $h->id)->delete();
                $h->delete();
            });
    }
}
