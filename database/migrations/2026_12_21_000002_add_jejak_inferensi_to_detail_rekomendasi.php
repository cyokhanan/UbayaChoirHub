<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyimpan salinan (snapshot) aturan saat terpicu, agar jejak inferensi
 * tetap utuh walaupun isi aturan diubah di kemudian hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_rekomendasi', function (Blueprint $table) {
            if (! Schema::hasColumn('detail_rekomendasi', 'kode_rule')) {
                $table->string('kode_rule', 15)->nullable()->after('aturan_forward_chaining_id');
            }
            if (! Schema::hasColumn('detail_rekomendasi', 'kondisi_if')) {
                $table->string('kondisi_if', 255)->nullable()->after('kode_rule');
            }
            if (! Schema::hasColumn('detail_rekomendasi', 'kesimpulan_then')) {
                $table->text('kesimpulan_then')->nullable()->after('kondisi_if');
            }
        });
    }

    public function down(): void
    {
        Schema::table('detail_rekomendasi', function (Blueprint $table) {
            $table->dropColumn(['kode_rule', 'kondisi_if', 'kesimpulan_then']);
        });
    }
};
