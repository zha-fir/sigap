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

        $this->seedJenisSuratArsip();
    }

    public function seedJenisSuratArsip(): void
    {
        $daftarJenis = [
            [
                'kode' => 'PO',
                'nama' => 'Permohonan Observasi',
                'deskripsi' => 'Surat permohonan izin melaksanakan kegiatan observasi di lokasi atau instansi.',
                'template_nama' => 'Template Permohonan Observasi',
                'isi' => <<<'HTML'
        <p style="text-align:center"><strong>SURAT PERMOHONAN OBSERVASI</strong><br>Nomor: [[nomor_surat]]</p>
        <p>Yth. Pimpinan [[nama_lokasi]]<br>[[alamat_lokasi]]</p>
        <p>Dengan hormat, kami memohon izin bagi mahasiswa berikut untuk melaksanakan kegiatan
        <strong>observasi</strong> terkait [[keperluan]] dengan tujuan [[tujuan]], pada tanggal [[tanggal_mulai]]
        s.d. [[tanggal_selesai]]:</p>
        [[daftar_anggota]]
        <p>Demikian surat permohonan ini kami sampaikan, atas perhatian dan kerja samanya kami ucapkan terima kasih.</p>
        <p style="text-align:right">[[tanggal_surat]]<br>Ketua Jurusan,<br>[[ttd_kajur]]<br>
        <u>[[nama_kajur]]</u><br>NIP. [[nip_kajur]]</p>
        HTML,
                'fields' => [
                    ['key' => 'keperluan',       'label' => 'Topik / Keperluan Observasi', 'tipe' => 'textarea'],
                    ['key' => 'nama_lokasi',     'label' => 'Nama Lokasi / Instansi',      'tipe' => 'text'],
                    ['key' => 'alamat_lokasi',   'label' => 'Alamat Lokasi',               'tipe' => 'textarea'],
                    ['key' => 'tujuan',          'label' => 'Tujuan Observasi',            'tipe' => 'textarea'],
                    ['key' => 'tanggal_mulai',   'label' => 'Tanggal Mulai',               'tipe' => 'date'],
                    ['key' => 'tanggal_selesai', 'label' => 'Tanggal Selesai',             'tipe' => 'date'],
                ],
            ],
            [
                'kode' => 'PPD',
                'nama' => 'Permohonan Pengambilan Data',
                'deskripsi' => 'Surat permohonan izin pengambilan data untuk keperluan penelitian atau tugas akhir.',
                'template_nama' => 'Template Permohonan Pengambilan Data',
                'isi' => <<<'HTML'
        <p style="text-align:center"><strong>SURAT PERMOHONAN PENGAMBILAN DATA</strong><br>Nomor: [[nomor_surat]]</p>
        <p>Yth. Pimpinan [[nama_lokasi]]<br>[[alamat_lokasi]]</p>
        <p>Dengan hormat, kami memohon izin bagi mahasiswa berikut untuk melaksanakan
        <strong>pengambilan data</strong> guna keperluan [[keperluan]] dengan tujuan [[tujuan]], pada tanggal [[tanggal_mulai]]
        s.d. [[tanggal_selesai]]:</p>
        [[daftar_anggota]]
        <p>Demikian surat permohonan ini kami sampaikan, atas perhatian dan bantuannya kami ucapkan terima kasih.</p>
        <p style="text-align:right">[[tanggal_surat]]<br>Ketua Jurusan,<br>[[ttd_kajur]]<br>
        <u>[[nama_kajur]]</u><br>NIP. [[nip_kajur]]</p>
        HTML,
                'fields' => [
                    ['key' => 'keperluan',       'label' => 'Judul / Keperluan Data', 'tipe' => 'textarea'],
                    ['key' => 'nama_lokasi',     'label' => 'Nama Lokasi / Instansi', 'tipe' => 'text'],
                    ['key' => 'alamat_lokasi',   'label' => 'Alamat Lokasi',          'tipe' => 'textarea'],
                    ['key' => 'tujuan',          'label' => 'Data yang Dibutuhkan',   'tipe' => 'textarea'],
                    ['key' => 'tanggal_mulai',   'label' => 'Tanggal Mulai',          'tipe' => 'date'],
                    ['key' => 'tanggal_selesai', 'label' => 'Tanggal Selesai',        'tipe' => 'date'],
                ],
            ],
            [
                'kode' => 'STP',
                'nama' => 'Surat Tugas Penelitian',
                'deskripsi' => 'Surat tugas resmi pelaksanaan penelitian bagi mahasiswa.',
                'template_nama' => 'Template Surat Tugas Penelitian',
                'isi' => <<<'HTML'
        <p style="text-align:center"><strong>SURAT TUGAS PENELITIAN</strong><br>Nomor: [[nomor_surat]]</p>
        <p>Yang bertanda tangan di bawah ini Ketua Jurusan menugaskan mahasiswa berikut untuk melaksanakan kegiatan
        <strong>penelitian</strong> dengan judul/topik [[keperluan]] di <strong>[[nama_lokasi]]</strong>
        ([[alamat_lokasi]]) dengan tujuan [[tujuan]], terhitung mulai tanggal [[tanggal_mulai]]
        s.d. [[tanggal_selesai]]:</p>
        [[daftar_anggota]]
        <p>Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.</p>
        <p style="text-align:right">[[tanggal_surat]]<br>Ketua Jurusan,<br>[[ttd_kajur]]<br>
        <u>[[nama_kajur]]</u><br>NIP. [[nip_kajur]]</p>
        HTML,
                'fields' => [
                    ['key' => 'keperluan',       'label' => 'Judul / Topik Penelitian', 'tipe' => 'textarea'],
                    ['key' => 'nama_lokasi',     'label' => 'Lokasi Penelitian',        'tipe' => 'text'],
                    ['key' => 'alamat_lokasi',   'label' => 'Alamat Lokasi',            'tipe' => 'textarea'],
                    ['key' => 'tujuan',          'label' => 'Tujuan Penelitian',         'tipe' => 'textarea'],
                    ['key' => 'tanggal_mulai',   'label' => 'Tanggal Mulai',            'tipe' => 'date'],
                    ['key' => 'tanggal_selesai', 'label' => 'Tanggal Selesai',          'tipe' => 'date'],
                ],
            ],
        ];

        foreach ($daftarJenis as $item) {
            $jenis = JenisSurat::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'nama' => $item['nama'],
                    'deskripsi' => $item['deskripsi'],
                    'is_active' => true,
                ]
            );

            $template = TemplateSurat::updateOrCreate(
                ['jenis_surat_id' => $jenis->id, 'nama' => $item['template_nama']],
                ['isi_template' => $item['isi'], 'is_active' => true]
            );

            foreach ($item['fields'] as $i => $field) {
                $template->fields()->updateOrCreate(
                    ['key' => $field['key']],
                    $field + ['is_required' => true, 'urutan' => $i + 1]
                );
            }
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