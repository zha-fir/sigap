<?php

namespace Tests\Feature;

use App\Models\HariLibur;
use App\Models\JenisSurat;
use App\Models\LayananHarian;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\PengajuanData;
use App\Models\Pengaturan;
use App\Models\ProgramStudi;
use App\Models\TemplateSurat;
use App\Models\User;
use App\RoleUser;
use App\StatusPengajuan;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MahasiswaFase2Test extends TestCase
{
    use RefreshDatabase;

    private function buatMahasiswa(): array
    {
        $prodi = ProgramStudi::first() ?? ProgramStudi::create([
            'kode' => 'SI',
            'nama' => 'Sistem Informasi',
        ]);

        $user = User::create([
            'name' => 'Mahasiswa Uji',
            'email' => 'mhs-' . Str::random(5) . '@example.com',
            'password' => 'password',
            'role' => RoleUser::Mahasiswa,
            'is_active' => true,
        ]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => '531424' . rand(100, 999),
            'program_studi_id' => $prodi->id,
            'angkatan' => '2024',
        ]);

        return [$user, $mahasiswa];
    }

    private function buatOperator(): User
    {
        return User::create([
            'name' => 'Operator Uji',
            'email' => 'op-' . Str::random(5) . '@example.com',
            'password' => 'password',
            'role' => RoleUser::Operator,
            'is_active' => true,
        ]);
    }

    private function buatTemplateDenganBeberapaField(): TemplateSurat
    {
        $jenis = JenisSurat::create([
            'nama' => 'Surat Pengantar Observasi',
            'kode' => 'OBS-' . Str::upper(Str::random(3)),
            'deskripsi' => 'Uji mahasiswa fase 2',
            'is_active' => true,
        ]);

        $template = TemplateSurat::create([
            'jenis_surat_id' => $jenis->id,
            'nama' => 'Template Observasi',
            'isi_template' => '<p>[[data_mahasiswa]] [[nama_lokasi]] [[judul_kegiatan]]</p>',
            'format_nomor' => null,
            'is_active' => true,
        ]);

        $template->fields()->create([
            'key' => 'nama_lokasi',
            'label' => 'Nama Lokasi',
            'tipe' => 'text',
            'is_required' => true,
            'urutan' => 1,
        ]);

        $template->fields()->create([
            'key' => 'judul_kegiatan',
            'label' => 'Judul Kegiatan',
            'tipe' => 'textarea',
            'is_required' => true,
            'urutan' => 2,
        ]);

        $template->fields()->create([
            'key' => 'tanggal_mulai',
            'label' => 'Tanggal Mulai',
            'tipe' => 'date',
            'is_required' => true,
            'urutan' => 3,
        ]);

        return $template;
    }

    public function test_draft_tidak_dapat_nomor_antrian_sedangkan_kirim_dan_kirim_ulang_mendapat_nomor_antrian_urut(): void
    {
        $seninPagi = CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar');
        $this->travelTo($seninPagi);

        Pengaturan::updateOrCreate(['key' => 'jam_kerja_mulai'], ['value' => '08:00']);
        Pengaturan::updateOrCreate(['key' => 'jam_kerja_selesai'], ['value' => '15:00']);

        [$userMhs] = $this->buatMahasiswa();
        $operator = $this->buatOperator();
        $template = $this->buatTemplateDenganBeberapaField();

        LayananHarian::create([
            'tanggal' => '2026-12-21',
            'kuota' => 10,
            'status_kehadiran' => 'hadir',
            'operator_id' => $operator->id,
        ]);

        // 1. Simpan sebagai draft -> tidak memiliki nomor_antrian maupun antrian_tanggal
        $this->actingAs($userMhs)
            ->post(route('mahasiswa.pengajuan.store'), [
                'template_surat_id' => $template->id,
                'aksi' => 'draft',
                'isian' => [
                    'nama_lokasi' => 'SMA Negeri 1',
                    'judul_kegiatan' => 'Observasi Awal',
                    'tanggal_mulai' => '2026-12-28',
                ],
            ])
            ->assertRedirect();

        $draft = Pengajuan::latest('id')->firstOrFail();
        $this->assertEquals(StatusPengajuan::Draft, $draft->status);
        $this->assertNull($draft->nomor_antrian);
        $this->assertNull($draft->antrian_tanggal);

        // Detail draft menampilkan keterangan belum ada nomor antrian
        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.show', $draft))
            ->assertOk()
            ->assertSee('Belum ada (Draft)');

        // 2. Kirim draft -> mendapat nomor antrian 1 tanggal 2026-12-21
        $this->actingAs($userMhs)
            ->put(route('mahasiswa.pengajuan.update', $draft), [
                'template_surat_id' => $template->id,
                'aksi' => 'ajukan',
                'isian' => [
                    'nama_lokasi' => 'SMA Negeri 1',
                    'judul_kegiatan' => 'Observasi Awal',
                    'tanggal_mulai' => '2026-12-28',
                ],
            ])
            ->assertRedirect();

        $draft->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $draft->status);
        $this->assertEquals(1, $draft->nomor_antrian);
        $this->assertEquals('2026-12-21', $draft->antrian_tanggal->toDateString());
        $this->assertNotNull($draft->dibuka_at);

        // 3. Pengajuan kedua langsung diajukan pada hari sama -> mendapat nomor antrian 2
        $this->actingAs($userMhs)
            ->post(route('mahasiswa.pengajuan.store'), [
                'template_surat_id' => $template->id,
                'aksi' => 'ajukan',
                'isian' => [
                    'nama_lokasi' => 'Diskominfo',
                    'judul_kegiatan' => 'Pengambilan Data',
                    'tanggal_mulai' => '2026-12-29',
                ],
            ])
            ->assertRedirect();

        $kedua = Pengajuan::latest('id')->firstOrFail();
        $this->assertEquals(2, $kedua->nomor_antrian);
        $this->assertEquals('2026-12-21', $kedua->antrian_tanggal->toDateString());

        // 4. Operator membuka dan meminta revisi pada pengajuan pertama, lalu mahasiswa kirim ulang
        $draft->update(['dibuka_at' => now()]);
        $fieldLokasi = $draft->data()->where('key', 'nama_lokasi')->firstOrFail();

        $this->actingAs($operator)
            ->post(route('operator.pengajuan.revisi', $draft), [
                'catatan' => 'Lengkapi nama lokasi dengan kota.',
                'revisi_fields' => [
                    $fieldLokasi->id => [
                        'tandai' => '1',
                        'catatan' => 'Sebutkan SMA Negeri 1 Gorontalo',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($userMhs)
            ->put(route('mahasiswa.pengajuan.update', $draft), [
                'template_surat_id' => $template->id,
                'aksi' => 'ajukan',
                'isian' => [
                    'nama_lokasi' => 'SMA Negeri 1 Gorontalo',
                    'judul_kegiatan' => 'Observasi Awal',
                    'tanggal_mulai' => '2026-12-28',
                ],
            ])
            ->assertRedirect();

        $draft->refresh();
        $this->assertEquals(StatusPengajuan::SudahDiperbaiki, $draft->status);
        $this->assertEquals(3, $draft->nomor_antrian);
        $this->assertEquals('2026-12-21', $draft->antrian_tanggal->toDateString());
        $this->assertNotNull($draft->dibuka_at);
        $this->assertEquals(8, app(\App\Services\LayananHarianOperatorService::class)->ringkasanHariIni()['sisa_kuota']);

        // Penanda revisi tetap bertahan hingga operator menerima pengajuan
        $this->assertTrue($fieldLokasi->fresh()->perlu_revisi);
        $this->assertEquals('Sebutkan SMA Negeri 1 Gorontalo', $fieldLokasi->fresh()->catatan_revisi);

        // Label antrian dengan tanggal tampil di dashboard dan daftar pengajuan
        $this->actingAs($userMhs)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Antrian 003 · 21/12/2026');

        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.index'))
            ->assertOk()
            ->assertSee('Antrian 003 · 21/12/2026')
            ->assertSee('Antrian 002 · 21/12/2026');
    }

    public function test_kirim_di_luar_jam_kerja_dan_hari_izin_mendapat_tanggal_antrian_hari_layanan_berikutnya(): void
    {
        Pengaturan::updateOrCreate(['key' => 'jam_kerja_mulai'], ['value' => '08:00']);
        Pengaturan::updateOrCreate(['key' => 'jam_kerja_selesai'], ['value' => '15:00']);

        [$userMhs] = $this->buatMahasiswa();
        $template = $this->buatTemplateDenganBeberapaField();

        LayananHarian::create([
            'tanggal' => '2026-12-21',
            'kuota' => 10,
            'status_kehadiran' => 'hadir',
        ]);

        // Jumat sore lewat jam kerja + Senin libur -> antrian harus jatuh ke Selasa 2026-12-29
        HariLibur::create(['tanggal' => '2026-12-28', 'keterangan' => 'Cuti Bersama']);
        $this->travelTo(CarbonImmutable::parse('2026-12-25 16:00:00', 'Asia/Makassar'));
        LayananHarian::create([
            'tanggal' => '2026-12-25',
            'kuota' => 5,
            'status_kehadiran' => 'hadir',
        ]);

        $this->actingAs($userMhs)
            ->post(route('mahasiswa.pengajuan.store'), [
                'template_surat_id' => $template->id,
                'aksi' => 'ajukan',
                'isian' => [
                    'nama_lokasi' => 'BPS Gorontalo',
                    'judul_kegiatan' => 'Penelitian Akhir',
                    'tanggal_mulai' => '2027-01-05',
                ],
            ])
            ->assertRedirect();

        $p = Pengajuan::latest('id')->firstOrFail();
        $this->assertEquals(1, $p->nomor_antrian);
        $this->assertEquals('2026-12-29', $p->antrian_tanggal->toDateString());
    }

    public function test_mahasiswa_melihat_tanda_field_berwarna_dan_catatan_revisi_dari_operator(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        [$userMhs, $mhs] = $this->buatMahasiswa();
        $operator = $this->buatOperator();
        $template = $this->buatTemplateDenganBeberapaField();

        $pengajuan = Pengajuan::create([
            'kode_tiket' => 'PJ-20261221-001',
            'mahasiswa_id' => $mhs->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::Diajukan,
            'diajukan_at' => now(),
            'nomor_antrian' => 1,
            'antrian_tanggal' => '2026-12-21',
            'dibuka_at' => now(),
        ]);

        $dataLokasi = PengajuanData::create([
            'pengajuan_id' => $pengajuan->id,
            'key' => 'nama_lokasi',
            'value' => 'Lokasi Kurang Jelas',
        ]);
        $dataJudul = PengajuanData::create([
            'pengajuan_id' => $pengajuan->id,
            'key' => 'judul_kegiatan',
            'value' => 'Judul Salah',
        ]);
        PengajuanData::create([
            'pengajuan_id' => $pengajuan->id,
            'key' => 'tanggal_mulai',
            'value' => '2026-12-28',
        ]);

        // Operator menandai 2 dari 3 field untuk direvisi
        $this->actingAs($operator)
            ->post(route('operator.pengajuan.revisi', $pengajuan), [
                'catatan' => 'Perbaiki dua bagian yang ditandai.',
                'revisi_fields' => [
                    $dataLokasi->id => [
                        'tandai' => '1',
                        'catatan' => 'Tuliskan alamat instansi lengkap',
                    ],
                    $dataJudul->id => [
                        'tandai' => '1',
                        'catatan' => 'Sesuaikan judul dengan proposal',
                    ],
                ],
            ])
            ->assertRedirect();

        // Dashboard & Daftar Pengajuan juga menampilkan penanda 2 bagian perlu direvisi dan tombol Perbaiki
        $this->actingAs($userMhs)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('2 bagian perlu direvisi')
            ->assertSee('Perbaiki');

        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.index'))
            ->assertOk()
            ->assertSee('Informasi Layanan &amp; Kehadiran Operator', false)
            ->assertSee('2 bagian perlu direvisi')
            ->assertSee('Perbaiki');

        // Halaman detail mahasiswa menampilkan highlight kuning, badge, dan catatan tiap field
        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.show', $pengajuan))
            ->assertOk()
            ->assertSee('Perbaiki dua bagian yang ditandai.')
            ->assertSee('2 bagian perlu direvisi')
            ->assertSee('bg-warning-subtle', false)
            ->assertSee('Perlu Direvisi')
            ->assertSee('Tuliskan alamat instansi lengkap')
            ->assertSee('Sesuaikan judul dengan proposal');

        // Halaman edit/revisi mahasiswa menampilkan field berwarna kuning, catatan khusus, dan tombol Kirim Ulang Revisi
        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.edit', $pengajuan))
            ->assertOk()
            ->assertSee('Perbaiki Pengajuan')
            ->assertSee('2 bagian ditandai perlu direvisi')
            ->assertSee('border-warning bg-warning-subtle', false)
            ->assertSee('Tuliskan alamat instansi lengkap')
            ->assertSee('Sesuaikan judul dengan proposal')
            ->assertSee('Kirim Ulang Revisi');
    }

    public function test_mahasiswa_melihat_info_kuota_dan_kehadiran_serta_izin_operator(): void
    {
        $senin = CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar');
        $this->travelTo($senin);

        Pengaturan::updateOrCreate(['key' => 'jam_kerja_mulai'], ['value' => '08:00']);
        Pengaturan::updateOrCreate(['key' => 'jam_kerja_selesai'], ['value' => '15:00']);

        [$userMhs, $mhs] = $this->buatMahasiswa();
        $operator = $this->buatOperator();
        $template = $this->buatTemplateDenganBeberapaField();

        // Operator hadir dengan kuota 10, sudah dibuka 1
        LayananHarian::create([
            'tanggal' => '2026-12-21',
            'kuota' => 10,
            'status_kehadiran' => 'hadir',
            'operator_id' => $operator->id,
        ]);

        Pengajuan::create([
            'kode_tiket' => 'PJ-20261221-010',
            'mahasiswa_id' => $mhs->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::Diajukan,
            'diajukan_at' => $senin->utc(),
            'nomor_antrian' => 1,
            'antrian_tanggal' => '2026-12-21',
            'dibuka_at' => $senin->utc(),
        ]);

        // Dashboard dan halaman Ajukan Surat menampilkan status hadir & angka kuota (10 / 1 / 9)
        $this->actingAs($userMhs)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Informasi Layanan &amp; Kehadiran Operator', false)
            ->assertSee('Operator Hadir')
            ->assertSee('Kuota Hari Ini')
            ->assertSee('10')
            ->assertSee('Terpakai')
            ->assertSee('Sisa Kuota')
            ->assertSee('9');

        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.create'))
            ->assertOk()
            ->assertSee('Operator Hadir')
            ->assertSee('Kuota Hari Ini');

        // Operator mengubah status menjadi izin sampai 2026-12-22
        $this->actingAs($operator)
            ->post(route('operator.layanan.kehadiran'), [
                'status_kehadiran' => 'izin',
                'izin_sampai' => '2026-12-22',
                'catatan_izin' => 'Dinas luar kota',
            ])
            ->assertRedirect();

        // Dashboard mahasiswa menampilkan status Operator Izin, catatan izin, tanggal selesai izin, dan hari layanan berikutnya
        $this->actingAs($userMhs)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Operator Izin')
            ->assertSee('Dinas luar kota')
            ->assertSee('Layanan kembali aktif');
    }

    public function test_field_ditujukan_kepada_disembunyikan_di_role_mahasiswa_dan_tetap_bisa_ajukan(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        [$userMhs] = $this->buatMahasiswa();
        $template = $this->buatTemplateDenganBeberapaField();

        LayananHarian::create([
            'tanggal' => '2026-12-21',
            'kuota' => 10,
            'status_kehadiran' => 'hadir',
        ]);

        $template->fields()->create([
            'key' => 'kepada',
            'label' => 'Ditujukan kepada (Yth.)',
            'tipe' => 'text',
            'is_required' => true,
            'urutan' => 0,
        ]);

        // Halaman ajukan surat tidak menampilkan field Ditujukan kepada (Yth.)
        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.create', ['template' => $template->id]))
            ->assertOk()
            ->assertDontSee('Ditujukan kepada (Yth.)')
            ->assertSee('Nama Lokasi');

        // Kirim pengajuan tanpa isian[kepada] tetap lolos validasi
        $this->actingAs($userMhs)
            ->post(route('mahasiswa.pengajuan.store'), [
                'template_surat_id' => $template->id,
                'aksi' => 'ajukan',
                'isian' => [
                    'nama_lokasi' => 'Diskominfo Gorontalo',
                    'judul_kegiatan' => 'Observasi Sistem',
                    'tanggal_mulai' => '2026-12-28',
                ],
            ])
            ->assertRedirect();

        $pengajuan = Pengajuan::latest('id')->firstOrFail();

        $this->assertEquals(
            'Koordinator Fakultas Teknik UNG',
            $pengajuan->data()->where('key', 'kepada')->value('value')
        );

        // Halaman detail juga tidak menampilkan Ditujukan kepada (Yth.)
        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.show', $pengajuan))
            ->assertOk()
            ->assertDontSee('Ditujukan kepada (Yth.)')
            ->assertSee('Diskominfo Gorontalo');
    }

    public function test_sisa_kuota_nol_mengunci_pengajuan_surat_baru_namun_revisi_tetap_bisa(): void
    {
        $senin = CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar');
        $this->travelTo($senin);

        [$userMhs, $mhs] = $this->buatMahasiswa();
        $operator = $this->buatOperator();
        $template = $this->buatTemplateDenganBeberapaField();

        // Operator atur kuota = 2 -> otomatis sisa kuota 2
        LayananHarian::create([
            'tanggal' => '2026-12-21',
            'kuota' => 2,
            'status_kehadiran' => 'hadir',
            'operator_id' => $operator->id,
        ]);

        // 2 mahasiswa mengajukan -> sisa kuota otomatis berkurang menjadi 1 lalu 0
        for ($i = 1; $i <= 2; $i++) {
            $this->actingAs($userMhs)
                ->post(route('mahasiswa.pengajuan.store'), [
                    'template_surat_id' => $template->id,
                    'aksi' => 'ajukan',
                    'isian' => [
                        'nama_lokasi' => 'Instansi ' . $i,
                        'judul_kegiatan' => 'Observasi ' . $i,
                        'tanggal_mulai' => '2026-12-28',
                    ],
                ])
                ->assertRedirect();
        }

        $this->assertEquals(0, app(\App\Services\LayananHarianOperatorService::class)->ringkasanHariIni()['sisa_kuota']);

        // UI Mahasiswa mengunci tombol Ajukan Surat Baru & Ajukan
        $this->actingAs($userMhs)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Ajukan Surat Baru (Kuota Habis)');

        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.index'))
            ->assertOk()
            ->assertSee('Ajukan Surat Baru (Kuota Habis)');

        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.create'))
            ->assertOk()
            ->assertSee('Pengajuan surat baru dikunci sementara')
            ->assertSee('Ajukan (Kuota Habis)');

        // Backend menolak pengajuan baru saat sisa kuota 0
        $this->actingAs($userMhs)
            ->post(route('mahasiswa.pengajuan.store'), [
                'template_surat_id' => $template->id,
                'aksi' => 'ajukan',
                'isian' => [
                    'nama_lokasi' => 'BPS',
                    'judul_kegiatan' => 'Observasi',
                    'tanggal_mulai' => '2026-12-28',
                ],
            ])
            ->assertSessionHasErrors('kuota');

        // Pengajuan PerluRevisi tetap dapat dikirim ulang walau sisa kuota 0
        $revisi = Pengajuan::create([
            'kode_tiket' => 'PJ-REV-KUNCI',
            'mahasiswa_id' => $mhs->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::PerluRevisi,
            'diajukan_at' => $senin->utc(),
            'nomor_antrian' => 3,
            'antrian_tanggal' => '2026-12-21',
        ]);

        $this->actingAs($userMhs)
            ->get(route('mahasiswa.pengajuan.edit', $revisi))
            ->assertOk()
            ->assertSee('Kirim Ulang Revisi')
            ->assertDontSee('Ajukan (Kuota Habis)');

        $this->actingAs($userMhs)
            ->put(route('mahasiswa.pengajuan.update', $revisi), [
                'template_surat_id' => $template->id,
                'aksi' => 'ajukan',
                'isian' => [
                    'nama_lokasi' => 'BPS Gorontalo',
                    'judul_kegiatan' => 'Observasi Sistem',
                    'tanggal_mulai' => '2026-12-28',
                ],
            ])
            ->assertRedirect();

        $this->assertEquals(StatusPengajuan::SudahDiperbaiki, $revisi->fresh()->status);
    }
}
