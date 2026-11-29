<?php

namespace Database\Seeders;

use App\Models\JenisSurat;
use App\Models\TemplateSurat;
use Illuminate\Database\Seeder;

class JenisSuratSeeder extends Seeder
{
    public function run(): void
    {
        $jenis = JenisSurat::updateOrCreate(
            ['kode' => 'PPD'],
            [
                'nama'      => 'Permohonan Penelitian dan Pengambilan Data',
                'deskripsi' => 'Surat permohonan izin observasi, pengambilan data, dan penelitian.',
                'is_active' => true,
            ]
        );

        $daftar = [
            [
                'nama'         => 'Permohonan Observasi Awal (satu mahasiswa)',
                'berkas'       => 'observasi_awal',
                'format_nomor' => 'B/{urutan}/UN47.B5.5/PT.01.04/{tahun}',
                'fields'       => [
                    ['key' => 'kepada',            'label' => 'Ditujukan kepada (Yth.)', 'tipe' => 'text'],
                    ['key' => 'lokasi_penelitian', 'label' => 'Lokasi penelitian',       'tipe' => 'text'],
                    ['key' => 'tujuan_surat',      'label' => 'Tujuan surat',            'tipe' => 'text'],
                ],
            ],
            [
                'nama'         => 'Permohonan Pengambilan Data Tugas MK (kelompok)',
                'berkas'       => 'pengambilan_data_mk',
                'format_nomor' => 'B/{urutan}/UN47.B5.5/PK.01.06/{tahun}',
                'fields'       => [
                    ['key' => 'mata_kuliah',             'label' => 'Mata kuliah',             'tipe' => 'text'],
                    ['key' => 'lokasi_pengambilan_data', 'label' => 'Lokasi pengambilan data', 'tipe' => 'text'],
                ],
            ],
            [
                'nama'         => 'Permohonan Surat Tugas Penelitian (satu mahasiswa)',
                'berkas'       => 'surat_tugas_penelitian',
                'format_nomor' => 'B/{urutan}/UN47.B5.5/PT.01.05/{tahun}',
                'fields'       => [
                    ['key' => 'judul_penelitian', 'label' => 'Judul skripsi / penelitian', 'tipe' => 'textarea'],
                ],
            ],
        ];

        foreach ($daftar as $item) {
            $template = TemplateSurat::updateOrCreate(
                ['jenis_surat_id' => $jenis->id, 'nama' => $item['nama']],
                [
                    'isi_template' => $this->muat($item['berkas']),
                    'format_nomor' => $item['format_nomor'],
                    'is_active'    => true,
                ]
            );

            foreach ($item['fields'] as $i => $field) {
                $template->fields()->updateOrCreate(
                    ['key' => $field['key']],
                    $field + ['is_required' => true, 'urutan' => $i + 1]
                );
            }
        }
    }

    // Membaca file HTML template, lalu mengganti penanda kop dan tanda tangan
    private function muat(string $berkas): string
    {
        $folder = database_path('seeders/surat');

        return str_replace(
            ['<!--KOP-->', '<!--TTD-->'],
            [file_get_contents("$folder/kop.html"), file_get_contents("$folder/ttd.html")],
            file_get_contents("$folder/$berkas.html")
        );
    }
}