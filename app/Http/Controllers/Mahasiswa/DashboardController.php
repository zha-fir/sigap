<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Mahasiswa\Concerns\MenyediakanInfoLayanan;
use App\Models\Pengajuan;
use App\StatusPengajuan;

class DashboardController extends Controller
{
    use MenyediakanInfoLayanan;

    public function index()
    {
        $mahasiswa = auth()->user()->mahasiswa;
        abort_if(! $mahasiswa, 403);

        $jumlah = Pengajuan::toBase()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusKartu = [
            StatusPengajuan::Diajukan,
            StatusPengajuan::PerluRevisi,
            StatusPengajuan::SudahDiperbaiki,
            StatusPengajuan::SiapDiambil,
        ];

        $ringkasan = collect($statusKartu)->map(fn ($s) => [
            'status' => $s,
            'total' => (int) ($jumlah[$s->value] ?? 0),
        ]);

        $terbaru = Pengajuan::with(['jenisSurat', 'data'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->latest()
            ->take(5)
            ->get();

        return view('mahasiswa.dashboard', [
            'mahasiswa' => $mahasiswa,
            'totalPengajuan' => (int) $jumlah->sum(),
            'ringkasan' => $ringkasan,
            'terbaru' => $terbaru,
            'infoLayanan' => $this->ambilInfoLayanan(),
        ]);
    }
}