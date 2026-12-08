<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\RiwayatStatus;
use App\StatusPengajuan;

class NotifikasiController extends Controller
{
    private const KUNCI = 'notifikasi_dilihat_at';

    private static function query()
    {
        $mahasiswa = auth()->user()->mahasiswa;

        return RiwayatStatus::query()
            ->whereHas('pengajuan', fn ($q) => $q->where('mahasiswa_id', $mahasiswa?->id))
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', auth()->id()))
            ->where('status_ke', '!=', StatusPengajuan::Draft->value);
    }

    public static function ringkasan(): array
    {
        if (! auth()->user()->mahasiswa) {
            return ['jumlah' => 0, 'warna' => 'secondary'];
        }

        $dilihat = session(self::KUNCI);
        $belum = self::query()->when($dilihat, fn ($q) => $q->where('created_at', '>', $dilihat));

        $terbaru = (clone $belum)->latest('created_at')->latest('id')->first();

        return [
            'jumlah' => (clone $belum)->count(),
            'warna' => StatusPengajuan::tryFrom($terbaru?->status_ke ?? '')?->badge() ?? 'secondary',
        ];
    }

    public function index()
    {
        abort_if(! auth()->user()->mahasiswa, 403);

        $dilihat = session(self::KUNCI);

        $notifikasis = self::query()
            ->with('pengajuan.jenisSurat')
            ->latest('created_at')
            ->latest('id')
            ->take(30)
            ->get();

        
        session([self::KUNCI => now()->toDateTimeString()]);

        return view('mahasiswa.notifikasi.index', compact('notifikasis', 'dilihat'));
    }
}