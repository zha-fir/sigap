<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\LayananHarian;
use App\Models\Pengaturan;
use Carbon\Carbon;

class HariLayananService
{
    /**
     * Apakah tanggal tersebut hari layanan?
     * Hari layanan: Senin-Jumat, bukan hari libur, bukan hari izin operator.
     */
    public function adalahHariLayanan(Carbon $tanggal): bool
    {
        if ($tanggal->isWeekend()) {
            return false;
        }

        if (HariLibur::whereDate('tanggal', $tanggal)->exists()) {
            return false;
        }

        if ($this->operatorIzinPada($tanggal)) {
            return false;
        }

        return true;
    }

    /**
     * Hari layanan berikutnya setelah tanggal yang diberikan.
     * Jika $termasukHariIni true dan tanggal itu sendiri hari layanan,
     * tanggal itu yang dikembalikan.
     */
    public function hariLayananBerikutnya(Carbon $dari, bool $termasukHariIni = false): Carbon
    {
        $tanggal = $dari->copy()->startOfDay();

        if (! $termasukHariIni) {
            $tanggal->addDay();
        }

        // Batas pengaman agar tidak berputar selamanya
        for ($i = 0; $i < 366; $i++) {
            if ($this->adalahHariLayanan($tanggal)) {
                return $tanggal;
            }
            $tanggal->addDay();
        }

        return $tanggal;
    }

    /**
     * Tanggal antrian untuk pengajuan yang dikirim pada waktu tertentu.
     * Dikirim pada hari layanan sebelum jam kerja selesai: antrian hari itu.
     * Selain itu: antrian hari layanan berikutnya.
     */
    public function tanggalAntrianUntuk(Carbon $waktuKirim): Carbon
    {
        [, $jamSelesai] = $this->jamKerja();

        if ($this->adalahHariLayanan($waktuKirim)
            && $waktuKirim->format('H:i') < $jamSelesai) {
            return $waktuKirim->copy()->startOfDay();
        }

        return $this->hariLayananBerikutnya($waktuKirim);
    }

    /**
     * Apakah sekarang masih jam kerja pada hari layanan?
     */
    public function masihJamKerja(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();
        [$jamMulai, $jamSelesai] = $this->jamKerja();

        return $this->adalahHariLayanan($sekarang)
            && $sekarang->format('H:i') >= $jamMulai
            && $sekarang->format('H:i') < $jamSelesai;
    }

    /**
     * Data layanan harian operator pada tanggal tertentu, jika ada.
     */
    public function layananPada(Carbon $tanggal): ?LayananHarian
    {
        return LayananHarian::whereDate('tanggal', $tanggal)->first();
    }

    /**
     * Jam kerja dari pengaturan admin: [mulai, selesai] format H:i.
     */
    public function jamKerja(): array
    {
        return [
            Pengaturan::ambil('jam_kerja_mulai', '08:00'),
            Pengaturan::ambil('jam_kerja_selesai', '15:00'),
        ];
    }

    /**
     * Apakah operator izin pada tanggal tersebut?
     * Izin dicatat sebagai satu baris layanan_harians berstatus izin,
     * berlaku dari kolom tanggal sampai kolom izin_sampai.
     */
    private function operatorIzinPada(Carbon $tanggal): bool
    {
        return LayananHarian::where('status_kehadiran', 'izin')
            ->whereDate('tanggal', '<=', $tanggal)
            ->where(function ($query) use ($tanggal) {
                $query->whereDate('izin_sampai', '>=', $tanggal)
                    ->orWhere(function ($query) use ($tanggal) {
                        $query->whereNull('izin_sampai')
                            ->whereDate('tanggal', $tanggal);
                    });
            })
            ->exists();
    }
}