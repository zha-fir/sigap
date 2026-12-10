<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\RiwayatStatus;
use App\StatusPengajuan;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    private const KUNCI = 'notifikasi_dilihat';

    public static function daftarStatus(): array
    {
        return [
            StatusPengajuan::Diproses,
            StatusPengajuan::PerluRevisi,
            StatusPengajuan::MenungguTtd,
            StatusPengajuan::Ditandatangani,
            StatusPengajuan::SiapDiambil,
            StatusPengajuan::Selesai,
            StatusPengajuan::Ditolak,
        ];
    }

    private static function query()
    {
        $mahasiswa = auth()->user()->mahasiswa;

        return RiwayatStatus::query()
            ->whereHas('pengajuan', fn ($q) => $q->where('mahasiswa_id', $mahasiswa?->id))
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', auth()->id()));
    }

    public static function ringkasan(): array
    {
        $hasil = ['total' => 0, 'per_status' => []];

        if (! auth()->user()->mahasiswa) {
            return $hasil;
        }

        $dilihat = (array) session(self::KUNCI, []);

        foreach (self::daftarStatus() as $status) {
            $jumlah = self::query()
                ->where('status_ke', $status->value)
                ->when($dilihat[$status->value] ?? null, fn ($q, $waktu) => $q->where('created_at', '>', $waktu))
                ->count();

            $hasil['per_status'][] = ['status' => $status, 'jumlah' => $jumlah];
            $hasil['total'] += $jumlah;
        }

        return $hasil;
    }

    public function index(Request $request)
    {
        abort_if(! auth()->user()->mahasiswa, 403);

        $statusAktif = StatusPengajuan::tryFrom((string) $request->query('status'));
        if ($statusAktif && ! in_array($statusAktif, self::daftarStatus(), true)) {
            $statusAktif = null;
        }

        $dilihat = (array) session(self::KUNCI, []);

        $notifikasis = self::query()
            ->with('pengajuan.jenisSurat')
            ->when(
                $statusAktif,
                fn ($q) => $q->where('status_ke', $statusAktif->value),
                fn ($q) => $q->whereIn('status_ke', array_map(fn ($s) => $s->value, self::daftarStatus()))
            )
            ->latest('created_at')
            ->latest('id')
            ->take(30)
            ->get();

        $batas = $statusAktif ? ($dilihat[$statusAktif->value] ?? null) : null;

        $sekarang = now()->toDateTimeString();
        if ($statusAktif) {
            $dilihat[$statusAktif->value] = $sekarang;
        } else {
            foreach (self::daftarStatus() as $s) {
                $dilihat[$s->value] = $sekarang;
            }
        }
        session([self::KUNCI => $dilihat]);

        return view('mahasiswa.notifikasi.index', [
            'notifikasis' => $notifikasis,
            'statusAktif' => $statusAktif,
            'dilihat' => $batas,
            'semuaDilihat' => ! $statusAktif,
        ]);
    }
}