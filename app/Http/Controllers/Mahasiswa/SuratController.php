<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Services\SuratRenderer;
use App\StatusPengajuan;

class SuratController extends Controller
{
    public function cetak(Pengajuan $pengajuan, SuratRenderer $renderer)
    {
        $mahasiswa = auth()->user()->mahasiswa;

        // Hanya pemilik pengajuan
        abort_if(! $mahasiswa || (int) $pengajuan->mahasiswa_id !== (int) $mahasiswa->id, 403);

        // Hanya setelah surat ditandatangani
        abort_unless(in_array($pengajuan->status, [
            StatusPengajuan::Ditandatangani,
            StatusPengajuan::SiapDiambil,
            StatusPengajuan::Selesai,
        ], true), 403);

        // Surat harus ada dan benar-benar sudah ditandatangani Kajur
        abort_unless($pengajuan->surat, 404);
        abort_unless(in_array($pengajuan->surat->status_ttd, ['sudah', 'ditandatangani'], true), 409);
        return view('surat.cetak', [
            'pengajuan' => $pengajuan,
            'isiSurat' => $renderer->render($pengajuan),
        ]);
    }
}