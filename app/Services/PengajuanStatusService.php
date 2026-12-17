<?php

namespace App\Services;

use App\RoleUser;
use App\StatusPengajuan;
use App\Models\Pengajuan;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Models\Notifikasi;
use Illuminate\Support\Facades\DB;

class PengajuanStatusService
{
    private const ALUR = [
        'draft'          => ['diajukan'],
        'diajukan'       => ['diproses', 'perlu_revisi', 'ditolak'],
        'diproses'       => ['perlu_revisi', 'ditolak', 'menunggu_ttd'],
        'perlu_revisi'   => ['sudah_diperbaiki'],
        'sudah_diperbaiki' => ['diproses', 'perlu_revisi', 'ditolak'],
        'menunggu_ttd'   => ['ditandatangani', 'diproses'],
        'ditandatangani' => ['siap_diambil'],
        'siap_diambil'   => ['selesai'],
    ];

    public function ubah(
        Pengajuan $pengajuan,
        StatusPengajuan $statusBaru,
        ?User $user = null,
        ?string $catatan = null
    ): Pengajuan {
        $statusLama = $pengajuan->status;

        $diizinkan = self::ALUR[$statusLama->value] ?? [];

        if (!in_array($statusBaru->value, $diizinkan, true)) {
            throw new \InvalidArgumentException(
                "Status tidak boleh berpindah dari {$statusLama->value} ke {$statusBaru->value}."
            );
        }

        DB::transaction(function () use (
            $pengajuan,
            $statusLama,
            $statusBaru,
            $user,
            $catatan
        ) {
            $pengajuan->update([
                'status' => $statusBaru,
            ]);

            RiwayatStatus::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari'  => $statusLama->value,
                'status_ke'    => $statusBaru->value,
                'user_id'      => $user?->id,
                'catatan'      => $catatan,
            ]);

            // Buat notifikasi ketika surat masuk ke Kajur
            if ($statusBaru === StatusPengajuan::MenungguTtd) {
                $kajurs = User::where(
                    'role',
                    RoleUser::Kajur->value
                )->get();

                foreach ($kajurs as $kajur) {

                    // Tutup notifikasi lama untuk pengajuan yang sama
                    Notifikasi::where('user_id', $kajur->id)
                        ->where('pengajuan_id', $pengajuan->id)
                        ->whereNull('read_at')
                        ->update(['read_at' => now()]);

                    // Buat notifikasi baru
                    Notifikasi::create([
                        'user_id' => $kajur->id,
                        'pengajuan_id' => $pengajuan->id,
                        'judul' => 'Surat Baru untuk Ditandatangani',
                        'pesan' => 'Surat dengan kode tiket '
                            . $pengajuan->kode_tiket
                            . ' menunggu tanda tangan Kajur.',
                        'url' => route(
                            'kajur.surat.show',
                            $pengajuan->id
                        ),
                    ]);
                }
            }
        });

        return $pengajuan;
    }
}