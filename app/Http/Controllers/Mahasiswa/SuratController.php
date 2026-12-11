<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Services\PengajuanStatusService;
use App\Services\SuratRenderer;
use App\StatusPengajuan;
use Illuminate\Support\Facades\DB;

class SuratController extends Controller
{
    public function cetak(
        Pengajuan $pengajuan,
        SuratRenderer $renderer
    ) {
        $mahasiswa = auth()->user()->mahasiswa;

        abort_if(
            !$mahasiswa ||
            (int) $pengajuan->mahasiswa_id !== (int) $mahasiswa->id,
            403
        );

        abort_unless(
            $pengajuan->status === StatusPengajuan::Selesai,
            403
        );

        $this->pastikanSuratSah($pengajuan);

        return view('surat.cetak', [
            'pengajuan' => $pengajuan,
            'isiSurat' => $renderer->render($pengajuan),
        ]);
    }

    public function ambil(
        Pengajuan $pengajuan,
        SuratRenderer $renderer,
        PengajuanStatusService $statusService
    ) {
        $mahasiswa = auth()->user()->mahasiswa;

        abort_if(!$mahasiswa, 403);

        $hasil = DB::transaction(function () use (
            $pengajuan,
            $mahasiswa,
            $renderer,
            $statusService
        ) {
            $data = Pengajuan::query()
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                (int) $data->mahasiswa_id !== (int) $mahasiswa->id,
                403
            );

            abort_unless(in_array($data->status, [
                StatusPengajuan::SiapDiambil,
                StatusPengajuan::Selesai,
            ], true), 403);

            $this->pastikanSuratSah($data);

            $isiSurat = $renderer->render($data);

            if ($data->status === StatusPengajuan::SiapDiambil) {
                $statusService->ubah(
                    $data,
                    StatusPengajuan::Selesai,
                    auth()->user(),
                    'Mahasiswa telah mengakses surat melalui tombol Cetak Surat. Surat dinyatakan sudah diambil secara digital.'
                );
            }

            return [
                'pengajuan' => $data,
                'isiSurat' => $isiSurat,
            ];
        });

        return view('surat.cetak', $hasil);
    }

    private function pastikanSuratSah(Pengajuan $pengajuan): void
    {
        $pengajuan->loadMissing('surat');

        abort_unless($pengajuan->surat, 404);

        abort_unless(in_array(
            $pengajuan->surat->status_ttd,
            ['sudah', 'ditandatangani'],
            true
        ), 409);
    }
}
