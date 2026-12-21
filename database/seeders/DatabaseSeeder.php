<?php

namespace Database\Seeders;

use App\Models\Anggota;
use App\Models\JadwalLatihan;
use App\Models\JenisSuara;
use App\Models\PeriodeEvaluasi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Data master (jenis suara, kriteria, aturan bawaan)
        $this->call(MasterDataSeeder::class);

        // 1. Akun Pelatih
        User::firstOrCreate(
            ['email' => 'pelatih@ubayachoir.test'],
            [
                'name' => 'Pelatih Ubaya Choir',
                'password' => Hash::make('password123'),
                'role' => 'pelatih',
                'email_verified_at' => now(),
            ]
        );

        // 2. Akun Anggota (Berdasarkan Lampiran ST No: 0007/DPK/VI/2024)
        $suaraMap = JenisSuara::pluck('id', 'singkatan');

        $daftarAnggota = [
            // --- SOPRAN (13 Orang) ---
            ['name' => 'SHERLINA', 'email' => '150122036@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '150122036', 'angkatan' => 2022],
            ['name' => 'CLARISSA SOEHALIM', 'email' => '150123162@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '150123162', 'angkatan' => 2023],
            ['name' => 'MICHELLE ELYSIA KURNIAWAN', 'email' => '170123003@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '170123003', 'angkatan' => 2023],
            ['name' => 'JENNIFER CHRISTY SUTANTO', 'email' => '150123075@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '150123075', 'angkatan' => 2023],
            ['name' => 'AGUSTA AMELIA', 'email' => '150123091@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '150123091', 'angkatan' => 2023],
            ['name' => 'FRANZESKA AMANDA WICAKSANA', 'email' => '180123016@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '180123016', 'angkatan' => 2023],
            ['name' => 'NOVINDA MODELA SARY TELAUMBANUA', 'email' => '120121011@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '120121011', 'angkatan' => 2021],
            ['name' => 'BEATRICE CLEARESTA SUPRIYADI', 'email' => '150122042@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '150122042', 'angkatan' => 2022],
            ['name' => 'YULIANA ALDORA PAYONG', 'email' => '130222205@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '130222205', 'angkatan' => 2022],
            ['name' => 'ELISABET MAYA PUTRI', 'email' => '160122031@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '160122031', 'angkatan' => 2022],
            ['name' => 'MICHELLE PLACIDIA EVANGELISTA ASSAN', 'email' => '150123081@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '150123081', 'angkatan' => 2023],
            ['name' => 'POLO VALENTINE GLORY VICTORIA', 'email' => '150120116@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '150120116', 'angkatan' => 2020],
            ['name' => 'JANE VANI LIEGANTARA', 'email' => '150123031@ubayachoir.test', 'singkatan' => 'S', 'nrp' => '150123031', 'angkatan' => 2023],

            // --- ALTO (11 Orang) ---
            ['name' => 'FELICIA JOYVINA VISONY', 'email' => '130122001@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '130122001', 'angkatan' => 2022],
            ['name' => 'AUDREY NATASHA PRABOWO', 'email' => '130321068@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '130321068', 'angkatan' => 2021],
            ['name' => 'JACQUELINE SHARON SUSILO', 'email' => '180222001@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '180222001', 'angkatan' => 2022],
            ['name' => 'SANDRA GERALDINE ALFIONITA', 'email' => '150122133@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '150122133', 'angkatan' => 2022],
            ['name' => 'YULIANA LERO REKO', 'email' => '150123249@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '150123249', 'angkatan' => 2023],
            ['name' => 'AVRIL FAYOLA THEFANNY', 'email' => '150123104@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '150123104', 'angkatan' => 2023],
            ['name' => 'SHARON AZRIEL', 'email' => '150123029@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '150123029', 'angkatan' => 2023],
            ['name' => 'JESSYCA SARASWATY FLORENCYA CHRISTMANTO', 'email' => '150123224@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '150123224', 'angkatan' => 2023],
            ['name' => 'JESSELYN TJUANITA', 'email' => '150122151@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '150122151', 'angkatan' => 2022],
            ['name' => 'MAY ELIZA HASYATI', 'email' => '160423150@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '160423150', 'angkatan' => 2023],
            ['name' => 'FRANSISCA SHEILA ZIVANA', 'email' => '150122115@ubayachoir.test', 'singkatan' => 'A', 'nrp' => '150122115', 'angkatan' => 2022],

            // --- TENOR (8 Orang) ---
            ['name' => 'DARREN KRISTIAN UTAMA', 'email' => '160421024@ubayachoir.test', 'singkatan' => 'T', 'nrp' => '160421024', 'angkatan' => 2021],
            ['name' => 'GABRIELLE MARCELINO ATVIANTO', 'email' => '160423060@ubayachoir.test', 'singkatan' => 'T', 'nrp' => '160423060', 'angkatan' => 2023],
            ['name' => 'TIMOTHY AMADEUS FILHEND PLESSERS', 'email' => '170122034@ubayachoir.test', 'singkatan' => 'T', 'nrp' => '170122034', 'angkatan' => 2022],
            ['name' => 'DARREN TANUDIHARDJO', 'email' => '120122127@ubayachoir.test', 'singkatan' => 'T', 'nrp' => '120122127', 'angkatan' => 2022],
            ['name' => 'DIONISIUS ADVERGARIO DJEGAUT', 'email' => '160122030@ubayachoir.test', 'singkatan' => 'T', 'nrp' => '160122030', 'angkatan' => 2022],
            ['name' => 'GREGORIUS FREDERICK BEO WULI', 'email' => '160122028@ubayachoir.test', 'singkatan' => 'T', 'nrp' => '160122028', 'angkatan' => 2022],
            ['name' => 'ALEXANDER ARDHANA WIRA PUTRA', 'email' => '150123041@ubayachoir.test', 'singkatan' => 'T', 'nrp' => '150123041', 'angkatan' => 2023],
            ['name' => 'EDWARD AUGUST HARTONO', 'email' => '150121033@ubayachoir.test', 'singkatan' => 'T', 'nrp' => '150121033', 'angkatan' => 2021],

            // --- BASS (9 Orang) ---
            ['name' => 'HERALDY SANTOSO', 'email' => '160721029@ubayachoir.test', 'singkatan' => 'B', 'nrp' => '160721029', 'angkatan' => 2021],
            ['name' => 'DANIEL WIBISONO', 'email' => '160223022@ubayachoir.test', 'singkatan' => 'B', 'nrp' => '160223022', 'angkatan' => 2023],
            ['name' => 'IGNATIUS OWEN', 'email' => '150122006@ubayachoir.test', 'singkatan' => 'B', 'nrp' => '150122006', 'angkatan' => 2022],
            ['name' => 'MARTINUS RADITYA TRINANDA HARIYANTO', 'email' => '150123021@ubayachoir.test', 'singkatan' => 'B', 'nrp' => '150123021', 'angkatan' => 2023],
            ['name' => 'MUHAMMAD ARRYAN KINASIH GUSTI', 'email' => '160721049@ubayachoir.test', 'singkatan' => 'B', 'nrp' => '160721049', 'angkatan' => 2021],
            ['name' => 'JAMES DHARMAWAN', 'email' => '160422100@ubayachoir.test', 'singkatan' => 'B', 'nrp' => '160422100', 'angkatan' => 2022],
            ['name' => 'CAHYA KHARISMA YOKHANAN', 'email' => '160421124@ubayachoir.test', 'singkatan' => 'B', 'nrp' => '160421124', 'angkatan' => 2021],
            ['name' => 'RYAN BAGAS PRATAMA', 'email' => '160721048@ubayachoir.test', 'singkatan' => 'B', 'nrp' => '160721048', 'angkatan' => 2021],
            ['name' => 'REINALDY AUBRE ANTONIO', 'email' => '160423113@ubayachoir.test', 'singkatan' => 'B', 'nrp' => '160423113', 'angkatan' => 2023],
        ];

        foreach ($daftarAnggota as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password123'),
                    'role' => 'anggota',
                    'email_verified_at' => now(),
                ]
            );

            if (isset($suaraMap[$data['singkatan']])) {
                Anggota::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'jenis_suara_id' => $suaraMap[$data['singkatan']],
                        'nrp' => $data['nrp'],
                        'angkatan' => $data['angkatan'],
                        'status_aktif' => 'aktif',
                    ]
                );
            }
        }

        // 3. Periode Evaluasi Aktif
        $periode = PeriodeEvaluasi::firstOrCreate(
            ['nama_periode' => 'Persiapan PESPARAWI Nasional 2024'],
            [
                'tanggal_mulai' => '2024-06-19',
                'tanggal_selesai' => '2024-09-27',
                'jumlah_sesi_wma' => 3,
                'status_periode' => 'berjalan',
            ]
        );

        // 4. Contoh 3 Sesi Latihan Awal
        $sesi = [
            ['pertemuan_ke' => 1, 'tanggal' => '2024-06-22', 'materi_lagu' => 'O Magnum Mysterium - Javier Busto; Piso Surit - Bagus Syafrieza Paradhika', 'jenis_latihan' => 'rutin'],
            ['pertemuan_ke' => 2, 'tanggal' => '2024-06-29', 'materi_lagu' => 'Sanctus - Stefanus Vincent; O Magnum Mysterium - Javier Busto', 'jenis_latihan' => 'sectional'],
            ['pertemuan_ke' => 3, 'tanggal' => '2024-07-06', 'materi_lagu' => 'Angele Dei - Susan Labarr; Ahtoi Porosh - Budi Susanto Yohanes', 'jenis_latihan' => 'intensif'],
        ];

        foreach ($sesi as $item) {
            JadwalLatihan::firstOrCreate(
                [
                    'periode_evaluasi_id' => $periode->id,
                    'pertemuan_ke' => $item['pertemuan_ke'],
                ],
                [
                    'nama_event' => 'Persiapan PESPARAWI Nasional 2024',
                    'tanggal' => $item['tanggal'],
                    'jam_mulai' => '18:00:00',
                    'jam_selesai' => '20:30:00',
                    'lokasi' => 'Ruang Latihan UKM Paduan Suara Ubaya',
                    'materi_lagu' => $item['materi_lagu'],
                    'jenis_latihan' => $item['jenis_latihan'],
                ]
            );
        }
    }
}