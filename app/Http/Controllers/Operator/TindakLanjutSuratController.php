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
                fn($query) => $query->where(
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

    public function cetak(
        Pengajuan $pengajuan,
        SuratRenderer $renderer
    ) {
        abort_unless(in_array($pengajuan->status, [
            StatusPengajuan::Ditandatangani,
            StatusPengajuan::SiapDiambil,
            StatusPengajuan::Selesai
        ], true), 404);

        $pengajuan->loadMissing('surat.pejabat');
        abort_unless($pengajuan->surat, 404);
        abort_unless(in_array(
            $pengajuan->surat->status_ttd,
            ['sudah', 'ditandatangani'],
            true
        ), 409);

        return view('surat.cetak', [
            'pengajuan' => $pengajuan,
            'isiSurat' => $renderer->render($pengajuan),
        ]);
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
                    'status' => 'Periksa isi surat dan pastikan tanda tangan Kajur lengkap sebelum menandai Siap Diambil.'
                ]);
            }

            $service->ubah(
                $data,
                StatusPengajuan::SiapDiambil,
                auth()->user(),
                'Surat telah diperiksa dan dicetak Operator. Silakan datang ke jurusan untuk mengambil surat fisik.'
            );
        });

        return back()->with(
            'success',
            'Status diubah menjadi Siap Diambil. Mahasiswa dapat datang ke jurusan untuk mengambil surat fisik.'
        );
    }

    public function selesai(
        Request $request,
        Pengajuan $pengajuan,
        PengajuanStatusService $service
    ) {
        $validated = $request->validate([
            'foto_bukti_pengambilan' => ['nullable', 'image', 'max:5120'],
        ], [
            'foto_bukti_pengambilan.image' => 'Foto bukti pengambilan harus berupa gambar.',
            'foto_bukti_pengambilan.max' => 'Foto bukti pengambilan maksimal 5 MB.',
        ]);

        DB::transaction(function () use ($request, $pengajuan, $service) {
            $data = Pengajuan::whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $data->status !== StatusPengajuan::SiapDiambil
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Surat belum berstatus Siap Diambil.'
                ]);
            }

            if ($request->hasFile('foto_bukti_pengambilan')) {
                $data->foto_bukti_pengambilan = $request
                    ->file('foto_bukti_pengambilan')
                    ->store('bukti-pengambilan', 'public');
                $data->save();
            }

            $service->ubah(
                $data,
                StatusPengajuan::Selesai,
                auth()->user(),
                'Operator mengonfirmasi surat fisik sudah diambil oleh mahasiswa di jurusan.'
            );
        });

        return redirect()
            ->route('operator.arsip.index')
            ->with(
                'success',
                'Surat ditandai Selesai (sudah diambil mahasiswa) dan masuk ke Arsip Surat.'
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