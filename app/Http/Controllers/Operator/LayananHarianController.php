<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\LayananHarian;
use App\Services\LayananHarianOperatorService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LayananHarianController extends Controller
{
    public function index(LayananHarianOperatorService $layanan)
    {
        $ringkasanLayanan = $layanan->ringkasanHariIni();
        $riwayatLayanan = LayananHarian::latest('tanggal')->limit(14)->get();

        return view('operator.layanan.index', compact(
            'ringkasanLayanan',
            'riwayatLayanan'
        ));
    }
    public function updateKuota(Request $request, LayananHarianOperatorService $layanan)
    {
        $validated = $request->validate([
            'kuota' => ['required', 'integer', 'min:0', 'max:500'],
        ]);

        $dibuka = $layanan->simpanKuotaDanBukaAntrian(auth()->user(), (int) $validated['kuota'], true);

        return back()->with(
            'success',
            (int) $validated['kuota'] === 0
                ? 'Kuota layanan hari ini ditutup. Pengajuan yang sudah dibuka tetap bisa diproses.'
                : ($dibuka > 0
                    ? "Kuota diperbarui menjadi {$validated['kuota']} dan {$dibuka} pengajuan dibuka untuk diproses."
                    : "Kuota layanan hari ini diperbarui menjadi {$validated['kuota']}.")
        );
    }

    public function bukaAntrian(LayananHarianOperatorService $layanan)
    {
        $dibuka = $layanan->bukaAntrianSekarang(auth()->user());

        return back()->with(
            'success',
            $dibuka > 0
                ? "{$dibuka} pengajuan dibuka dalam antrian hari ini."
                : 'Tidak ada pengajuan baru yang perlu dibuka atau kuota hari ini sudah terpakai semua.'
        );
    }

    public function updateKehadiran(Request $request, LayananHarianOperatorService $layanan)
    {
        $validated = $request->validate([
            'status_kehadiran' => ['required', Rule::in(['hadir', 'izin'])],
            'izin_sampai' => ['nullable', 'required_if:status_kehadiran,izin', 'date'],
            'catatan_izin' => ['nullable', 'required_if:status_kehadiran,izin', 'string', 'max:500'],
        ], [
            'izin_sampai.required_if' => 'Tanggal selesai izin wajib diisi saat status Izin.',
            'catatan_izin.required_if' => 'Catatan izin wajib diisi saat status Izin.',
        ]);

        $layanan->simpanKehadiran(auth()->user(), $validated);

        return back()->with(
            'success',
            $validated['status_kehadiran'] === 'izin'
                ? 'Status izin Operator berhasil disimpan. Layanan hari izin ditutup.'
                : 'Status kehadiran Operator diperbarui menjadi Hadir.'
        );
    }
}