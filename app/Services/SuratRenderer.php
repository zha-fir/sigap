<?php

namespace App\Services;

use App\Models\Pejabat;
use App\Models\Pengajuan;
use App\Models\PengajuanAnggota;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;

class SuratRenderer
{
    public function render(Pengajuan $pengajuan, bool $untukPdf = false): string
    {
        $pengajuan->loadMissing(['templateSurat.fields', 'anggotas.programStudi', 'data', 'surat.pejabat']);

        $surat   = $pengajuan->surat;
        $pejabat = $surat?->pejabat ?? Pejabat::where('is_active', true)->first();
        $tipe    = $pengajuan->templateSurat->fields->pluck('tipe', 'key');

        // Anggota diurutkan: ketua lebih dulu
        $anggotas = $pengajuan->anggotas->sortByDesc('is_ketua')->values();
        $ketua    = $anggotas->first();

        // 1. Isian dari mahasiswa: [[key]] => nilai
        $ganti = [];
        foreach ($pengajuan->dataArray() as $key => $nilai) {
            if (($tipe[$key] ?? null) === 'date' && $nilai) {
                $nilai = Carbon::parse($nilai)->translatedFormat('j F Y');
            }
            $ganti["[[$key]]"] = e($nilai);
        }

        // 2. Isian dari sistem
        $tanggalSurat = $surat?->tanggal_surat ?? now();
        $ganti += [
            '[[kop_surat]]'      => $this->kopSurat(),
            '[[nomor_surat]]'    => e($surat?->nomor_surat ?? '(nomor dibuat otomatis)'),
            '[[tanggal_surat]]'  => $tanggalSurat->translatedFormat('j F Y'),
            '[[data_mahasiswa]]' => $this->dataMahasiswa($ketua),
            '[[daftar_anggota]]' => $this->daftarAnggota($anggotas),
            '[[program_studi]]'  => e($ketua?->programStudi?->nama ?? '-'),
            '[[nama_kajur]]'     => e($pejabat?->nama ?? '-'),
            '[[nip_kajur]]'      => e($pejabat?->nip ?? '-'),
            '[[ttd_kajur]]'      => $this->ttd($pengajuan, $pejabat, $untukPdf),
        ];

        // 3. Pakai teks hasil edit operator jika ada, kalau tidak pakai template asli
        $isi = $surat?->isi_surat ?: $pengajuan->templateSurat->isi_template;

        return strtr($isi, $ganti);
    }

    // Kop resmi jurusan dari satu sumber bersama
    public function kopSurat(): string
    {
        return view('surat._kop')->render();
    }

    // Blok Nama / NIM / Program Studi untuk surat satu mahasiswa
    private function dataMahasiswa(?PengajuanAnggota $anggota): string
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

    // Daftar bernomor untuk surat kelompok
    private function daftarAnggota(Collection $anggotas): string
    {
        $html = '<table style="border-collapse:collapse;margin-left:30px;">';
        foreach ($anggotas as $i => $anggota) {
            $html .= '<tr><td style="width:30px;vertical-align:top;">' . ($i + 1) . '.</td>'
                . '<td style="width:60%;padding:1px 0;">' . e($anggota->nama) . '</td>'
                . '<td style="padding:1px 0;">NIM. ' . e($anggota->nim) . '</td></tr>';
        }

        return $html . '</table>';
    }

    private function ttd(Pengajuan $pengajuan, ?Pejabat $pejabat, bool $untukPdf = false): string
    {
        $sudahTtd = in_array($pengajuan->surat?->status_ttd, ['sudah', 'ditandatangani'], true)
            || $pengajuan->surat?->ditandatangani_at !== null;

        if ($sudahTtd && $pejabat?->file_ttd) {
            $src = $pejabat->ttdUrl();

            if ($untukPdf && Storage::disk('public')->exists($pejabat->file_ttd)) {
                $mime = Storage::disk('public')->mimeType($pejabat->file_ttd) ?: 'image/png';
                $konten = base64_encode(Storage::disk('public')->get($pejabat->file_ttd));
                $src = 'data:' . $mime . ';base64,' . $konten;
            }

            return '<img src="' . e($src) . '" alt="Tanda tangan" style="height:80px">';
        }

        return '<br><br><br>';
    }
}
