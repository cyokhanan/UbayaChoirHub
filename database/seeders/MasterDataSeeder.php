<?php

namespace Database\Seeders;

use App\Models\AturanForwardChaining;
use App\Models\JenisSuara;
use App\Models\KriteriaPenilaian;
use Illuminate\Database\Seeder;

/**
 * Data master: jenis suara SATB, lima kriteria penilaian lomba, dan aturan
 * Forward Chaining bawaan (Tabel 2.2). Aman dijalankan berulang kali.
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $suara = [
            ['S', 'Sopran', 'Suara perempuan tinggi'],
            ['A', 'Alto', 'Suara perempuan rendah'],
            ['T', 'Tenor', 'Suara laki-laki tinggi'],
            ['B', 'Bass', 'Suara laki-laki rendah'],
        ];
        foreach ($suara as [$singkatan, $nama, $deskripsi]) {
            JenisSuara::firstOrCreate(['singkatan' => $singkatan], ['nama_suara' => $nama, 'deskripsi' => $deskripsi]);
        }

        $kriteria = [
            ['K01', 'Intonation & Chording', 'Ketepatan nada, kestabilan tonalitas, dan keselarasan akor antarbagian suara.'],
            ['K02', 'Tone Quality & Vocal Production', 'Warna suara, teknik produksi vokal yang sehat, resonansi, dan blending.'],
            ['K03', 'Interpretation & Expression', 'Penghayatan, dinamika, frasering, tempo, dan ekspresi musikal.'],
            ['K04', 'Programme Literature & Expression', 'Kesesuaian pembawaan dengan karakter repertoar, diksi, dan artikulasi.'],
            ['K05', 'Overall Musical Impression', 'Kesan musikal menyeluruh, kekompakan, keseimbangan, dan kesiapan penyajian.'],
        ];
        foreach ($kriteria as [$kode, $nama, $rubrik]) {
            KriteriaPenilaian::firstOrCreate(
                ['kode_kriteria' => $kode],
                ['nama_kriteria' => $nama, 'standar_minimum' => 75, 'deskripsi_rubrik' => $rubrik]
            );
        }

        $idKriteria = KriteriaPenilaian::pluck('id', 'kode_kriteria');
        $aturan = [
            ['R01', 'K01', 'Pitch Accuracy Exercise', 'Latihan interval dan tangga nada dengan piano/drone, solfeggio per bagian suara, lalu cek akor secara perlahan.'],
            ['R02', 'K02', 'Resonance & Vocal Placement Exercise', 'Latihan humming, lip trill, dan vokal "ng–a" untuk resonansi; latih blending per sectional.'],
            ['R03', 'K03', 'Musical Expression & Dynamics Exercise', 'Latihan dinamika (pp–ff), frasering napas, dan pembahasan makna teks sebelum menyanyi.'],
            ['R04', 'K04', 'Diction, Articulation & Score Reading Exercise', 'Latihan membaca teks berirama, pelafalan vokal/konsonan bahasa lagu, dan membaca partitur.'],
            ['R05', 'K05', 'Ensemble Balance & Full Run-Through Exercise', 'Run-through lagu utuh, latihan posisi formasi, dan evaluasi keseimbangan antarbagian suara.'],
        ];
        foreach ($aturan as [$kode, $kodeKriteria, $judul, $detail]) {
            if (! isset($idKriteria[$kodeKriteria])) {
                continue;
            }
            AturanForwardChaining::firstOrCreate(
                ['kode_rule' => $kode],
                [
                    'kriteria_penilaian_id' => $idKriteria[$kodeKriteria],
                    'operator' => '<',
                    'batas_skor' => 75,
                    'kondisi_tren_wma' => 'semua',
                    'judul_rekomendasi' => $judul,
                    'detail_latihan' => $detail,
                    'status_aktif' => true,
                ]
            );
        }
    }
}
