<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Lampiran;
use App\Models\Pengajuan;
use App\Services\LayananHarianOperatorService;
use App\Services\PengajuanStatusService;
use App\StatusPengajuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VerifikasiController extends Controller
{
    public function index()
    {
        $pengajuans = Pengajuan::with([
            'mahasiswa.user',
            'jenisSurat'
        ])
            ->whereIn('status', [
                StatusPengajuan::Diajukan->value,
                StatusPengajuan::SudahDiperbaiki->value,
                StatusPengajuan::Diproses->value,
                StatusPengajuan::PerluRevisi->value
            ])
            ->latest('id')
            ->paginate(10);

        return view('operator.verifikasi', compact('pengajuans'));
    }

    public function show(Pengajuan $pengajuan, LayananHarianOperatorService $layanan)
    {
        abort_if(
            $pengajuan->status === StatusPengajuan::Draft,
            404
        );

        $pengajuan->load([
            'mahasiswa.user',
            'mahasiswa.programStudi',
            'jenisSurat',
            'templateSurat.fields',
            'data',
            'anggotas.programStudi',
            'lampirans',
            'riwayats.user'
        ]);

        $ringkasanLayanan = $layanan->ringkasanHariIni();
        $awalHariIniUtc = $ringkasanLayanan['tanggal']->utc();
        $sudahDibukaHariIni = $pengajuan->dibuka_at !== null
            && $pengajuan->dibuka_at->gte($awalHariIniUtc);

        return view('operator.detail', compact(
            'pengajuan',
            'ringkasanLayanan',
            'sudahDibukaHariIni'
        ));
    }

    public function buka(
        Pengajuan $pengajuan,
        LayananHarianOperatorService $layanan
    ) {
        if (! in_array($pengajuan->status, [
            StatusPengajuan::Diajukan,
            StatusPengajuan::SudahDiperbaiki,
        ], true)) {
            return back()->withErrors([
                'status' => 'Hanya pengajuan berstatus Diajukan atau Sudah Diperbaiki yang perlu dibuka.',
            ]);
        }

        $layanan->bukaSatuPengajuan(auth()->user(), $pengajuan);

        return back()->with('success', 'Pengajuan berhasil dibuka dalam antrian hari ini.');
    }

    public function terima(
        Pengajuan $pengajuan,
        PengajuanStatusService $service,
        LayananHarianOperatorService $layanan
    ) {
        $hariIni = $layanan->sekarang()->startOfDay();
        $awalHariIniUtc = $hariIni->utc();

        if (! $layanan->adalahHariLayanan($hariIni)) {
            throw ValidationException::withMessages([
                'status' => 'Hari ini bukan hari layanan aktif atau Operator sedang izin.',
            ]);
        }

        DB::transaction(function () use ($pengajuan, $service, $awalHariIniUtc) {
            $data = Pengajuan::whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($data->status, [
                StatusPengajuan::Diajukan,
                StatusPengajuan::SudahDiperbaiki,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan tidak dapat diterima.'
                ]);
            }

            if (! $data->dibuka_at || $data->dibuka_at->lt($awalHariIniUtc)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan belum dibuka dalam kuota antrian hari ini.'
                ]);
            }

            $data->data()->update([
                'perlu_revisi' => false,
                'catatan_revisi' => null,
            ]);

            $service->ubah(
                $data,
                StatusPengajuan::Diproses,
                auth()->user()
            );
        });

        return redirect()
            ->route('operator.pengajuan.surat.edit', $pengajuan->id)
            ->with(
                'success',
                'Pengajuan diterima. Silakan periksa surat dan kirim ke Kajur.'
            );
    }

    public function revisi(
        Request $request,
        Pengajuan $pengajuan,
        PengajuanStatusService $service,
        LayananHarianOperatorService $layanan
    ) {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
            'revisi_fields' => ['nullable', 'array'],
            'revisi_fields.*.tandai' => ['nullable'],
            'revisi_fields.*.catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $hariIni = $layanan->sekarang()->startOfDay();
        $awalHariIniUtc = $hariIni->utc();

        if (! $layanan->adalahHariLayanan($hariIni)) {
            throw ValidationException::withMessages([
                'status' => 'Hari ini bukan hari layanan aktif atau Operator sedang izin.',
            ]);
        }

        DB::transaction(function () use (
            $pengajuan,
            $service,
            $validated,
            $awalHariIniUtc
        ) {
            $data = Pengajuan::whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($data->status, [
                StatusPengajuan::Diajukan,
                StatusPengajuan::SudahDiperbaiki,
                StatusPengajuan::Diproses
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan tidak dapat direvisi.'
                ]);
            }

            if (
                $data->status !== StatusPengajuan::Diproses
                && (! $data->dibuka_at || $data->dibuka_at->lt($awalHariIniUtc))
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan belum dibuka dalam kuota antrian hari ini.'
                ]);
            }

            $fields = $data->data()->get();
            $inputFields = (array) ($validated['revisi_fields'] ?? []);

            if ($fields->isNotEmpty()) {
                $terpilih = [];

                foreach ($fields as $field) {
                    $opsi = $inputFields[$field->id] ?? null;
                    if (is_array($opsi) && !empty($opsi['tandai'])) {
                        $catatanField = trim((string) ($opsi['catatan'] ?? ''));
                        $terpilih[$field->id] = $catatanField !== '' ? $catatanField : null;
                    }
                }

                if ($terpilih === []) {
                    throw ValidationException::withMessages([
                        'revisi_fields' => 'Tandai minimal satu bagian isian yang harus diperbaiki mahasiswa.'
                    ]);
                }

                $data->data()->update([
                    'perlu_revisi' => false,
                    'catatan_revisi' => null,
                ]);

                foreach ($terpilih as $fieldId => $catatanField) {
                    $data->data()->whereKey($fieldId)->update([
                        'perlu_revisi' => true,
                        'catatan_revisi' => $catatanField,
                    ]);
                }
            }

            $data->update([
                'catatan_revisi' => $validated['catatan'],
                'alasan_tolak' => null
            ]);

            $service->ubah(
                $data,
                StatusPengajuan::PerluRevisi,
                auth()->user(),
                $validated['catatan']
            );
        });

        return back()->with(
            'success',
            'Permintaan revisi berhasil dikirim.'
        );
    }

    public function tolak(
        Request $request,
        Pengajuan $pengajuan,
        PengajuanStatusService $service,
        LayananHarianOperatorService $layanan
    ) {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:1000']
        ]);

        $hariIni = $layanan->sekarang()->startOfDay();
        $awalHariIniUtc = $hariIni->utc();

        if (! $layanan->adalahHariLayanan($hariIni)) {
            throw ValidationException::withMessages([
                'status' => 'Hari ini bukan hari layanan aktif atau Operator sedang izin.',
            ]);
        }

        DB::transaction(function () use (
            $pengajuan,
            $service,
            $validated,
            $awalHariIniUtc
        ) {
            $data = Pengajuan::whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($data->status, [
                StatusPengajuan::Diajukan,
                StatusPengajuan::SudahDiperbaiki,
                StatusPengajuan::Diproses
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan tidak dapat ditolak.'
                ]);
            }

            if (
                $data->status !== StatusPengajuan::Diproses
                && (! $data->dibuka_at || $data->dibuka_at->lt($awalHariIniUtc))
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan belum dibuka dalam kuota antrian hari ini.'
                ]);
            }

            $data->update([
                'alasan_tolak' => $validated['alasan']
            ]);

            $service->ubah(
                $data,
                StatusPengajuan::Ditolak,
                auth()->user(),
                $validated['alasan']
            );
        });

        return back()->with(
            'success',
            'Pengajuan berhasil ditolak.'
        );
    }

    public function unduhLampiran(Lampiran $lampiran)
    {
        abort_unless($lampiran->pengajuan, 404);

        abort_if(
            $lampiran->pengajuan->status === StatusPengajuan::Draft,
            404
        );

        abort_unless(
            Storage::disk('public')->exists($lampiran->path),
            404
        );

        return Storage::disk('public')->download(
            $lampiran->path,
            $lampiran->nama_file
        );
    }
}
