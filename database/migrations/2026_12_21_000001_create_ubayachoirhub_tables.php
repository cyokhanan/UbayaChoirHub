<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema inti UbayaChoirHub.
 *
 * Setiap tabel hanya dibuat jika belum ada, sehingga migration ini aman
 * dijalankan pada database lama yang tabelnya sudah dibuat secara manual.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['pelatih', 'anggota'])->default('anggota')->after('password');
            });
        }

        if (! Schema::hasTable('jenis_suara')) {
            Schema::create('jenis_suara', function (Blueprint $table) {
                $table->id();
                $table->string('nama_suara', 50);
                $table->string('singkatan', 5)->unique();
                $table->text('deskripsi')->nullable();
            });
        }

        if (! Schema::hasTable('anggota')) {
            Schema::create('anggota', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->foreignId('jenis_suara_id')->constrained('jenis_suara')->restrictOnDelete();
                $table->string('nrp', 15)->unique();
                $table->year('angkatan');
                $table->enum('status_aktif', ['aktif', 'nonaktif'])->default('aktif');
            });
        }

        if (! Schema::hasTable('periode_evaluasi')) {
            Schema::create('periode_evaluasi', function (Blueprint $table) {
                $table->id();
                $table->string('nama_periode', 150);
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai');
                $table->unsignedTinyInteger('jumlah_sesi_wma')->default(3);
                $table->enum('status_periode', ['direncanakan', 'berjalan', 'selesai'])->default('direncanakan');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('jadwal_latihan')) {
            Schema::create('jadwal_latihan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periode_evaluasi_id')->constrained('periode_evaluasi')->cascadeOnDelete();
                $table->string('nama_event', 150);
                $table->unsignedSmallInteger('pertemuan_ke');
                $table->date('tanggal');
                $table->time('jam_mulai');
                $table->time('jam_selesai');
                $table->string('lokasi', 150);
                $table->string('materi_lagu', 255);
                $table->enum('jenis_latihan', ['rutin', 'sectional', 'intensif'])->default('rutin');
                $table->timestamps();
                $table->unique(['periode_evaluasi_id', 'pertemuan_ke'], 'jadwal_periode_pertemuan_unique');
            });
        }

        if (! Schema::hasTable('kriteria_penilaian')) {
            Schema::create('kriteria_penilaian', function (Blueprint $table) {
                $table->id();
                $table->string('kode_kriteria', 10)->unique();
                $table->string('nama_kriteria', 100);
                $table->decimal('standar_minimum', 5, 2);
                $table->text('deskripsi_rubrik')->nullable();
            });
        }

        if (! Schema::hasTable('penilaian_evaluasi')) {
            Schema::create('penilaian_evaluasi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jadwal_latihan_id')->constrained('jadwal_latihan')->cascadeOnDelete();
                $table->foreignId('pelatih_id')->constrained('users')->restrictOnDelete();
                $table->enum('tipe_evaluasi', ['tim', 'sectional']);
                $table->foreignId('jenis_suara_id')->nullable()->constrained('jenis_suara')->restrictOnDelete();
                $table->unsignedBigInteger('target_key')->storedAs('IFNULL(jenis_suara_id, 0)');
                $table->decimal('rata_rata_sesi', 5, 2);
                $table->text('catatan_pelatih')->nullable();
                $table->timestamps();
                $table->unique(['jadwal_latihan_id', 'tipe_evaluasi', 'target_key'], 'penilaian_sesi_target_unique');
            });
        }

        if (! Schema::hasTable('detail_nilai_kriteria')) {
            Schema::create('detail_nilai_kriteria', function (Blueprint $table) {
                $table->id();
                $table->foreignId('penilaian_evaluasi_id')->constrained('penilaian_evaluasi')->cascadeOnDelete();
                $table->foreignId('kriteria_penilaian_id')->constrained('kriteria_penilaian')->restrictOnDelete();
                $table->decimal('nilai', 5, 2);
                $table->enum('status_ambang', ['memenuhi', 'di_bawah_standar']);
                $table->unique(['penilaian_evaluasi_id', 'kriteria_penilaian_id'], 'detail_nilai_evaluasi_kriteria_unique');
            });
        }

        if (! Schema::hasTable('aturan_forward_chaining')) {
            Schema::create('aturan_forward_chaining', function (Blueprint $table) {
                $table->id();
                $table->string('kode_rule', 15)->unique();
                $table->foreignId('kriteria_penilaian_id')->constrained('kriteria_penilaian')->restrictOnDelete();
                $table->enum('operator', ['<', '<='])->default('<');
                $table->decimal('batas_skor', 5, 2);
                $table->enum('kondisi_tren_wma', ['naik', 'stabil', 'menurun', 'semua'])->default('semua');
                $table->string('judul_rekomendasi', 150);
                $table->text('detail_latihan');
                $table->boolean('status_aktif')->default(true);
            });
        }

        if (! Schema::hasTable('hasil_wma_rekomendasi')) {
            Schema::create('hasil_wma_rekomendasi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jadwal_latihan_id')->constrained('jadwal_latihan')->cascadeOnDelete();
                $table->enum('tipe_target', ['tim', 'sectional']);
                $table->foreignId('jenis_suara_id')->nullable()->constrained('jenis_suara')->restrictOnDelete();
                $table->unsignedBigInteger('target_key')->storedAs('IFNULL(jenis_suara_id, 0)');
                $table->foreignId('kriteria_penilaian_id')->constrained('kriteria_penilaian')->restrictOnDelete();
                $table->decimal('nilai_terakhir', 5, 2);
                $table->decimal('nilai_wma', 5, 2);
                $table->decimal('nilai_wma_sebelumnya', 5, 2)->nullable();
                $table->enum('status_tren', ['naik', 'stabil', 'menurun'])->default('stabil');
                $table->boolean('peringatan_dini')->default(false);
                $table->timestamps();
                $table->unique(['jadwal_latihan_id', 'tipe_target', 'target_key', 'kriteria_penilaian_id'], 'hasil_wma_sesi_target_kriteria_unique');
            });
        }

        if (! Schema::hasTable('detail_rekomendasi')) {
            Schema::create('detail_rekomendasi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hasil_wma_rekomendasi_id')->constrained('hasil_wma_rekomendasi')->cascadeOnDelete();
                $table->foreignId('aturan_forward_chaining_id')->constrained('aturan_forward_chaining')->cascadeOnDelete();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_rekomendasi');
        Schema::dropIfExists('hasil_wma_rekomendasi');
        Schema::dropIfExists('aturan_forward_chaining');
        Schema::dropIfExists('detail_nilai_kriteria');
        Schema::dropIfExists('penilaian_evaluasi');
        Schema::dropIfExists('kriteria_penilaian');
        Schema::dropIfExists('jadwal_latihan');
        Schema::dropIfExists('periode_evaluasi');
        Schema::dropIfExists('anggota');
        Schema::dropIfExists('jenis_suara');
    }
};
