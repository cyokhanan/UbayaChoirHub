<?php

namespace App\Http\Controllers;

use App\Models\AturanForwardChaining;
use App\Models\KriteriaPenilaian;
use App\Services\EvaluasiWmaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AturanForwardChainingController extends Controller
{
    public function __construct(private EvaluasiWmaService $wmaService)
    {
    }

    public function index(Request $request): Response
    {
        $kriteria = $request->query('kriteria');   // kode K01..K05
        $status = $request->query('status');       // aktif | nonaktif
        $cari = trim((string) $request->query('cari', ''));

        $aturanList = AturanForwardChaining::with('kriteriaPenilaian')
            ->withCount('detailRekomendasi')
            ->when($kriteria, fn ($q) => $q->whereHas('kriteriaPenilaian', fn ($k) => $k->where('kode_kriteria', $kriteria)))
            ->when($status === 'aktif', fn ($q) => $q->where('status_aktif', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('status_aktif', false))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('kode_rule', 'like', "%{$cari}%")
                ->orWhere('judul_rekomendasi', 'like', "%{$cari}%")
                ->orWhere('detail_latihan', 'like', "%{$cari}%")))
            ->orderBy('kode_rule')
            ->get();

        return Inertia::render('Aturan/Index', [
            'aturanList' => $aturanList,
            'kriteriaList' => KriteriaPenilaian::orderBy('kode_kriteria')->get(),
            'filters' => ['kriteria' => $kriteria, 'status' => $status, 'cari' => $cari],
            'saranKode' => $this->saranKode(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi(), $this->pesan());
        $validated['status_aktif'] = true;

        $aturan = AturanForwardChaining::create($validated);

        return redirect()->back()->with('success', "Aturan {$aturan->kode_rule} ditambahkan. Gunakan \"Terapkan ke Riwayat\" bila ingin diterapkan pada evaluasi lama.");
    }

    public function update(Request $request, AturanForwardChaining $aturan): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi($aturan) + [
            'status_aktif' => ['required', 'boolean'],
        ], $this->pesan());

        $aturan->update($validated);

        return redirect()->back()->with('success', "Aturan {$aturan->kode_rule} berhasil diperbarui.");
    }

    public function destroy(AturanForwardChaining $aturan): RedirectResponse
    {
        $terpakai = $aturan->detailRekomendasi()->count();
        if ($terpakai > 0) {
            return redirect()->back()->with('error', "Aturan {$aturan->kode_rule} sudah terpicu {$terpakai} kali dan tercatat di jejak inferensi. Nonaktifkan saja agar bukti audit tetap utuh.");
        }

        $kode = $aturan->kode_rule;
        $aturan->delete();

        return redirect()->back()->with('success', "Aturan {$kode} dihapus.");
    }

    /** Jalankan ulang inferensi Forward Chaining pada seluruh hasil WMA yang tersimpan. */
    public function terapkanUlang(): RedirectResponse
    {
        $jumlah = $this->wmaService->terapkanUlangAturan();

        return redirect()->back()->with('success', "Basis aturan terbaru telah diterapkan ulang pada {$jumlah} hasil WMA.");
    }

    private function aturanValidasi(?AturanForwardChaining $abaikan = null): array
    {
        return [
            'kode_rule' => ['required', 'string', 'max:15', Rule::unique('aturan_forward_chaining', 'kode_rule')->ignore($abaikan?->id)],
            'kriteria_penilaian_id' => ['required', 'exists:kriteria_penilaian,id'],
            'operator' => ['required', 'in:<,<='],
            'batas_skor' => ['required', 'numeric', 'between:0,100'],
            'kondisi_tren_wma' => ['required', 'in:naik,stabil,menurun,semua'],
            'judul_rekomendasi' => ['required', 'string', 'max:150'],
            'detail_latihan' => ['required', 'string', 'max:2000'],
        ];
    }

    private function pesan(): array
    {
        return ['kode_rule.unique' => 'Kode rule :input sudah digunakan.'];
    }

    private function saranKode(): string
    {
        $maks = AturanForwardChaining::pluck('kode_rule')
            ->map(fn ($k) => (int) preg_replace('/\D/', '', $k))
            ->max() ?? 0;

        return 'R' . str_pad((string) ($maks + 1), 2, '0', STR_PAD_LEFT);
    }
}
