<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Pejabat;
use App\Models\Pengajuan;
use App\Models\PengajuanAnggota;
use App\Services\NomorSuratService;
use App\Services\PengajuanStatusService;
use App\Services\SuratRenderer;
use App\StatusPengajuan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SuratController extends Controller
{
    public function buat()
    {
        $pengajuans = Pengajuan::with([
            'mahasiswa.user',
            'jenisSurat',
            'templateSurat'
        ])
            ->where('status', StatusPengajuan::Diproses->value)
            ->latest('id')
            ->paginate(10);

        return view('operator.surat.buat', compact('pengajuans'));
    }

    public function edit(Pengajuan $pengajuan, SuratRenderer $renderer)
    {
        abort_unless(
            $pengajuan->status === StatusPengajuan::Diproses,
            404
        );

        $pengajuan->load([
            'mahasiswa.user',
            'jenisSurat',
            'templateSurat.fields',
            'anggotas.programStudi',
            'data',
            'surat.pejabat'
        ]);

        $templateSiap = (bool) (
            $pengajuan->templateSurat?->is_active
            && $pengajuan->templateSurat?->isi_template
        );

        $isiSurat = $templateSiap
            ? $renderer->render($pengajuan)
            : null;

        $isiEditor = $templateSiap
            ? $this->renderEditorVisual($pengajuan)
            : null;

        $pejabatAktif = Pejabat::where('is_active', true)->exists();

        return view('operator.surat.edit', compact(
            'pengajuan',
            'templateSiap',
            'isiSurat',
            'isiEditor',
            'pejabatAktif'
        ));
    }

    public function simpan(Request $request, Pengajuan $pengajuan)
    {
        $validated = $request->validate([
            'tanggal_surat' => ['required', 'date'],
            'isi_surat' => ['required', 'string', 'max:200000']
        ]);

        DB::transaction(function () use ($pengajuan, $validated) {
            $data = Pengajuan::with([
                'templateSurat',
                'surat'
            ])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($data->status !== StatusPengajuan::Diproses) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan belum dapat dibuatkan surat.'
                ]);
            }

            if (!$data->templateSurat?->is_active) {
                throw ValidationException::withMessages([
                    'template' => 'Template surat aktif belum tersedia.'
                ]);
            }

            if ($data->surat) {
                $data->surat->update($validated);
            } else {
                $pejabat = Pejabat::where('is_active', true)->first();

                $data->surat()->create($validated + [
                    'kode_verifikasi' => Str::random(40),
                    'dibuat_oleh' => auth()->id(),
                    'pejabat_id' => $pejabat?->id,
                    'status_ttd' => 'belum'
                ]);
            }
        });

        return back()->with(
            'success',
            'Draf surat berhasil disimpan.'
        );
    }

    public function kirim(
        Pengajuan $pengajuan,
        PengajuanStatusService $statusService,
        NomorSuratService $nomorService
    ) {
        DB::transaction(function () use (
            $pengajuan,
            $statusService,
            $nomorService
        ) {
            $data = Pengajuan::with([
                'templateSurat.jenisSurat',
                'surat'
            ])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($data->status !== StatusPengajuan::Diproses) {
                throw ValidationException::withMessages([
                    'status' => 'Surat tidak dapat dikirim pada status ini.'
                ]);
            }

            if (!$data->templateSurat?->is_active || !$data->templateSurat?->isi_template) {
                throw ValidationException::withMessages([
                    'template' => 'Template surat aktif belum tersedia.'
                ]);
            }

            $pejabat = Pejabat::where('is_active', true)->first();

            if (!$pejabat) {
                throw ValidationException::withMessages([
                    'pejabat' => 'Kajur aktif belum tersedia.'
                ]);
            }

            $surat = $data->surat;

            if (!$surat) {
                $surat = $data->surat()->create([
                    'tanggal_surat' => now()->toDateString(),
                    'isi_surat' => $data->templateSurat->isi_template,
                    'kode_verifikasi' => Str::random(40),
                    'dibuat_oleh' => auth()->id(),
                    'pejabat_id' => $pejabat->id,
                    'status_ttd' => 'belum'
                ]);
            } elseif (!$surat->tanggal_surat || !$surat->isi_surat) {
                $surat->update([
                    'tanggal_surat' => $surat->tanggal_surat ?? now()->toDateString(),
                    'isi_surat' => $surat->isi_surat ?: $data->templateSurat->isi_template
                ]);
            }

            $nomor = $surat->nomor_surat
                ?: $nomorService->generate($data->templateSurat);

            $surat->update([
                'nomor_surat' => $nomor,
                'pejabat_id' => $pejabat->id,
                'status_ttd' => 'belum'
            ]);

            $statusService->ubah(
                $data,
                StatusPengajuan::MenungguTtd,
                auth()->user()
            );
        });

        return redirect()
            ->route('operator.pengajuan.show', $pengajuan->id)
            ->with('success', 'Surat berhasil dikirim ke Kajur.');
    }

    public function index()
    {
        $pengajuans = Pengajuan::with([
            'mahasiswa.user',
            'jenisSurat',
            'surat'
        ])
            ->whereIn('status', [
                StatusPengajuan::Ditandatangani->value,
                StatusPengajuan::SiapDiambil->value,
                StatusPengajuan::Selesai->value
            ])
            ->whereHas('surat')
            ->latest('id')
            ->paginate(10);

        return view('operator.surat.index', compact('pengajuans'));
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

        abort_unless($pengajuan->surat, 404);
        abort_unless(
            $pengajuan->surat->status_ttd === 'ditandatangani',
            409
        );

        $isiSurat = $renderer->render($pengajuan);

        return view('surat.cetak', compact(
            'pengajuan',
            'isiSurat'
        ));
    }

    public function siapDiambil(
        Pengajuan $pengajuan,
        PengajuanStatusService $service
    ) {
        DB::transaction(function () use ($pengajuan, $service) {
            $data = Pengajuan::whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $data->status !== StatusPengajuan::Ditandatangani
                || !$data->surat()->exists()
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Surat belum ditandatangani Kajur.'
                ]);
            }

            $service->ubah(
                $data,
                StatusPengajuan::SiapDiambil,
                auth()->user()
            );
        });

        return back()->with(
            'success',
            'Surat sudah siap diambil.'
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

            if ($data->status !== StatusPengajuan::SiapDiambil) {
                throw ValidationException::withMessages([
                    'status' => 'Surat belum siap diselesaikan.'
                ]);
            }

            $service->ubah(
                $data,
                StatusPengajuan::Selesai,
                auth()->user()
            );
        });

        return back()->with(
            'success',
            'Surat selesai diserahkan.'
        );
    }

    private function renderEditorVisual(Pengajuan $pengajuan): string
    {
        $surat   = $pengajuan->surat;
        $pejabat = $surat?->pejabat ?? Pejabat::where('is_active', true)->first();
        $tipe    = $pengajuan->templateSurat->fields->pluck('tipe', 'key');

        $anggotas = $pengajuan->anggotas->sortByDesc('is_ketua')->values();
        $ketua    = $anggotas->first();

        $nilaiPlaceholder = [];
        foreach ($pengajuan->dataArray() as $key => $nilai) {
            if (($tipe[$key] ?? null) === 'date' && $nilai) {
                $nilai = Carbon::parse($nilai)->translatedFormat('j F Y');
            }
            $nilaiPlaceholder[$key] = e($nilai);
        }

        $tanggalSurat = $surat?->tanggal_surat ?? now();
        $sudahTtd = in_array($surat?->status_ttd, ['sudah', 'ditandatangani'], true)
            || $surat?->ditandatangani_at !== null;

        $ttdHtml = '<br><br><br>';
        if ($sudahTtd && $pejabat?->file_ttd) {
            $ttdHtml = '<img src="' . e($pejabat->ttdUrl()) . '" alt="Tanda tangan" style="height:80px">';
        }

        $nilaiPlaceholder += [
            'nomor_surat'   => e($surat?->nomor_surat ?? '(nomor dibuat otomatis)'),
            'tanggal_surat' => $tanggalSurat->translatedFormat('j F Y'),
            'program_studi' => e($ketua?->programStudi?->nama ?? '-'),
            'nama_kajur'    => e($pejabat?->nama ?? '-'),
            'nip_kajur'     => e($pejabat?->nip ?? '-'),
            'ttd_kajur'     => $ttdHtml,
        ];

        $blokHtml = [
            'data_mahasiswa' => $this->renderDataMahasiswa($ketua),
            'daftar_anggota' => $this->renderDaftarAnggota($anggotas),
        ];

        $isi = $surat?->isi_surat ?: $pengajuan->templateSurat->isi_template;

        return preg_replace_callback('/\[\[([a-zA-Z0-9_]+)\]\]/', function (array $cocok) use ($nilaiPlaceholder, $blokHtml) {
            $key   = $cocok[1];
            $token = e($cocok[0]);

            if (isset($blokHtml[$key])) {
                return '<div class="sigap-locked-block" contenteditable="false" data-placeholder="' . $token . '" title="Data otomatis dari sistem/mahasiswa">'
                    . $blokHtml[$key]
                    . '</div>';
            }

            $tampil = $nilaiPlaceholder[$key] ?? $token;

            return '<span class="sigap-locked-placeholder" contenteditable="false" data-placeholder="' . $token . '" title="Data otomatis dari sistem/mahasiswa">'
                . $tampil
                . '</span>';
        }, $isi) ?? $isi;
    }

    private function renderDataMahasiswa(?PengajuanAnggota $anggota): string
    {
        if (! $anggota) {
            return '';
        }

        $baris = [
            'Nama'          => $anggota->nama,
            'NIM'           => $anggota->nim,
            'Program Studi' => $anggota->programStudi?->nama ?? '-',
        ];

        $html = '<table style="border-collapse:collapse;">';
        foreach ($baris as $label => $nilai) {
            $html .= '<tr><td style="width:150px;padding:1px 0;">' . $label . '</td>'
                   . '<td style="padding:1px 0;">: ' . e($nilai) . '</td></tr>';
        }

        return $html . '</table>';
    }

    private function renderDaftarAnggota(Collection $anggotas): string
    {
        $html = '<table style="border-collapse:collapse;margin-left:30px;">';
        foreach ($anggotas as $i => $anggota) {
            $html .= '<tr><td style="width:30px;vertical-align:top;">' . ($i + 1) . '.</td>'
                   . '<td style="width:60%;padding:1px 0;">' . e($anggota->nama) . '</td>'
                   . '<td style="padding:1px 0;">NIM. ' . e($anggota->nim) . '</td></tr>';
        }

        return $html . '</table>';
    }
}
