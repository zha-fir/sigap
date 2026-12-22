<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\LayananHarian;
use App\Models\Pengajuan;
use App\Models\Pengaturan;
use App\Models\User;
use App\StatusPengajuan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LayananHarianOperatorService
{
    public const ZONA_WAKTU = 'Asia/Makassar';

    public function sekarang(): CarbonImmutable
    {
        return CarbonImmutable::now(self::ZONA_WAKTU);
    }

    public function jamMulai(): string
    {
        return (string) Pengaturan::ambil('jam_kerja_mulai', '08:00');
    }

    public function jamSelesai(): string
    {
        return (string) Pengaturan::ambil('jam_kerja_selesai', '15:00');
    }

    public function kuotaDefault(): int
    {
        return max(0, (int) Pengaturan::ambil('kuota_default_harian', 10));
    }

    // Pastikan layanan hari ini ada. Pada hari kerja yang belum diatur
    // operator, kuota default berlaku otomatis dan antrian dibuka pada
    // jam kerja. Baris yang sudah ada (pengaturan manual operator,
    // termasuk kuota 0 karena ditutup) tidak pernah ditimpa.
    public function pastikanLayananHariIni(): ?LayananHarian
    {
        $sekarang = $this->sekarang();
        $hariIni = $sekarang->startOfDay();

        if ($hariIni->isWeekend() || $this->adalahHariLibur($hariIni)) {
            return $this->layananPada($hariIni);
        }

        return DB::transaction(function () use ($sekarang, $hariIni) {
            $layanan = LayananHarian::whereDate('tanggal', $hariIni->toDateString())
                ->lockForUpdate()
                ->first();

            if ($layanan && $layanan->status_kehadiran === 'izin') {
                return $layanan;
            }

            if (! $layanan) {
                $layanan = LayananHarian::create([
                    'tanggal' => $hariIni->toDateString(),
                    'kuota' => $this->kuotaDefault(),
                    'status_kehadiran' => 'hadir',
                    'operator_id' => null, // penanda: dari kuota default
                ]);
            }

            $jamSekarang = $sekarang->format('H:i');
            $dalamJamKerja = $jamSekarang >= $this->jamMulai()
                && $jamSekarang <= $this->jamSelesai();

            if ($dalamJamKerja && $layanan->kuota > 0 && ! $layanan->dibuka_at) {
                $layanan->update(['dibuka_at' => $sekarang->utc()]);
                $this->bukaGelombangBerikutnya($layanan, $sekarang);
            }

            return $layanan->fresh();
        });
    }

    public function adalahHariLibur(CarbonImmutable $tanggal): bool
    {
        return HariLibur::whereDate('tanggal', $tanggal->toDateString())->exists();
    }

    public function layananPada(CarbonImmutable $tanggal): ?LayananHarian
    {
        return LayananHarian::whereDate('tanggal', $tanggal->toDateString())->first();
    }

    public function adalahHariLayanan(CarbonImmutable $tanggal): bool
    {
        if ($tanggal->isWeekend() || $this->adalahHariLibur($tanggal)) {
            return false;
        }

        $layanan = $this->layananPada($tanggal);

        return ! ($layanan && $layanan->status_kehadiran === 'izin');
    }

    public function hariLayananBerikutnya(CarbonImmutable $mulaiDari): CarbonImmutable
    {
        $kandidat = $mulaiDari->startOfDay();

        for ($i = 0; $i < 90; $i++) {
            if ($this->adalahHariLayanan($kandidat)) {
                return $kandidat;
            }
            $kandidat = $kandidat->addDay();
        }

        return $kandidat;
    }

    public function ringkasanHariIni(?CarbonImmutable $waktu = null): array
    {

        $this->pastikanLayananHariIni();

        $sekarang = ($waktu ?? $this->sekarang())->timezone(self::ZONA_WAKTU);
        $hariIni = $sekarang->startOfDay();
        $awalUtc = $hariIni->utc();
        $akhirUtc = $hariIni->endOfDay()->utc();

        $layanan = $this->layananPada($hariIni);
        $akhirPekan = $hariIni->isWeekend();
        $hariLibur = $this->adalahHariLibur($hariIni);
        $izin = $layanan && $layanan->status_kehadiran === 'izin';

        $kuota = $izin || $akhirPekan || $hariLibur
            ? 0
            : (int) ($layanan?->kuota ?? 0);

        $sudahDibuka = Pengajuan::whereBetween('dibuka_at', [$awalUtc, $akhirUtc])->count();

        $sisaKuota = max(0, $kuota - $sudahDibuka);

        $menungguDibuka = Pengajuan::whereIn('status', [
            StatusPengajuan::Diajukan->value,
            StatusPengajuan::SudahDiperbaiki->value,
        ])->whereNull('dibuka_at')->count();

        $sisaKemarin = Pengajuan::whereIn('status', [
            StatusPengajuan::Diajukan->value,
            StatusPengajuan::SudahDiperbaiki->value,
        ])
            ->where(function ($q) use ($awalUtc, $hariIni) {
                $q->where(function ($sub) use ($awalUtc) {
                    $sub->whereNotNull('dibuka_at')
                        ->where('dibuka_at', '<', $awalUtc);
                })->orWhere(function ($sub) use ($hariIni) {
                    $sub->whereNotNull('antrian_tanggal')
                        ->whereDate('antrian_tanggal', '<', $hariIni->toDateString());
                });
            })
            ->count();

        $belumSelesaiHariIni = Pengajuan::whereIn('status', [
            StatusPengajuan::Diajukan->value,
            StatusPengajuan::SudahDiperbaiki->value,
        ])
            ->whereBetween('dibuka_at', [$awalUtc, $akhirUtc])
            ->count();

        $jamMulai = $this->jamMulai();
        $jamSelesai = $this->jamSelesai();
        $jamSekarang = $sekarang->format('H:i');
        $dalamJamKerja = $jamSekarang >= $jamMulai && $jamSekarang <= $jamSelesai;
        $melewatiJamKerja = $jamSekarang > $jamSelesai;
        $hariBerikutnya = $this->hariLayananBerikutnya($hariIni->addDay());

        $catatanPergeseran = null;
        if ($izin) {
            $catatanPergeseran = 'Operator sedang izin. Antrean bergeser ke '
                . $hariBerikutnya->locale('id')->translatedFormat('l, d F Y') . '.';
        } elseif ($akhirPekan || $hariLibur) {
            $catatanPergeseran = 'Hari ini bukan hari layanan. Antrean diproses pada '
                . $hariBerikutnya->locale('id')->translatedFormat('l, d F Y') . '.';
        } elseif ($melewatiJamKerja && ($belumSelesaiHariIni > 0 || $menungguDibuka > 0)) {
            $catatanPergeseran = "Jam layanan hari ini telah berakhir ({$jamSelesai} WITA). Pengajuan yang belum selesai akan diprioritaskan pada "
                . $hariBerikutnya->locale('id')->translatedFormat('l, d F Y') . '.';
        }

        $jumlahHariIzin = ($izin && $layanan?->izin_sampai)
            ? (int) $hariIni->diffInDays($layanan->izin_sampai->startOfDay()) + 1
            : 0;

        return [
            'tanggal' => $hariIni,
            'layanan' => $layanan,
            'kuota' => $kuota,
            'sudah_dibuka' => $sudahDibuka,
            'sisa_kuota' => $sisaKuota,
            'menunggu_dibuka' => $menungguDibuka,
            'sisa_kemarin' => $sisaKemarin,
            'belum_selesai_hari_ini' => $belumSelesaiHariIni,
            'gelombang_selesai' => $sudahDibuka > 0 && $belumSelesaiHariIni === 0,
            'status_kehadiran' => $izin ? 'izin' : 'hadir',
            'catatan_izin' => $layanan?->catatan_izin,
            'izin_sampai' => $layanan?->izin_sampai,
            'jumlah_hari_izin' => $jumlahHariIzin,
            'akhir_pekan' => $akhirPekan,
            'hari_libur' => $hariLibur,
            'bisa_buka_antrian' => ! $akhirPekan && ! $hariLibur && ! $izin,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'dalam_jam_kerja' => $dalamJamKerja,
            'melewati_jam_kerja' => $melewatiJamKerja,
            'catatan_pergeseran' => $catatanPergeseran,
            'hari_berikutnya' => $hariBerikutnya,
            'kuota_default' => $this->kuotaDefault(),
            'kuota_dari_default' => $layanan !== null && $layanan->operator_id === null && ! $izin,
        ];
    }

    public function simpanKuotaDanBukaAntrian(User $operator, int $kuotaBaru, bool $bukaAntrian = true): int
    {
        $sekarang = $this->sekarang();
        $hariIni = $sekarang->startOfDay();
        $awalUtc = $hariIni->utc();
        $akhirUtc = $hariIni->endOfDay()->utc();

        if ($hariIni->isWeekend() || $this->adalahHariLibur($hariIni)) {
            throw ValidationException::withMessages([
                'kuota' => 'Hari ini bukan hari layanan aktif (akhir pekan atau hari libur).',
            ]);
        }

        return DB::transaction(function () use ($operator, $kuotaBaru, $bukaAntrian, $sekarang, $hariIni, $awalUtc, $akhirUtc) {
            $layanan = LayananHarian::whereDate('tanggal', $hariIni->toDateString())
                ->lockForUpdate()
                ->first();

            if ($layanan && $layanan->status_kehadiran === 'izin') {
                throw ValidationException::withMessages([
                    'kuota' => 'Operator sedang berstatus izin hari ini. Ubah status ke Hadir terlebih dahulu.',
                ]);
            }

            $sudahDibuka = Pengajuan::whereBetween('dibuka_at', [$awalUtc, $akhirUtc])
                ->lockForUpdate()
                ->count();

            if ($kuotaBaru < $sudahDibuka) {
                throw ValidationException::withMessages([
                    'kuota' => "Kuota tidak boleh kurang dari jumlah pengajuan yang sudah dibuka hari ini ({$sudahDibuka}).",
                ]);
            }

            $atributLayanan = [
                'kuota' => $kuotaBaru,
                'status_kehadiran' => 'hadir',
                'catatan_izin' => null,
                'izin_sampai' => null,
                'dibuka_at' => $bukaAntrian ? ($layanan?->dibuka_at ?? $sekarang->utc()) : $layanan?->dibuka_at,
                'operator_id' => $operator->id,
            ];

            if ($layanan) {
                $layanan->update($atributLayanan);
            } else {
                $layanan = LayananHarian::create(['tanggal' => $hariIni->toDateString()] + $atributLayanan);
            }

            if (! $bukaAntrian) {
                return 0;
            }

            return $this->bukaGelombangBerikutnya($layanan, $sekarang);
        });
    }

    public function bukaAntrianSekarang(User $operator): int
    {
        $this->pastikanLayananHariIni();
        $sekarang = $this->sekarang();
        $hariIni = $sekarang->startOfDay();

        return DB::transaction(function () use ($operator, $sekarang, $hariIni) {
            $layanan = LayananHarian::whereDate('tanggal', $hariIni->toDateString())
                ->lockForUpdate()
                ->first();

            if (! $layanan || $layanan->kuota <= 0) {
                throw ValidationException::withMessages([
                    'kuota' => 'Atur kuota hari ini (> 0) terlebih dahulu sebelum membuka antrian.',
                ]);
            }

            if ($layanan->status_kehadiran === 'izin') {
                throw ValidationException::withMessages([
                    'kuota' => 'Status kehadiran hari ini sedang izin.',
                ]);
            }

            if (! $layanan->dibuka_at) {
                $layanan->update([
                    'dibuka_at' => $sekarang->utc(),
                    'operator_id' => $operator->id,
                ]);
            }

            return $this->bukaGelombangBerikutnya($layanan, $sekarang);
        });
    }

    public function bukaSatuPengajuan(User $operator, Pengajuan $pengajuan): void
    {
        $this->pastikanLayananHariIni();
        $sekarang = $this->sekarang();
        $hariIni = $sekarang->startOfDay();
        $awalUtc = $hariIni->utc();
        $akhirUtc = $hariIni->endOfDay()->utc();

        if ($hariIni->isWeekend() || $this->adalahHariLibur($hariIni)) {
            throw ValidationException::withMessages([
                'status' => 'Hari ini bukan hari layanan aktif.',
            ]);
        }

        DB::transaction(function () use ($operator, $pengajuan, $sekarang, $hariIni, $awalUtc, $akhirUtc) {
            $data = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

            if ($data->dibuka_at && $data->dibuka_at->gte($awalUtc)) {
                return;
            }

            $layanan = LayananHarian::whereDate('tanggal', $hariIni->toDateString())
                ->lockForUpdate()
                ->first();

            if (! $layanan || $layanan->status_kehadiran === 'izin' || $layanan->kuota <= 0) {
                throw ValidationException::withMessages([
                    'status' => 'Atur kuota layanan hari ini pada Dashboard Operator terlebih dahulu.',
                ]);
            }

            $sudahDibuka = Pengajuan::whereBetween('dibuka_at', [$awalUtc, $akhirUtc])
                ->lockForUpdate()
                ->count();

            if ($sudahDibuka >= $layanan->kuota) {
                throw ValidationException::withMessages([
                    'status' => 'Kuota antrian hari ini sudah penuh. Tambah kuota di Dashboard untuk membuka gelombang berikutnya.',
                ]);
            }

            if (! $layanan->dibuka_at) {
                $layanan->update([
                    'dibuka_at' => $sekarang->utc(),
                    'operator_id' => $operator->id,
                ]);
            }

            $data->update(['dibuka_at' => $sekarang->utc()]);
        });
    }

    public function simpanKehadiran(User $operator, array $input): void
    {
        $sekarang = $this->sekarang();
        $hariIni = $sekarang->startOfDay();

        DB::transaction(function () use ($operator, $input, $hariIni) {
            if ($input['status_kehadiran'] === 'hadir') {
                LayananHarian::whereDate('tanggal', '>=', $hariIni->toDateString())
                    ->where('status_kehadiran', 'izin')
                    ->update([
                        'status_kehadiran' => 'hadir',
                        'catatan_izin' => null,
                        'izin_sampai' => null,
                        'operator_id' => $operator->id,
                    ]);

                if (! LayananHarian::whereDate('tanggal', $hariIni->toDateString())->exists()) {
                    LayananHarian::create([
                        'tanggal' => $hariIni->toDateString(),
                        'kuota' => $this->kuotaDefault(),
                        'status_kehadiran' => 'hadir',
                        'operator_id' => $operator->id,
                    ]);
                }

                return;
            }

            $izinSampai = CarbonImmutable::parse($input['izin_sampai'], self::ZONA_WAKTU)->startOfDay();

            if ($izinSampai->lt($hariIni)) {
                throw ValidationException::withMessages([
                    'izin_sampai' => 'Tanggal selesai izin tidak boleh sebelum hari ini.',
                ]);
            }

            // Jika tanggal izin diperpendek, bersihkan sisa izin lama
            // setelah tanggal selesai yang baru.
            LayananHarian::whereDate('tanggal', '>', $izinSampai->toDateString())
                ->where('status_kehadiran', 'izin')
                ->update([
                    'status_kehadiran' => 'hadir',
                    'catatan_izin' => null,
                    'izin_sampai' => null,
                    'operator_id' => $operator->id,
                ]);

            $cursor = $hariIni;
            while ($cursor->lte($izinSampai)) {
                $tgl = $cursor->toDateString();
                $baris = LayananHarian::whereDate('tanggal', $tgl)->lockForUpdate()->first();
                $atribut = [
                    'kuota' => $this->kuotaDefault(),
                    'status_kehadiran' => 'izin',
                    'catatan_izin' => $input['catatan_izin'] ?? null,
                    'izin_sampai' => $izinSampai->toDateString(),
                    'operator_id' => $operator->id,
                ];

                if ($baris) {
                    $baris->update($atribut);
                } else {
                    LayananHarian::create(['tanggal' => $tgl] + $atribut);
                }

                $cursor = $cursor->addDay();
            }
        });
    }

    private function bukaGelombangBerikutnya(LayananHarian $layanan, CarbonImmutable $sekarang): int
    {
        $hariIni = $sekarang->startOfDay();
        $awalUtc = $hariIni->utc();
        $akhirUtc = $hariIni->endOfDay()->utc();

        $sudahDibuka = Pengajuan::whereBetween('dibuka_at', [$awalUtc, $akhirUtc])
            ->lockForUpdate()
            ->count();

        $slotTersisa = max(0, (int) $layanan->kuota - $sudahDibuka);

        if ($slotTersisa === 0) {
            return 0;
        }

        $awalIso = $awalUtc->toDateTimeString();
        $tanggalHariIni = $hariIni->toDateString();

        $kandidat = Pengajuan::query()
            ->whereIn('status', [
                StatusPengajuan::Diajukan->value,
                StatusPengajuan::SudahDiperbaiki->value,
            ])
            ->where(function ($q) use ($awalUtc) {
                $q->whereNull('dibuka_at')
                    ->orWhere('dibuka_at', '<', $awalUtc);
            })
            ->orderByRaw(
                'CASE WHEN (dibuka_at IS NOT NULL AND dibuka_at < ?) OR (antrian_tanggal IS NOT NULL AND antrian_tanggal < ?) THEN 1 ELSE 2 END',
                [$awalIso, $tanggalHariIni]
            )
            ->orderByRaw("CASE status WHEN 'sudah_diperbaiki' THEN 1 WHEN 'diajukan' THEN 2 ELSE 3 END")
            ->orderBy('diajukan_at')
            ->orderBy('id')
            ->limit($slotTersisa)
            ->lockForUpdate()
            ->get();

        foreach ($kandidat as $item) {
            $item->update(['dibuka_at' => $sekarang->utc()]);
        }

        return $kandidat->count();
    }
}