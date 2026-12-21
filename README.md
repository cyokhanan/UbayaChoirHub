<p align="center"><img src="public/favicon.svg" width="88" alt="Logo UbayaChoirHub"></p>

<h1 align="center">UbayaChoirHub</h1>

<p align="center">
Sistem Evaluasi Performa dan Rekomendasi Latihan Anggota Paduan Suara untuk Persiapan Kompetisi<br>
UKM Paduan Suara Universitas Surabaya
</p>

## Fitur

- **Penilaian evaluasi** lima aspek lomba (K01–K05) per sesi untuk tim maupun sectional SATB, lengkap dengan edit, hapus, filter, dan modal detail.
- **Weighted Moving Average (WMA)** dengan bobot terbesar pada sesi terbaru. Setiap tambah/edit/hapus evaluasi pada sesi P*n* menghitung ulang P*n* dan seluruh sesi sesudahnya agar riwayat grafik selalu konsisten.
- **Status tren & peringatan dini**: naik/stabil/menurun (toleransi 0,5) dan peringatan bila tren menurun atau WMA di bawah standar minimum.
- **Rule-Based Expert System (Forward Chaining)** dengan jejak inferensi (kode rule, kondisi IF, nilai WMA, kesimpulan THEN) yang tersimpan sebagai bukti audit.
- **Manajemen** periode evaluasi, jadwal latihan (dengan status sudah/belum dievaluasi), anggota & jenis suara, kriteria penilaian, dan basis aturan.
- **Dashboard** pelatih (pilih target) dan anggota (otomatis Tim + suara sendiri, hanya baca).
- **Laporan periode** siap cetak ke PDF dan unduh Excel.

## Menjalankan

```bash
composer install
npm install
cp .env.example .env      # atur koneksi database
php artisan key:generate
php artisan migrate       # aman untuk database lama: tabel yang sudah ada dilewati
php artisan db:seed       # jenis suara, kriteria K01–K05, aturan R01–R05, akun pelatih & anggota
php artisan db:seed --class=EvaluasiDemoSeeder   # opsional: data simulasi 6 bulan
npm run build             # atau: npm run dev
php artisan serve
```

Akun bawaan seeder: `pelatih@ubayachoir.test` / `password123`. Akun anggota memakai email `NRP@ubayachoir.test` dengan kata sandi yang sama. **Ganti kata sandi sebelum dipakai sungguhan.**

## Pengujian

```bash
php artisan test
```

Pengujian memakai SQLite in-memory sehingga tidak menyentuh database pengembangan.
