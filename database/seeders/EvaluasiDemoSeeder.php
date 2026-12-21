<?php

namespace Database\Seeders;

use App\Models\DetailNilaiKriteria;
use App\Models\JadwalLatihan;
use App\Models\JenisSuara;
use App\Models\KriteriaPenilaian;
use App\Models\PenilaianEvaluasi;
use App\Models\PeriodeEvaluasi;
use App\Models\User;
use App\Services\EvaluasiWmaService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EvaluasiDemoSeeder extends Seeder
{
    public function run(): void
    {
        $pelatih = User::where('role', 'pelatih')->first();
        $periode = PeriodeEvaluasi::where('status_periode', 'berjalan')->latest('id')->first();

        if (! $pelatih || ! $periode) {
            $this->command?->warn('Pelatih atau Periode Evaluasi aktif belum ada. Jalankan DatabaseSeeder dulu.');
            return;
        }

        // Seed angka acak agar pola grafik konsisten tiap kali dijalankan ulang
        mt_srand(2026);

        $kriteriaList = KriteriaPenilaian::orderBy('kode_kriteria')->get();
        $suaraList = JenisSuara::orderBy('id')->get();
        $wmaService = app(EvaluasiWmaService::class);

        // ==========================================================
        // PENGATURAN SIMULASI (Ubah sesuai kebutuhan)
        // ==========================================================
        $bulanLatihan = 6; // 6 bulan
        $hariLatihan = [Carbon::MONDAY, Carbon::WEDNESDAY, Carbon::FRIDAY]; // 3x seminggu
        $materiList = [
            'O Magnum Mysterium - Javier Busto',
            'Tröstet, Tröstet Mein Volk - Heinrich Schütz',
            'Piso Surit - Bagus Syafrieza Paradhika',
            'Canctate Domino - Jan Pieterszoon Sweelinck',
            'Death On The Hills - Edward Elgar',
            'Sanctus - Stefanus Vincent',
            'Angele Dei - Susan Labarr',
            'Ahtoi Porosh - Budi Susanto Yohanes',
        ];

        $tanggalMulai = Carbon::parse($periode->tanggal_mulai);
        $tanggalSelesai = $tanggalMulai->copy()->addMonths($bulanLatihan);

        // Perpanjang tanggal_selesai periode agar mencakup 6 bulan penuh
        if ($periode->tanggal_selesai < $tanggalSelesai) {
            $periode->update(['tanggal_selesai' => $tanggalSelesai->toDateString()]);
        }

        // Generate jadwal 3x seminggu selama 6 bulan
        $pertemuanKe = 1;
        $cursor = $tanggalMulai->copy();
        $jadwalGenerated = [];

        while ($cursor->lte($tanggalSelesai)) {
            if (in_array($cursor->dayOfWeek, $hariLatihan, true)) {
                $jenisLatihan = match ($cursor->dayOfWeek) {
                    Carbon::WEDNESDAY => 'sectional',
                    Carbon::FRIDAY => ($pertemuanKe % 6 === 0 ? 'intensif' : 'rutin'),
                    default => 'rutin',
                };

                // Setiap sesi melatih 2 lagu berbeda yang dipilih acak
                $indeks = array_rand($materiList, 2);
                shuffle($indeks);
                $materi = $materiList[$indeks[0]] . '; ' . $materiList[$indeks[1]];

                $jadwal = JadwalLatihan::updateOrCreate(
                    [
                        'periode_evaluasi_id' => $periode->id,
                        'pertemuan_ke' => $pertemuanKe,
                    ],
                    [
                        'nama_event' => $periode->nama_periode,
                        'tanggal' => $cursor->toDateString(),
                        'jam_mulai' => '18:00:00',
                        'jam_selesai' => '20:30:00',
                        'lokasi' => 'Ruang Latihan UKM Paduan Suara Ubaya',
                        'materi_lagu' => $materi,
                        'jenis_latihan' => $jenisLatihan,
                    ]
                );

                $jadwalGenerated[] = $jadwal;
                $pertemuanKe++;
            }

            $cursor->addDay();
        }

        $totalSesi = count($jadwalGenerated);

        // Daftar target: 'tim' + semua sectional (S, A, T, B)
        $targets = [['tipe' => 'tim', 'jenis_suara_id' => null, 'base' => 68]];
        foreach ($suaraList as $suara) {
            $targets[] = [
                'tipe' => 'sectional',
                'jenis_suara_id' => $suara->id,
                'base' => 66 + mt_rand(0, 4), // tiap suara mulai di titik sedikit berbeda
            ];
        }

        foreach ($targets as $target) {
            foreach ($jadwalGenerated as $index => $jadwal) {
                $progress = $index / max(1, $totalSesi - 1); // 0.0 -> 1.0

                // Kurva perkembangan: naik bertahap dari base (~68) menuju ~86
                $trendBase = $target['base'] + ($progress * 18);

                // Skenario dip/drop realistis (contoh: ganti repertoar di sesi ~25 & kelelahan di sesi ~55)
                $dip = 0;
                if (($index >= 22 && $index <= 26) || ($index >= 52 && $index <= 55)) {
                    $dip = -mt_rand(5, 9);
                }

                $nilaiPerKriteria = [];
                foreach ($kriteriaList as $kIdx => $kriteria) {
                    // Variasi gelombang sinus ringan + noise acak agar tiap kriteria tidak berhimpitan
                    $wave = sin(($index / 4.5) + $kIdx) * 3.5;
                    $noise = mt_rand(-30, 30) / 10; // -3.0 s/d +3.0

                    $skor = round($trendBase + $dip + $wave + $noise, 2);
                    $skor = max(55, min(96, $skor));

                    $nilaiPerKriteria[$kriteria->id] = $skor;
                }

                $rataRata = round(collect($nilaiPerKriteria)->avg(), 2);

                $evaluasi = PenilaianEvaluasi::updateOrCreate(
                    [
                        'jadwal_latihan_id' => $jadwal->id,
                        'tipe_evaluasi' => $target['tipe'],
                        'jenis_suara_id' => $target['jenis_suara_id'],
                    ],
                    [
                        'pelatih_id' => $pelatih->id,
                        'rata_rata_sesi' => $rataRata,
                        'catatan_pelatih' => $dip < 0
                            ? 'Ada penurunan fokus/pitch saat transisi materi baru.'
                            : 'Progres latihan berjalan sesuai target.',
                    ]
                );

                foreach ($kriteriaList as $kriteria) {
                    $skor = $nilaiPerKriteria[$kriteria->id];
                    DetailNilaiKriteria::updateOrCreate(
                        [
                            'penilaian_evaluasi_id' => $evaluasi->id,
                            'kriteria_penilaian_id' => $kriteria->id,
                        ],
                        [
                            'nilai' => $skor,
                            'status_ambang' => $skor < (float) $kriteria->standar_minimum
                                ? 'di_bawah_standar'
                                : 'memenuhi',
                        ]
                    );
                }

            }

            // Hitung WMA & rekomendasi seluruh sesi untuk target ini sekaligus
            $wmaService->hitungUlangTarget($periode, $target['tipe'], $target['jenis_suara_id']);
        }

        $this->command?->info("Selesai! Berhasil generate {$totalSesi} sesi latihan (6 bulan, 3x/minggu) beserta WMA & rekomendasi untuk Tim + SATB.");
    }
}