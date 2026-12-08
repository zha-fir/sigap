<?php

namespace App\Http\Controllers\Kajur;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\Pengajuan;
use App\Models\RiwayatStatus;
use App\StatusPengajuan;

class DashboardController extends Controller
{
    public function index()
    {
        $totalPengajuan = Pengajuan::count();

        $jumlahMenungguTtd = Pengajuan::where('status', StatusPengajuan::MenungguTtd)->count();

        $jumlahSuratBaru = Notifikasi::where('user_id', auth()->id())
            ->whereNotNull('pengajuan_id')
            ->whereNull('read_at')
            ->count();

        $jumlahDisahkan = Pengajuan::sudahDitandatangani()->count();

        $jumlahDikembalikan = RiwayatStatus::where('status_dari', StatusPengajuan::MenungguTtd->value)
            ->where('status_ke', StatusPengajuan::Diproses->value)
            ->count();

        return view('kajur.dashboard', compact(
            'totalPengajuan',
            'jumlahMenungguTtd',
            'jumlahSuratBaru',
            'jumlahDisahkan',
            'jumlahDikembalikan'
        ));
    }
}
