<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\StatusPengajuan;

class DashboardController extends Controller
{
    public function index()
    {
        $statistik = [
            [
                'nama' => 'Perlu Verifikasi',
                'jumlah' => Pengajuan::where(
                    'status',
                    StatusPengajuan::Diajukan->value
                )->count(),
                'ikon' => 'inbox',
                'warna' => 'primary',
                'url' => route('operator.pengajuan.index', [
                    'status' => StatusPengajuan::Diajukan->value
                ])
            ],
            [
                'nama' => 'Buat / Perbaiki Surat',
                'jumlah' => Pengajuan::where(
                    'status',
                    StatusPengajuan::Diproses->value
                )->count(),
                'ikon' => 'file-earmark-text',
                'warna' => 'info',
                'url' => route('operator.surat.buat')
            ],
            [
                'nama' => 'Menunggu Kajur',
                'jumlah' => Pengajuan::where(
                    'status',
                    StatusPengajuan::MenungguTtd->value
                )->count(),
                'ikon' => 'clock',
                'warna' => 'warning',
                'url' => route('operator.pengajuan.index', [
                    'status' => StatusPengajuan::MenungguTtd->value
                ])
            ],
            [
                'nama' => 'Periksa Hasil TTD',
                'jumlah' => Pengajuan::where(
                    'status',
                    StatusPengajuan::Ditandatangani->value
                )->count(),
                'ikon' => 'file-check',
                'warna' => 'success',
                'url' => route('operator.surat.index', [
                    'status' => StatusPengajuan::Ditandatangani->value
                ])
            ]
        ];

        $prioritas = Pengajuan::with([
            'mahasiswa.user',
            'jenisSurat'
        ])
            ->whereIn('status', [
                StatusPengajuan::Diajukan->value,
                StatusPengajuan::Diproses->value,
                StatusPengajuan::Ditandatangani->value,
                StatusPengajuan::SiapDiambil->value
            ])
            ->orderByRaw("
                CASE status
                    WHEN 'diajukan' THEN 1
                    WHEN 'ditandatangani' THEN 2
                    WHEN 'diproses' THEN 3
                    ELSE 4
                END
            ")
            ->orderBy('id')
            ->limit(8)
            ->get();

        return view('operator.dashboard', compact(
            'statistik',
            'prioritas'
        ));
    }
}
