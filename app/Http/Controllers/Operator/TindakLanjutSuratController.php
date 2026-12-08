<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Services\PengajuanStatusService;
use App\Services\SuratRenderer;
use App\StatusPengajuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TindakLanjutSuratController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => [
                'nullable',
                Rule::in([
                    StatusPengajuan::Ditandatangani->value,
                    StatusPengajuan::SiapDiambil->value
                ])
            ]
        ]);

        $pengajuans = Pengajuan::with([
            'mahasiswa.user',
            'jenisSurat',
            'surat.pejabat'
        ])
            ->whereIn('status', [
                StatusPengajuan::Ditandatangani->value,
                StatusPengajuan::SiapDiambil->value
            ])
            ->whereHas('surat')
            ->when(
                !empty($validated['status']),
                fn ($query) => $query->where(
                    'status',
                    $validated['status']
                )
            )
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('operator.surat.index', compact('pengajuans'));
    }

    public function show(
        Pengajuan $pengajuan,
        SuratRenderer $renderer
    ) {
        abort_unless(in_array($pengajuan->status, [
            StatusPengajuan::Ditandatangani,
            StatusPengajuan::SiapDiambil,
            StatusPengajuan::Selesai
        ], true), 404);

        $pengajuan->load([
            'mahasiswa.user',
            'jenisSurat',
            'templateSurat.fields',
            'anggotas.programStudi',
            'data',
            'surat.pejabat'
        ]);

        abort_unless(
            $pengajuan->surat && $pengajuan->templateSurat,
            404
        );

        $ttdLengkap = $this->ttdLengkap($pengajuan);
        $isiSurat = $renderer->render($pengajuan);

        return view('operator.surat.pratinjau', compact(
            'pengajuan',
            'isiSurat',
            'ttdLengkap'
        ));
    }

    public function teruskan(
        Pengajuan $pengajuan,
        PengajuanStatusService $service
    ) {
        DB::transaction(function () use ($pengajuan, $service) {
            $data = Pengajuan::with('surat.pejabat')
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $data->status !== StatusPengajuan::Ditandatangani
                || !$this->ttdLengkap($data)
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Periksa isi surat dan pastikan tanda tangan Kajur lengkap sebelum diteruskan.'
                ]);
            }

            $service->ubah(
                $data,
                StatusPengajuan::SiapDiambil,
                auth()->user(),
                'Surat telah diperiksa Operator dan siap diakses mahasiswa.'
            );
        });

        return redirect()
            ->route('operator.surat.index')
            ->with(
                'success',
                'Surat telah diperiksa dan diteruskan untuk diakses mahasiswa.'
            );
    }

    public function selesai(
        Pengajuan $pengajuan,
        PengajuanStatusService $service
    ) {
        DB::transaction(function () use ($pengajuan, $service) {
            $data = Pengajuan::whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $data->status !== StatusPengajuan::SiapDiambil
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Surat belum diteruskan kepada mahasiswa.'
                ]);
            }

            $service->ubah(
                $data,
                StatusPengajuan::Selesai,
                auth()->user(),
                'Operator mengonfirmasi surat sudah diterima mahasiswa.'
            );
        });

        return redirect()
            ->route('operator.arsip.index')
            ->with(
                'success',
                'Penerimaan surat dikonfirmasi. Surat masuk Arsip Surat.'
            );
    }

    private function ttdLengkap(Pengajuan $pengajuan): bool
    {
        $surat = $pengajuan->surat;
        $path = $surat?->pejabat?->file_ttd;

        return (bool) (
            $surat
            && in_array(
                $surat->status_ttd,
                ['sudah', 'ditandatangani'],
                true
            )
            && $surat->ditandatangani_at
            && $path
            && Storage::disk('public')->exists($path)
        );
    }
}
