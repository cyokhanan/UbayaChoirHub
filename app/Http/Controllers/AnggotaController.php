<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\JenisSuara;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AnggotaController extends Controller
{
    public function index(Request $request): Response
    {
        $suara = $request->query('suara');       // singkatan S/A/T/B atau 'belum'
        $status = $request->query('status');     // aktif | nonaktif
        $cari = trim((string) $request->query('cari', ''));

        $jenisSuaraList = JenisSuara::orderBy('id')->get();

        $anggota = User::query()
            ->where('role', 'anggota')
            ->with('anggota.jenisSuara')
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$cari}%")
                ->orWhere('email', 'like', "%{$cari}%")
                ->orWhereHas('anggota', fn ($a) => $a->where('nrp', 'like', "%{$cari}%"))))
            ->when($suara === 'belum', fn ($q) => $q->doesntHave('anggota'))
            ->when($suara && $suara !== 'belum', fn ($q) => $q->whereHas(
                'anggota.jenisSuara',
                fn ($j) => $j->where('singkatan', $suara)
            ))
            ->when(in_array($status, ['aktif', 'nonaktif'], true), fn ($q) => $q->whereHas(
                'anggota',
                fn ($a) => $a->where('status_aktif', $status)
            ))
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn ($u) => [
                'user_id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'anggota' => $u->anggota ? [
                    'id' => $u->anggota->id,
                    'nrp' => $u->anggota->nrp,
                    'angkatan' => (int) $u->anggota->angkatan,
                    'jenis_suara_id' => $u->anggota->jenis_suara_id,
                    'singkatan' => $u->anggota->jenisSuara?->singkatan,
                    'nama_suara' => $u->anggota->jenisSuara?->nama_suara,
                    'status_aktif' => $u->anggota->status_aktif,
                ] : null,
            ]);

        // Rekap jumlah anggota aktif per jenis suara (tanpa filter)
        $rekap = $jenisSuaraList->map(fn ($js) => [
            'singkatan' => $js->singkatan,
            'nama_suara' => $js->nama_suara,
            'aktif' => Anggota::where('jenis_suara_id', $js->id)->where('status_aktif', 'aktif')->count(),
            'nonaktif' => Anggota::where('jenis_suara_id', $js->id)->where('status_aktif', 'nonaktif')->count(),
        ]);

        return Inertia::render('Anggota/Index', [
            'anggotaList' => $anggota,
            'jenisSuaraList' => $jenisSuaraList,
            'rekap' => $rekap,
            'belumLengkap' => User::where('role', 'anggota')->doesntHave('anggota')->count(),
            'filters' => ['suara' => $suara, 'status' => $status, 'cari' => $cari],
        ]);
    }

    /** Simpan/lengkapi data keanggotaan: jenis suara, NRP, angkatan, dan status aktif. */
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'anggota', 404);
        $anggotaId = $user->anggota?->id;

        $validated = $request->validate([
            'jenis_suara_id' => ['required', 'exists:jenis_suara,id'],
            'nrp' => ['required', 'string', 'max:15', Rule::unique('anggota', 'nrp')->ignore($anggotaId)],
            'angkatan' => ['required', 'integer', 'between:1990,2100'],
            'status_aktif' => ['required', 'in:aktif,nonaktif'],
        ], ['nrp.unique' => 'NRP :input sudah dipakai anggota lain.']);

        Anggota::updateOrCreate(['user_id' => $user->id], $validated);

        return redirect()->back()->with('success', "Data {$user->name} berhasil disimpan.");
    }

    /** Ubah cepat status aktif/nonaktif. */
    public function status(User $user): RedirectResponse
    {
        $anggota = $user->anggota;
        if (! $anggota) {
            return redirect()->back()->with('error', "Lengkapi data keanggotaan {$user->name} terlebih dahulu.");
        }
        $anggota->update(['status_aktif' => $anggota->status_aktif === 'aktif' ? 'nonaktif' : 'aktif']);

        return redirect()->back()->with('success', "{$user->name} sekarang {$anggota->status_aktif}.");
    }
}
