<?php

namespace App\Http\Controllers;

use App\Models\PenilaianEvaluasi;
use App\Models\PeriodeEvaluasi;
use App\Services\EvaluasiWmaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PeriodeEvaluasiController extends Controller
{
    public function __construct(private EvaluasiWmaService $wmaService)
    {
    }

    public function index(): Response
    {
        $periode = PeriodeEvaluasi::withCount('jadwalLatihan')
            ->orderByRaw("CASE status_periode WHEN 'berjalan' THEN 0 WHEN 'direncanakan' THEN 1 ELSE 2 END")
            ->orderByDesc('tanggal_mulai')
            ->get()
            ->map(function ($p) {
                $p->jumlah_evaluasi = PenilaianEvaluasi::whereHas(
                    'jadwalLatihan',
                    fn ($q) => $q->where('periode_evaluasi_id', $p->id)
                )->count();
                $p->tanggal_mulai_str = $p->tanggal_mulai?->toDateString();
                $p->tanggal_selesai_str = $p->tanggal_selesai?->toDateString();

                return $p;
            });

        return Inertia::render('Periode/Index', ['periodeList' => $periode]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi());

        DB::transaction(function () use ($validated) {
            if ($validated['status_periode'] === 'berjalan') {
                $this->arsipkanYangBerjalan();
            }
            PeriodeEvaluasi::create($validated);
        });

        return redirect()->back()->with('success', 'Periode "' . $validated['nama_periode'] . '" berhasil dibuat.');
    }

    public function update(Request $request, PeriodeEvaluasi $periode): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi());
        $sesiWmaLama = (int) $periode->jumlah_sesi_wma;

        DB::transaction(function () use ($validated, $periode) {
            if ($validated['status_periode'] === 'berjalan' && $periode->status_periode !== 'berjalan') {
                $this->arsipkanYangBerjalan($periode->id);
            }
            $periode->update($validated);
        });

        $pesan = 'Periode "' . $periode->nama_periode . '" berhasil diperbarui.';
        if ($sesiWmaLama !== (int) $periode->jumlah_sesi_wma) {
            $this->wmaService->hitungUlangPeriode($periode);
            $pesan .= ' Jumlah sesi WMA berubah, seluruh WMA periode ini telah dihitung ulang.';
        }

        return redirect()->back()->with('success', $pesan);
    }

    /** Jadikan periode ini satu-satunya periode berjalan; periode berjalan sebelumnya diarsipkan (selesai). */
    public function aktifkan(PeriodeEvaluasi $periode): RedirectResponse
    {
        DB::transaction(function () use ($periode) {
            $this->arsipkanYangBerjalan($periode->id);
            $periode->update(['status_periode' => 'berjalan']);
        });

        return redirect()->back()->with('success', 'Periode "' . $periode->nama_periode . '" sekarang menjadi periode berjalan.');
    }

    public function arsipkan(PeriodeEvaluasi $periode): RedirectResponse
    {
        $periode->update(['status_periode' => 'selesai']);

        return redirect()->back()->with('success', 'Periode "' . $periode->nama_periode . '" diarsipkan.');
    }

    public function destroy(PeriodeEvaluasi $periode): RedirectResponse
    {
        if ($periode->jadwalLatihan()->exists()) {
            return redirect()->back()->with('error', 'Periode yang sudah memiliki jadwal latihan tidak dapat dihapus. Arsipkan saja agar riwayatnya tetap tersimpan.');
        }

        $nama = $periode->nama_periode;
        $periode->delete();

        return redirect()->back()->with('success', 'Periode "' . $nama . '" dihapus.');
    }

    private function arsipkanYangBerjalan(?int $kecuali = null): void
    {
        PeriodeEvaluasi::where('status_periode', 'berjalan')
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))
            ->update(['status_periode' => 'selesai']);
    }

    private function aturanValidasi(): array
    {
        return [
            'nama_periode' => ['required', 'string', 'max:150'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'jumlah_sesi_wma' => ['required', 'integer', 'between:2,10'],
            'status_periode' => ['required', 'in:direncanakan,berjalan,selesai'],
        ];
    }
}
