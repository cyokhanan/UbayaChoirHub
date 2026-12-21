<?php

namespace App\Http\Controllers;

use App\Models\DetailNilaiKriteria;
use App\Models\DetailRekomendasi;
use App\Models\HasilWmaRekomendasi;
use App\Models\JadwalLatihan;
use App\Models\JenisSuara;
use App\Models\PenilaianEvaluasi;
use App\Models\PeriodeEvaluasi;
use App\Services\EvaluasiWmaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JadwalLatihanController extends Controller
{
    public function __construct(private EvaluasiWmaService $wmaService)
    {
    }

    public function index(Request $request): Response
    {
        $periodeList = PeriodeEvaluasi::orderByDesc('tanggal_mulai')->get();
        $periode = $request->filled('periode')
            ? $periodeList->firstWhere('id', (int) $request->query('periode'))
            : ($periodeList->firstWhere('status_periode', 'berjalan') ?? $periodeList->first());

        $jenisSuara = JenisSuara::orderBy('id')->get(['id', 'singkatan']);

        $jadwal = $periode
            ? JadwalLatihan::where('periode_evaluasi_id', $periode->id)
                ->with('penilaianEvaluasi:id,jadwal_latihan_id,tipe_evaluasi,jenis_suara_id')
                ->orderBy('pertemuan_ke')
                ->get()
                ->map(function ($j) use ($jenisSuara) {
                    $target = $j->penilaianEvaluasi->map(fn ($p) => $p->tipe_evaluasi === 'tim'
                        ? 'Tim'
                        : ($jenisSuara->firstWhere('id', $p->jenis_suara_id)?->singkatan ?? '?'));
                    $data = $j->toArray();
                    unset($data['penilaian_evaluasi']);
                    $data['tanggal'] = $j->tanggal?->toDateString();
                    $data['jam_mulai'] = substr((string) $j->jam_mulai, 0, 5);
                    $data['jam_selesai'] = substr((string) $j->jam_selesai, 0, 5);
                    $data['target_dievaluasi'] = $target->values();

                    return $data;
                })
            : collect();

        return Inertia::render('Jadwal/Index', [
            'jadwalList' => $jadwal,
            'periodeList' => $periodeList,
            'periodeId' => $periode?->id,
            'jumlahTarget' => 1 + $jenisSuara->count(),
            'saranPertemuan' => ($jadwal->max('pertemuan_ke') ?? 0) + 1,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi(), $this->pesan());

        $jadwal = JadwalLatihan::create($validated);

        // Jadwal baru di tengah deret menggeser jendela WMA sesi sesudahnya
        if ($this->adaEvaluasiSetelah($jadwal->periode_evaluasi_id, $jadwal->pertemuan_ke)) {
            $this->wmaService->hitungUlangPeriode($jadwal->periodeEvaluasi, $jadwal->pertemuan_ke);
        }

        return redirect()->back()->with('success', "Jadwal pertemuan ke-{$jadwal->pertemuan_ke} berhasil ditambahkan.");
    }

    public function update(Request $request, JadwalLatihan $jadwalLatihan): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi($jadwalLatihan), $this->pesan());

        $periodeLama = $jadwalLatihan->periode_evaluasi_id;
        $pertemuanLama = $jadwalLatihan->pertemuan_ke;

        $jadwalLatihan->update($validated);

        // Urutan deret waktu berubah → hitung ulang mulai posisi terkecil
        if ($periodeLama !== $jadwalLatihan->periode_evaluasi_id || $pertemuanLama !== $jadwalLatihan->pertemuan_ke) {
            if ($periodeLama !== $jadwalLatihan->periode_evaluasi_id) {
                $lama = PeriodeEvaluasi::find($periodeLama);
                if ($lama) {
                    $this->wmaService->hitungUlangPeriode($lama, $pertemuanLama);
                }
                $this->wmaService->hitungUlangPeriode($jadwalLatihan->periodeEvaluasi, $jadwalLatihan->pertemuan_ke);
            } else {
                $this->wmaService->hitungUlangPeriode(
                    $jadwalLatihan->periodeEvaluasi,
                    min($pertemuanLama, $jadwalLatihan->pertemuan_ke)
                );
            }
        }

        return redirect()->back()->with('success', "Jadwal pertemuan ke-{$jadwalLatihan->pertemuan_ke} berhasil diperbarui.");
    }

    public function destroy(JadwalLatihan $jadwalLatihan): RedirectResponse
    {
        $periode = $jadwalLatihan->periodeEvaluasi;
        $pertemuan = $jadwalLatihan->pertemuan_ke;
        $adaEvaluasi = $jadwalLatihan->penilaianEvaluasi()->exists();

        DB::transaction(function () use ($jadwalLatihan) {
            $penilaianIds = PenilaianEvaluasi::where('jadwal_latihan_id', $jadwalLatihan->id)->pluck('id');
            DetailNilaiKriteria::whereIn('penilaian_evaluasi_id', $penilaianIds)->delete();
            PenilaianEvaluasi::whereIn('id', $penilaianIds)->delete();

            $hasilIds = HasilWmaRekomendasi::where('jadwal_latihan_id', $jadwalLatihan->id)->pluck('id');
            DetailRekomendasi::whereIn('hasil_wma_rekomendasi_id', $hasilIds)->delete();
            HasilWmaRekomendasi::whereIn('id', $hasilIds)->delete();

            $jadwalLatihan->delete();
        });

        if ($adaEvaluasi && $periode) {
            $this->wmaService->hitungUlangPeriode($periode, $pertemuan);
        }

        return redirect()->back()->with('success', "Jadwal pertemuan ke-{$pertemuan} berhasil dihapus.");
    }

    private function aturanValidasi(?JadwalLatihan $abaikan = null): array
    {
        return [
            'periode_evaluasi_id' => ['required', 'exists:periode_evaluasi,id'],
            'nama_event' => ['required', 'string', 'max:150'],
            'pertemuan_ke' => [
                'required', 'integer', 'min:1', 'max:65000',
                Rule::unique('jadwal_latihan', 'pertemuan_ke')
                    ->where(fn ($q) => $q->where('periode_evaluasi_id', request('periode_evaluasi_id')))
                    ->ignore($abaikan?->id),
            ],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'lokasi' => ['required', 'string', 'max:150'],
            'materi_lagu' => ['required', 'string', 'max:255'],
            'jenis_latihan' => ['required', 'in:rutin,sectional,intensif'],
        ];
    }

    private function pesan(): array
    {
        return [
            'pertemuan_ke.unique' => 'Pertemuan ke-:input sudah ada di periode ini.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }

    private function adaEvaluasiSetelah(int $periodeId, int $pertemuan): bool
    {
        return PenilaianEvaluasi::whereHas('jadwalLatihan', fn ($q) => $q
            ->where('periode_evaluasi_id', $periodeId)
            ->where('pertemuan_ke', '>', $pertemuan))->exists();
    }
}
