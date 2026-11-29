<?php

namespace Database\Seeders;

use App\RoleUser;
use App\StatusPengajuan;
use App\Models\Mahasiswa;
use App\Models\Pejabat;
use App\Models\Pengajuan;
use App\Models\RiwayatStatus;
use App\Models\Surat;
use App\Models\TemplateSurat;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengajuanSeeder extends Seeder
{
    public function run(): void
    {
        $mhs       = Mahasiswa::first();
        $templates = TemplateSurat::orderBy('id')->get();   // 3 template, urutan sama dengan JenisSuratSeeder
        $pejabat   = Pejabat::first();
        $operator  = User::where('role', RoleUser::Operator)->first();

        // Isian contoh untuk tiap template (urutan sama dengan $templates)
        $isianContoh = [
            ['kepada' => 'Kabag Teknik UNG', 'lokasi_penelitian' => 'Perpustakaan Universitas Negeri Gorontalo', 'tujuan_surat' => 'Perpustakaan Universitas Negeri Gorontalo'],
            ['mata_kuliah' => 'Cloud Computing', 'lokasi_pengambilan_data' => 'SMKN 1 Suwawa'],
            ['judul_penelitian' => 'Sistem Informasi Manajemen Arsip Berbasis Web'],
        ];

        $punyaSurat = [StatusPengajuan::MenungguTtd, StatusPengajuan::Ditandatangani, StatusPengajuan::SiapDiambil, StatusPengajuan::Selesai];
        $sudahTtd   = [StatusPengajuan::Ditandatangani, StatusPengajuan::SiapDiambil, StatusPengajuan::Selesai];

        foreach (StatusPengajuan::cases() as $i => $status) {
            $no = $i + 1;
            $indeks   = $i % $templates->count();      // pengajuan contoh bergantian memakai 3 template
            $template = $templates[$indeks];

            $pengajuan = Pengajuan::updateOrCreate(
                ['kode_tiket' => 'PJ-CONTOH-' . str_pad($no, 3, '0', STR_PAD_LEFT)],
                [
                    'mahasiswa_id'      => $mhs->id,
                    'jenis_surat_id'    => $template->jenis_surat_id,
                    'template_surat_id' => $template->id,
                    'status'            => $status,
                    'catatan_revisi'    => $status === StatusPengajuan::PerluRevisi ? 'Mohon lengkapi data lokasi.' : null,
                    'alasan_tolak'      => $status === StatusPengajuan::Ditolak ? 'Lokasi tidak sesuai dengan kegiatan.' : null,
                    'diajukan_at'       => $status === StatusPengajuan::Draft ? null : now()->subDays(5),
                ]
            );

            // Ketua = mahasiswa demo. Program studi WAJIB terisi agar [[program_studi]] tampil
            $pengajuan->anggotas()->updateOrCreate(
                ['nim' => $mhs->nim],
                ['nama' => $mhs->user->name, 'program_studi_id' => $mhs->program_studi_id, 'is_ketua' => true]
            );

            // Template kelompok (indeks 1) mendapat dua anggota tambahan
            if ($indeks === 1) {
                foreach (['000000002' => 'Anggota Kelompok Dua', '000000003' => 'Anggota Kelompok Tiga'] as $nim => $nama) {
                    $pengajuan->anggotas()->updateOrCreate(
                        ['nim' => $nim],
                        ['nama' => $nama, 'program_studi_id' => $mhs->program_studi_id]
                    );
                }
            }

            foreach ($isianContoh[$indeks] as $key => $nilai) {
                $pengajuan->data()->updateOrCreate(['key' => $key], ['value' => $nilai]);
            }

            if ($status !== StatusPengajuan::Draft) {
                RiwayatStatus::firstOrCreate(
                    ['pengajuan_id' => $pengajuan->id, 'status_ke' => $status->value],
                    ['user_id' => $mhs->user_id]
                );
            }

            if (in_array($status, $punyaSurat, true)) {
                $ttd = in_array($status, $sudahTtd, true);

                Surat::updateOrCreate(
                    ['pengajuan_id' => $pengajuan->id],
                    [
                        'nomor_surat'       => sprintf('B/%02d/UN47.B5.5/PT.01.04/2026', $no),
                        'tanggal_surat'     => now()->subDays(2)->toDateString(),
                        'kode_verifikasi'   => hash('sha256', 'contoh-' . $pengajuan->id),
                        'pejabat_id'        => $pejabat->id,
                        'dibuat_oleh'       => $operator->id,
                        'status_ttd'        => $ttd ? 'ditandatangani' : 'belum',
                        'ditandatangani_at' => $ttd ? now()->subDay() : null,
                    ]
                );
            }
        }
    }
}