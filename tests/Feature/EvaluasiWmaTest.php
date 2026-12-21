<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\AturanForwardChaining;
use App\Models\DetailRekomendasi;
use App\Models\HasilWmaRekomendasi;
use App\Models\JadwalLatihan;
use App\Models\JenisSuara;
use App\Models\KriteriaPenilaian;
use App\Models\PenilaianEvaluasi;
use App\Models\PeriodeEvaluasi;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluasiWmaTest extends TestCase
{
    use RefreshDatabase;

    private User $pelatih;
    private PeriodeEvaluasi $periode;
    private KriteriaPenilaian $k01;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);

        $this->pelatih = User::factory()->create(['role' => 'pelatih']);
        $this->periode = PeriodeEvaluasi::create([
            'nama_periode' => 'Uji', 'tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-03-01',
            'jumlah_sesi_wma' => 3, 'status_periode' => 'berjalan',
        ]);
        foreach (range(1, 4) as $p) {
            JadwalLatihan::create([
                'periode_evaluasi_id' => $this->periode->id, 'nama_event' => 'Uji', 'pertemuan_ke' => $p,
                'tanggal' => "2026-01-0{$p}", 'jam_mulai' => '18:00', 'jam_selesai' => '20:00',
                'lokasi' => 'Ruang', 'materi_lagu' => 'Lagu', 'jenis_latihan' => 'rutin',
            ]);
        }
        $this->k01 = KriteriaPenilaian::where('kode_kriteria', 'K01')->first();
    }

    private function jadwal(int $p): JadwalLatihan
    {
        return JadwalLatihan::where('pertemuan_ke', $p)->first();
    }

    private function nilaiSemua(float $nilai): array
    {
        return KriteriaPenilaian::pluck('id')->mapWithKeys(fn ($id) => [$id => $nilai])->all();
    }

    private function inputTim(int $p, float $nilai): void
    {
        $this->actingAs($this->pelatih)->post(route('evaluasi.store'), [
            'jadwal_latihan_id' => $this->jadwal($p)->id,
            'tipe_evaluasi' => 'tim',
            'nilai' => $this->nilaiSemua($nilai),
        ])->assertSessionHasNoErrors();
    }

    private function hasilK01(int $p): ?HasilWmaRekomendasi
    {
        return HasilWmaRekomendasi::where('jadwal_latihan_id', $this->jadwal($p)->id)
            ->where('kriteria_penilaian_id', $this->k01->id)->whereNull('jenis_suara_id')->first();
    }

    public function test_wma_dan_tren_dihitung_dengan_bobot_terbaru_terbesar(): void
    {
        $this->inputTim(1, 60);
        $this->inputTim(2, 70);
        $this->inputTim(3, 80);

        // (60*1 + 70*2 + 80*3) / 6 = 73,33 (contoh Tabel 2.1)
        $this->assertEquals(73.33, (float) $this->hasilK01(3)->nilai_wma);
        $this->assertSame('naik', $this->hasilK01(3)->status_tren);
        $this->assertSame('stabil', $this->hasilK01(1)->status_tren);
    }

    public function test_edit_evaluasi_tengah_menghitung_ulang_sesi_sesudahnya(): void
    {
        foreach ([1 => 80, 2 => 80, 3 => 80, 4 => 80] as $p => $n) {
            $this->inputTim($p, $n);
        }
        $this->assertSame('stabil', $this->hasilK01(4)->status_tren);

        // Ubah P2 menjadi sangat rendah → P3 & P4 ikut berubah
        $p2 = PenilaianEvaluasi::where('jadwal_latihan_id', $this->jadwal(2)->id)->first();
        $this->actingAs($this->pelatih)->put(route('evaluasi.update', $p2), [
            'nilai' => $this->nilaiSemua(50),
        ])->assertSessionHasNoErrors();

        // P3: deret 80,50,80 → (80+100+240)/6 = 70; P2: (80+100)/3 = 60
        $this->assertEquals(60.00, (float) $this->hasilK01(2)->nilai_wma);
        $this->assertEquals(70.00, (float) $this->hasilK01(3)->nilai_wma);
        $this->assertEquals(60.00, (float) $this->hasilK01(3)->nilai_wma_sebelumnya);
        $this->assertSame('naik', $this->hasilK01(3)->status_tren);
        // P4: deret 50,80,80 → (50+160+240)/6 = 75
        $this->assertEquals(75.00, (float) $this->hasilK01(4)->nilai_wma);
        $this->assertEquals(70.00, (float) $this->hasilK01(4)->nilai_wma_sebelumnya);
    }

    public function test_hapus_evaluasi_menghapus_hasil_dan_menyinkronkan_sesudahnya(): void
    {
        foreach ([1 => 70, 2 => 90, 3 => 70] as $p => $n) {
            $this->inputTim($p, $n);
        }
        $p2 = PenilaianEvaluasi::where('jadwal_latihan_id', $this->jadwal(2)->id)->first();
        $hasilP2 = $this->hasilK01(2)->id;

        $this->actingAs($this->pelatih)->delete(route('evaluasi.destroy', $p2))->assertSessionHasNoErrors();

        $this->assertNull($this->hasilK01(2));
        $this->assertSame(0, DetailRekomendasi::where('hasil_wma_rekomendasi_id', $hasilP2)->count());
        $this->assertDatabaseMissing('detail_nilai_kriteria', ['penilaian_evaluasi_id' => $p2->id]);
        // P3 kini hanya bergantung pada P1 & P3: (70 + 140) / 3 = 70, WMA sebelumnya = P1 (70)
        $this->assertEquals(70.00, (float) $this->hasilK01(3)->nilai_wma);
        $this->assertEquals(70.00, (float) $this->hasilK01(3)->nilai_wma_sebelumnya);
        $this->assertSame('stabil', $this->hasilK01(3)->status_tren);
    }

    public function test_inferensi_mencatat_jejak_audit_aturan_yang_terpicu(): void
    {
        $this->inputTim(1, 60);

        $hasil = $this->hasilK01(1);
        $this->assertTrue((bool) $hasil->peringatan_dini);
        $jejak = DetailRekomendasi::where('hasil_wma_rekomendasi_id', $hasil->id)->first();
        $this->assertSame('R01', $jejak->kode_rule);
        $this->assertStringContainsString('IF WMA K01 (60,00) < 75,00', $jejak->kondisi_if);
        $this->assertStringStartsWith('THEN Pitch Accuracy Exercise', $jejak->kesimpulan_then);

        $p1 = PenilaianEvaluasi::first();
        $this->actingAs($this->pelatih)->getJson(route('evaluasi.show', $p1))
            ->assertOk()
            ->assertJsonPath('jejak_inferensi.0.kode_rule', 'R01');
    }

    public function test_aturan_yang_sudah_terpicu_tidak_bisa_dihapus(): void
    {
        $this->inputTim(1, 60);
        $r01 = AturanForwardChaining::where('kode_rule', 'R01')->first();

        $this->actingAs($this->pelatih)->delete(route('aturan.destroy', $r01))->assertSessionHas('error');
        $this->assertDatabaseHas('aturan_forward_chaining', ['id' => $r01->id]);
    }

    public function test_ubah_standar_minimum_memperbarui_peringatan(): void
    {
        $this->inputTim(1, 70);
        $this->assertTrue((bool) $this->hasilK01(1)->peringatan_dini);

        $this->actingAs($this->pelatih)->put(route('kriteria.update', $this->k01), [
            'nama_kriteria' => $this->k01->nama_kriteria, 'standar_minimum' => 65, 'deskripsi_rubrik' => null,
        ])->assertSessionHasNoErrors();

        $this->assertFalse((bool) $this->hasilK01(1)->peringatan_dini);
        $this->assertDatabaseHas('detail_nilai_kriteria', ['kriteria_penilaian_id' => $this->k01->id, 'status_ambang' => 'memenuhi']);
    }

    public function test_hapus_jadwal_menghitung_ulang_periode(): void
    {
        foreach ([1 => 70, 2 => 90, 3 => 70] as $p => $n) {
            $this->inputTim($p, $n);
        }
        $this->actingAs($this->pelatih)->delete(route('jadwal.destroy', $this->jadwal(2)))->assertSessionHasNoErrors();
        $this->assertEquals(70.00, (float) $this->hasilK01(3)->nilai_wma);
    }

    public function test_hanya_satu_periode_berjalan(): void
    {
        $baru = PeriodeEvaluasi::create([
            'nama_periode' => 'Baru', 'tanggal_mulai' => '2026-05-01', 'tanggal_selesai' => '2026-06-01',
            'jumlah_sesi_wma' => 3, 'status_periode' => 'direncanakan',
        ]);
        $this->actingAs($this->pelatih)->patch(route('periode.aktifkan', $baru))->assertSessionHasNoErrors();

        $this->assertSame('berjalan', $baru->fresh()->status_periode);
        $this->assertSame('selesai', $this->periode->fresh()->status_periode);
    }

    public function test_anggota_tidak_bisa_mengakses_menu_pelatih_dan_melihat_dashboard_sendiri(): void
    {
        $user = User::factory()->create(['role' => 'anggota']);
        Anggota::create([
            'user_id' => $user->id, 'jenis_suara_id' => JenisSuara::where('singkatan', 'A')->value('id'),
            'nrp' => '160000001', 'angkatan' => 2023, 'status_aktif' => 'aktif',
        ]);

        foreach (['evaluasi.index', 'jadwal.index', 'aturan.index', 'periode.index', 'anggota.index', 'kriteria.index', 'laporan.index'] as $r) {
            $this->actingAs($user)->get(route($r))->assertForbidden();
        }

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('panels', 2)
                ->where('panels.0.label', 'Tim')
                ->where('panels.1.label', 'Alto'));
    }

    public function test_pelatih_kelola_anggota(): void
    {
        $user = User::factory()->create(['role' => 'anggota']);
        $this->actingAs($this->pelatih)->put(route('anggota.update', $user), [
            'jenis_suara_id' => JenisSuara::where('singkatan', 'T')->value('id'),
            'nrp' => '160421999', 'angkatan' => 2024, 'status_aktif' => 'aktif',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->pelatih)->patch(route('anggota.status', $user))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('anggota', ['user_id' => $user->id, 'nrp' => '160421999', 'status_aktif' => 'nonaktif']);
    }

    public function test_halaman_pelatih_dapat_dibuka(): void
    {
        $this->inputTim(1, 70);
        foreach (['dashboard', 'evaluasi.index', 'jadwal.index', 'aturan.index', 'periode.index', 'anggota.index', 'kriteria.index', 'laporan.index'] as $r) {
            $this->actingAs($this->pelatih)->get(route($r))->assertOk();
        }
    }
}
