<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\JenisSurat;
use App\Models\TemplateSurat;

class JenisSuratSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jenis = JenisSurat::updateOrCreate(
                ['kode' => 'SPL'],
                ['nama' => 'Surat Pengantar Turun Lapangan', 'deskripsi' => 'Pengantar pengambilan data di lapangan.', 'is_active' => true]
            );

            $isi = <<<'HTML'
        <p style="text-align:center"><strong>SURAT PENGANTAR</strong><br>Nomor: [[nomor_surat]]</p>
        <p>Yth. Pimpinan [[nama_lokasi]]<br>[[alamat_lokasi]]</p>
        <p>Dengan hormat, kami memohon izin bagi mahasiswa berikut untuk melakukan kegiatan
        <strong>[[keperluan]]</strong> dengan tujuan [[tujuan]], pada tanggal [[tanggal_mulai]]
        s.d. [[tanggal_selesai]]:</p>
        [[daftar_anggota]]
        <p>Demikian surat ini kami sampaikan, atas perhatian dan kerja samanya kami ucapkan terima kasih.</p>
        <p style="text-align:right">[[tanggal_surat]]<br>Ketua Jurusan,<br>[[ttd_kajur]]<br>
        <u>[[nama_kajur]]</u><br>NIP. [[nip_kajur]]</p>
        HTML;

            $template = TemplateSurat::updateOrCreate(
                ['jenis_surat_id' => $jenis->id, 'nama' => 'Template Surat Pengantar Turun Lapangan'],
                ['isi_template' => $isi, 'is_active' => true]
            );

            $fields = [
                ['key' => 'keperluan',       'label' => 'Keperluan',              'tipe' => 'textarea'],
                ['key' => 'nama_lokasi',     'label' => 'Nama lokasi / instansi', 'tipe' => 'text'],
                ['key' => 'alamat_lokasi',   'label' => 'Alamat lokasi',          'tipe' => 'textarea'],
                ['key' => 'tujuan',          'label' => 'Tujuan kegiatan',        'tipe' => 'textarea'],
                ['key' => 'tanggal_mulai',   'label' => 'Tanggal mulai',          'tipe' => 'date'],
                ['key' => 'tanggal_selesai', 'label' => 'Tanggal selesai',        'tipe' => 'date'],
            ];

            foreach ($fields as $i => $field) {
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