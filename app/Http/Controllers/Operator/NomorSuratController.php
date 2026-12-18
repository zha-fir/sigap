<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Pejabat;
use App\Models\Pengajuan;
use App\Models\Surat;
use App\StatusPengajuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NomorSuratController extends Controller
{
    public function update(Request $request, Pengajuan $pengajuan)
    {
        $request->merge([
            'nomor_surat' => trim((string) $request->input('nomor_surat', '')),
        ]);

        $validated = $request->validate([
            'aksi' => ['required', Rule::in(['simpan', 'hapus'])],
            'nomor_surat' => ['nullable', 'string', 'max:255'],
        ]);

        $nomor = $validated['aksi'] === 'hapus'
            ? null
            : trim((string) ($validated['nomor_surat'] ?? ''));

        if ($validated['aksi'] === 'simpan' && $nomor === '') {
            throw ValidationException::withMessages([
                'nomor_surat' => 'Masukkan nomor surat sebelum menyimpan.',
            ]);
        }

        DB::transaction(function () use ($pengajuan, $nomor) {
            $data = Pengajuan::with(['surat', 'templateSurat'])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($data->status !== StatusPengajuan::Diproses) {
                throw ValidationException::withMessages([
                    'nomor_surat' => 'Nomor surat hanya boleh diubah selama pengajuan masih Diproses Operator.',
                ]);
            }

            if ($nomor !== null && Surat::query()
                ->where('nomor_surat', $nomor)
                ->where('pengajuan_id', '!=', $data->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'nomor_surat' => 'Nomor surat sudah digunakan. Gunakan nomor yang berbeda.',
                ]);
            }

            if ($data->surat) {
                $data->surat->update(['nomor_surat' => $nomor]);
                return;
            }

            if ($nomor === null) {
                return;
            }

            if (!$data->templateSurat?->is_active || !$data->templateSurat?->isi_template) {
                throw ValidationException::withMessages([
                    'template' => 'Template surat aktif belum tersedia.',
                ]);
            }

            $data->surat()->create([
                'nomor_surat' => $nomor,
                'tanggal_surat' => now('Asia/Makassar')->toDateString(),
                'isi_surat' => $data->templateSurat->isi_template,
                'kode_verifikasi' => Str::random(40),
                'pejabat_id' => Pejabat::where('is_active', true)->value('id'),
                'dibuat_oleh' => auth()->id(),
                'status_ttd' => 'belum',
            ]);
        });

        return back()->with(
            'success',
            $validated['aksi'] === 'hapus'
                ? 'Nomor surat draf berhasil dikosongkan.'
                : 'Nomor surat berhasil disimpan.'
        );
    }
}
