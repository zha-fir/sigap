<?php

namespace App\Http\Controllers\Mahasiswa\Concerns;

use App\Models\LayananHarian;
use App\Services\HariLayananService;
use App\Services\LayananHarianOperatorService;
use Carbon\Carbon;

trait MenyediakanInfoLayanan
{
    /**
     * Ringkasan layanan harian operator (kuota, kehadiran/izin, jam kerja, pergeseran antrian)
     * beserta target tanggal antrian jika mahasiswa mengirim pengajuan sekarang.
     */
    protected function ambilInfoLayanan(): array
    {
        $layananService = app(LayananHarianOperatorService::class);
        $hariService = app(HariLayananService::class);

        $ringkasan = $layananService->ringkasanHariIni();
        $hariIniWita = Carbon::instance($ringkasan['tanggal']->toDateTimeImmutable());

        // Fallback apabila izin multi-hari dicatat dalam satu baris (tanggal..izin_sampai)
        if ($ringkasan['status_kehadiran'] !== 'izin') {
            $izinAktif = LayananHarian::where('status_kehadiran', 'izin')
                ->whereDate('tanggal', '<=', $hariIniWita->toDateString())
                ->where(function ($q) use ($hariIniWita) {
                    $q->whereDate('izin_sampai', '>=', $hariIniWita->toDateString())
                        ->orWhere(function ($sub) use ($hariIniWita) {
                            $sub->whereNull('izin_sampai')
                                ->whereDate('tanggal', $hariIniWita->toDateString());
                        });
                })
                ->latest('tanggal')
                ->first();

            if ($izinAktif) {
                $hariBerikutnya = $hariService->hariLayananBerikutnya($hariIniWita);
                $izinSampai = $izinAktif->izin_sampai;
                $jumlahHariIzin = $izinSampai
                    ? (int) $hariIniWita->diffInDays($izinSampai->copy()->startOfDay()) + 1
                    : 1;

                $ringkasan['status_kehadiran'] = 'izin';
                $ringkasan['kuota'] = 0;
                $ringkasan['sisa_kuota'] = 0;
                $ringkasan['catatan_izin'] = $izinAktif->catatan_izin;
                $ringkasan['izin_sampai'] = $izinSampai;
                $ringkasan['jumlah_hari_izin'] = $jumlahHariIzin;
                $ringkasan['bisa_buka_antrian'] = false;
                $ringkasan['hari_berikutnya'] = $hariBerikutnya;
                $ringkasan['catatan_pergeseran'] = 'Operator sedang izin. Antrean bergeser ke '
                    . $hariBerikutnya->locale('id')->translatedFormat('l, d F Y') . '.';
            }
        }

        $waktuWita = Carbon::now(LayananHarianOperatorService::ZONA_WAKTU);
        $targetTanggalAntrian = $hariService->tanggalAntrianUntuk($waktuWita);

        $ringkasan['target_antrian_tanggal'] = $targetTanggalAntrian;
        $ringkasan['target_antrian_hari_ini'] = $targetTanggalAntrian->toDateString() === $hariIniWita->toDateString();
        $ringkasan['bisa_ajukan_baru'] = (int) ($ringkasan['sisa_kuota'] ?? 0) > 0;

        return $ringkasan;
    }
}
