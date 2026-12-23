<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\RiwayatStatus;
use App\StatusPengajuan;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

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

    public static function labelTindakan(StatusPengajuan $status): string
    {
        return match ($status) {
            StatusPengajuan::PerluRevisi => 'Perbaiki pengajuan',
            StatusPengajuan::SiapDiambil => 'Ambil surat di loket',
            StatusPengajuan::Ditolak => 'Lihat alasan penolakan',
            StatusPengajuan::Diproses => 'Menunggu verifikasi operator',
            StatusPengajuan::MenungguTtd => 'Menunggu tanda tangan kajur',
            StatusPengajuan::Ditandatangani => 'Menunggu diproses operator',
            StatusPengajuan::Selesai => 'Pengajuan selesai',
            default => 'Status diperbarui',
        };
    }

    /**
     * Kejadian belum dilihat untuk pratinjau lonceng header mahasiswa.
     * Hanya membaca data riwayat status dan sesi penanda dilihat.
     */
    public static function pratinjau(int $batas = 5): Collection
    {
        if (! auth()->user()?->mahasiswa) {
            return collect();
        }

        $dilihat = (array) session(self::KUNCI, []);
        $daftarStatus = self::daftarStatus();
        $urutan = [
            StatusPengajuan::PerluRevisi->value => 0,
            StatusPengajuan::SiapDiambil->value => 1,
            StatusPengajuan::Ditolak->value => 2,
        ];

        $case = 'CASE status_ke';
        foreach ($daftarStatus as $status) {
            $case .= " WHEN '" . $status->value . "' THEN " . ($urutan[$status->value] ?? 3);
        }
        $case .= ' ELSE 4 END';

        return self::query()
            ->with('pengajuan.jenisSurat')
            ->whereIn('status_ke', array_map(fn ($s) => $s->value, $daftarStatus))
            ->where(function ($q) use ($daftarStatus, $dilihat) {
                foreach ($daftarStatus as $status) {
                    $q->orWhere(function ($sub) use ($status, $dilihat) {
                        $sub->where('status_ke', $status->value)
                            ->when(
                                $dilihat[$status->value] ?? null,
                                fn ($qq, $waktu) => $qq->where('created_at', '>', $waktu)
                            );
                    });
                }
            })
            ->orderByRaw($case)
            ->latest('created_at')
            ->latest('id')
            ->take($batas)
            ->get();
    }

    public function index(Request $request)
    {
        abort_if(! auth()->user()->mahasiswa, 403);

        $statusAktif = StatusPengajuan::tryFrom((string) $request->query('status'));
        if ($statusAktif && ! in_array($statusAktif, self::daftarStatus(), true)) {
            $statusAktif = null;
        }

        $dilihat = (array) session(self::KUNCI, []);
        $dilihatSebelum = $dilihat;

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
            'dilihatSebelum' => $dilihatSebelum,
        ]);
    }
}