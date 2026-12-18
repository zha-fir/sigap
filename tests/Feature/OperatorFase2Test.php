<?php

namespace Tests\Feature;

use App\Models\HariLibur;
use App\Models\JenisSurat;
use App\Models\LayananHarian;
use App\Models\Mahasiswa;
use App\Models\Pejabat;
use App\Models\Pengajuan;
use App\Models\PengajuanData;
use App\Models\Pengaturan;
use App\Models\ProgramStudi;
use App\Models\Surat;
use App\Models\TemplateSurat;
use App\Models\User;
use App\RoleUser;
use App\Services\LayananHarianOperatorService;
use App\StatusPengajuan;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperatorFase2Test extends TestCase
{
    use RefreshDatabase;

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

    private function buatMahasiswa(): Mahasiswa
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

        return Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => '531424' . rand(100, 999),
            'program_studi_id' => $prodi->id,
            'angkatan' => '2024',
        ]);
    }

    private function buatTemplate(): TemplateSurat
    {
        $jenis = JenisSurat::create([
            'nama' => 'Surat Uji Fase 2',
            'kode' => 'F2-' . Str::upper(Str::random(3)),
            'deskripsi' => 'Uji fase 2',
            'is_active' => true,
        ]);

        $template = TemplateSurat::create([
            'jenis_surat_id' => $jenis->id,
            'nama' => 'Template Uji Fase 2',
            'isi_template' => '<p>Nomor: [[nomor_surat]]</p><p>Tanggal: [[tanggal_surat]]</p>',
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

        return $template;
    }

    private function buatPejabat(): Pejabat
    {
        $kajur = User::create([
            'name' => 'Kajur Uji',
            'email' => 'kajur-' . Str::random(5) . '@example.com',
            'password' => 'password',
            'role' => RoleUser::Kajur,
            'is_active' => true,
        ]);

        return Pejabat::create([
            'user_id' => $kajur->id,
            'nama' => $kajur->name,
            'nip' => '198901012020011001',
            'jabatan' => 'Ketua Jurusan',
            'is_active' => true,
        ]);
    }

    public function test_revisi_4_nomor_surat_manual_wajib_unik_dan_bisa_dihapus_saat_draft(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        $operator = $this->buatOperator();
        $this->buatPejabat();
        $mhs = $this->buatMahasiswa();
        $template = $this->buatTemplate();

        $p1 = Pengajuan::create([
            'kode_tiket' => 'PJ-MAN-001',
            'mahasiswa_id' => $mhs->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::Diproses,
            'diajukan_at' => now(),
        ]);

        $p2 = Pengajuan::create([
            'kode_tiket' => 'PJ-MAN-002',
            'mahasiswa_id' => $mhs->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::Diproses,
            'diajukan_at' => now(),
        ]);

        // Kirim tanpa nomor manual ditolak
        $this->actingAs($operator)
            ->post(route('operator.pengajuan.surat.kirim', $p1))
            ->assertSessionHasErrors('nomor_surat');

        // Simpan nomor manual via form Edit Surat (simpan) pada p1
        $this->actingAs($operator)
            ->post(route('operator.pengajuan.surat.simpan', $p1), [
                'tanggal_surat' => '2026-12-21',
                'nomor_surat' => 'B/01/UN47.B5.5/2026',
                'isi_surat' => $template->isi_template,
            ])
            ->assertRedirect();

        $this->assertEquals('B/01/UN47.B5.5/2026', $p1->fresh()->surat->nomor_surat);

        // Nomor ganda pada p2 ditolak
        $this->actingAs($operator)
            ->post(route('operator.pengajuan.surat.simpan', $p2), [
                'tanggal_surat' => '2026-12-21',
                'nomor_surat' => 'B/01/UN47.B5.5/2026',
                'isi_surat' => $template->isi_template,
            ])
            ->assertSessionHasErrors('nomor_surat');

        // Hapus / kosongkan nomor pada draf p1 via Edit Surat
        $this->actingAs($operator)
            ->post(route('operator.pengajuan.surat.simpan', $p1), [
                'tanggal_surat' => '2026-12-21',
                'nomor_surat' => '',
                'isi_surat' => $template->isi_template,
            ])
            ->assertRedirect();

        $this->assertNull($p1->fresh()->surat->nomor_surat);

        // Isi ulang nomor lalu kirim ke Kajur berhasil tanpa generate otomatis
        $this->actingAs($operator)
            ->post(route('operator.pengajuan.surat.simpan', $p1), [
                'tanggal_surat' => '2026-12-21',
                'nomor_surat' => 'B/09/UN47.B5.5/2026',
                'isi_surat' => $template->isi_template,
            ])
            ->assertRedirect();

        $this->actingAs($operator)
            ->post(route('operator.pengajuan.surat.kirim', $p1))
            ->assertRedirect(route('operator.pengajuan.index'));

        $this->assertEquals(StatusPengajuan::MenungguTtd, $p1->fresh()->status);
        $this->assertEquals('B/09/UN47.B5.5/2026', $p1->fresh()->surat->nomor_surat);
    }

    public function test_revisi_6_dan_7_tandai_field_revisi_dan_terima_sudah_diperbaiki(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        $operator = $this->buatOperator();
        $mhs = $this->buatMahasiswa();
        $template = $this->buatTemplate();

        $pengajuan = Pengajuan::create([
            'kode_tiket' => 'PJ-REV-001',
            'mahasiswa_id' => $mhs->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::Diajukan,
            'diajukan_at' => now(),
            'dibuka_at' => now(),
        ]);

        $field = PengajuanData::create([
            'pengajuan_id' => $pengajuan->id,
            'key' => 'nama_lokasi',
            'value' => 'Lokasi Salah',
        ]);

        // Wajib menandai minimal satu field saat minta revisi
        $this->actingAs($operator)
            ->post(route('operator.pengajuan.revisi', $pengajuan), [
                'catatan' => 'Perbaiki data lokasi',
                'revisi_fields' => [],
            ])
            ->assertSessionHasErrors('revisi_fields');

        // Tandai field spesifik
        $this->actingAs($operator)
            ->post(route('operator.pengajuan.revisi', $pengajuan), [
                'catatan' => 'Perbaiki data lokasi',
                'revisi_fields' => [
                    $field->id => [
                        'tandai' => '1',
                        'catatan' => 'Tulis nama instansi lengkap',
                    ],
                ],
            ])
            ->assertRedirect();

        $field->refresh();
        $this->assertTrue($field->perlu_revisi);
        $this->assertEquals('Tulis nama instansi lengkap', $field->catatan_revisi);
        $this->assertEquals(StatusPengajuan::PerluRevisi, $pengajuan->fresh()->status);

        // Simulasikan mahasiswa mengirim ulang -> sudah_diperbaiki
        $pengajuan->update([
            'status' => StatusPengajuan::SudahDiperbaiki,
            'dibuka_at' => now(),
        ]);

        $this->actingAs($operator)
            ->post(route('operator.pengajuan.terima', $pengajuan))
            ->assertRedirect(route('operator.pengajuan.surat.edit', $pengajuan));

        $this->assertEquals(StatusPengajuan::Diproses, $pengajuan->fresh()->status);
        $this->assertFalse($field->fresh()->perlu_revisi);
        $this->assertNull($field->fresh()->catatan_revisi);
    }

    public function test_revisi_2_dan_8_kuota_buka_antrian_dan_izin_operator(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        $operator = $this->buatOperator();
        $mhs = $this->buatMahasiswa();
        $template = $this->buatTemplate();

        $p1 = Pengajuan::create([
            'kode_tiket' => 'PJ-K-001',
            'mahasiswa_id' => $mhs->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::Diajukan,
            'diajukan_at' => now(),
        ]);

        $p2 = Pengajuan::create([
            'kode_tiket' => 'PJ-K-002',
            'mahasiswa_id' => $mhs->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::Diajukan,
            'diajukan_at' => now()->addMinute(),
        ]);

        // Halaman Pengaturan Layanan dapat dibuka
        $this->actingAs($operator)
            ->get(route('operator.layanan.index'))
            ->assertOk()
            ->assertSee('Pengaturan Layanan');

        // Belum dibuka tidak boleh diverifikasi
        $this->actingAs($operator)
            ->post(route('operator.pengajuan.terima', $p1))
            ->assertSessionHasErrors('status');

        // Operator atur kuota = 1 dan buka antrian
        $this->actingAs($operator)
            ->post(route('operator.layanan.kuota'), ['kuota' => 1])
            ->assertRedirect();

        $this->assertNotNull($p1->fresh()->dibuka_at);
        $this->assertNull($p2->fresh()->dibuka_at);

        // Tidak bisa mengurangi kuota di bawah jumlah yang sudah dibuka (1)
        $this->actingAs($operator)
            ->post(route('operator.layanan.kuota'), ['kuota' => 0])
            ->assertSessionHasErrors('kuota');

        // Tambah kuota menjadi 2 di tengah hari membuka p2
        $this->actingAs($operator)
            ->post(route('operator.layanan.kuota'), ['kuota' => 2])
            ->assertRedirect();

        $this->assertNotNull($p2->fresh()->dibuka_at);

        // Izin Operator menutup hari layanan tersebut dan hari sampai izin_sampai
        $this->actingAs($operator)
            ->post(route('operator.layanan.kehadiran'), [
                'status_kehadiran' => 'izin',
                'izin_sampai' => '2026-12-22',
                'catatan_izin' => 'Sakit',
            ])
            ->assertRedirect();

        $this->assertEquals('izin', LayananHarian::whereDate('tanggal', '2026-12-21')->value('status_kehadiran'));
        $this->assertEquals(0, LayananHarian::whereDate('tanggal', '2026-12-22')->value('kuota'));
    }

    public function test_fase_3_skenario_sisa_kemarin_prioritas_pembukaan_gelombang_dan_hari_libur(): void
    {
        $senin = CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar');
        $selasa = CarbonImmutable::parse('2026-12-22 09:00:00', 'Asia/Makassar');

        $this->travelTo($senin);

        Pengaturan::updateOrCreate(['key' => 'jam_kerja_mulai'], ['value' => '08:00']);
        Pengaturan::updateOrCreate(['key' => 'jam_kerja_selesai'], ['value' => '15:00']);

        $operator = $this->buatOperator();
        $mhs = $this->buatMahasiswa();
        $template = $this->buatTemplate();

        // Buat 10 pengajuan pada hari Senin dan buka semuanya
        $seninItems = [];
        for ($i = 1; $i <= 10; $i++) {
            $seninItems[] = Pengajuan::create([
                'kode_tiket' => 'PJ-SEN-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'mahasiswa_id' => $mhs->id,
                'jenis_surat_id' => $template->jenis_surat_id,
                'template_surat_id' => $template->id,
                'status' => StatusPengajuan::Diajukan,
                'diajukan_at' => $senin->addMinutes($i),
                'antrian_tanggal' => '2026-12-21',
            ]);
        }

        $this->actingAs($operator)
            ->post(route('operator.layanan.kuota'), ['kuota' => 10])
            ->assertRedirect();

        // Semua 10 item Senin terbuka, namun tidak sempat diverifikasi sampai lewat jam 15:00
        $this->travelTo(CarbonImmutable::parse('2026-12-21 15:30:00', 'Asia/Makassar'));
        $ringkasanSeninSore = app(LayananHarianOperatorService::class)->ringkasanHariIni();
        $this->assertTrue($ringkasanSeninSore['melewati_jam_kerja']);
        $this->assertEquals(10, $ringkasanSeninSore['belum_selesai_hari_ini']);
        $this->assertNotNull($ringkasanSeninSore['catatan_pergeseran']);

        // Masuk 6 pengajuan baru untuk hari Selasa (plus 1 sudah_diperbaiki)
        $selasaPerbaikan = Pengajuan::create([
            'kode_tiket' => 'PJ-SEL-REV',
            'mahasiswa_id' => $mhs->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::SudahDiperbaiki,
            'diajukan_at' => $selasa->subMinutes(10),
            'antrian_tanggal' => '2026-12-22',
        ]);

        $selasaBaru = [];
        for ($j = 1; $j <= 6; $j++) {
            $selasaBaru[] = Pengajuan::create([
                'kode_tiket' => 'PJ-SEL-' . str_pad((string) $j, 2, '0', STR_PAD_LEFT),
                'mahasiswa_id' => $mhs->id,
                'jenis_surat_id' => $template->jenis_surat_id,
                'template_surat_id' => $template->id,
                'status' => StatusPengajuan::Diajukan,
                'diajukan_at' => $selasa->addMinutes($j),
                'antrian_tanggal' => '2026-12-22',
            ]);
        }

        // Hari Selasa: kuota 10 -> 10 sisa Senin dibuka lagi, 0 pengajuan baru dibuka
        $this->travelTo($selasa);

        $this->actingAs($operator)
            ->post(route('operator.layanan.kuota'), ['kuota' => 10])
            ->assertRedirect();

        foreach ($seninItems as $item) {
            $this->assertTrue($item->fresh()->dibuka_at->gte($selasa->startOfDay()->utc()));
        }
        $this->assertNull($selasaPerbaikan->fresh()->dibuka_at);
        $this->assertNull($selasaBaru[0]->fresh()->dibuka_at);

        // Naikkan kuota Selasa menjadi 15 -> sisa slot 5:
        // Prioritas 2 (sudah_diperbaiki) + 4 pengajuan baru pertama FIFO (PJ-SEL-01..04) dibuka; PJ-SEL-05..06 masih menunggu
        $this->actingAs($operator)
            ->post(route('operator.layanan.kuota'), ['kuota' => 15])
            ->assertRedirect();

        $this->assertNotNull($selasaPerbaikan->fresh()->dibuka_at);
        $this->assertNotNull($selasaBaru[0]->fresh()->dibuka_at);
        $this->assertNotNull($selasaBaru[3]->fresh()->dibuka_at);
        $this->assertNull($selasaBaru[4]->fresh()->dibuka_at);
        $this->assertNull($selasaBaru[5]->fresh()->dibuka_at);

        // Verifikasi semua 15 item lalu buka gelombang berikutnya di tengah hari (kuota 17)
        foreach (array_merge($seninItems, [$selasaPerbaikan, $selasaBaru[0], $selasaBaru[1], $selasaBaru[2], $selasaBaru[3]]) as $item) {
            $this->actingAs($operator)->post(route('operator.pengajuan.terima', $item))->assertRedirect();
        }

        $ringkasanTengahHari = app(LayananHarianOperatorService::class)->ringkasanHariIni();
        $this->assertTrue($ringkasanTengahHari['gelombang_selesai']);

        $this->actingAs($operator)
            ->post(route('operator.layanan.kuota'), ['kuota' => 17])
            ->assertRedirect();

        $this->assertNotNull($selasaBaru[4]->fresh()->dibuka_at);
        $this->assertNotNull($selasaBaru[5]->fresh()->dibuka_at);

        // Jumat sore -> melewati akhir pekan (Sabtu/Minggu) + Hari Libur Senin -> hari layanan berikutnya Selasa!
        HariLibur::create(['tanggal' => '2026-12-28', 'keterangan' => 'Cuti Bersama']);
        $jumatSore = CarbonImmutable::parse('2026-12-25 16:00:00', 'Asia/Makassar');
        $ringkasanJumat = app(LayananHarianOperatorService::class)->ringkasanHariIni($jumatSore);
        $this->assertEquals('2026-12-29', $ringkasanJumat['hari_berikutnya']->toDateString());
    }

    public function test_alur_pemeriksaan_cetak_siap_diambil_dan_tandai_selesai(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('ttd/kajur.png', 'dummy-png');

        $operator = $this->buatOperator();
        $pejabat = $this->buatPejabat();
        $pejabat->update(['file_ttd' => 'ttd/kajur.png']);
        $mhs = $this->buatMahasiswa();
        $template = $this->buatTemplate();

        $pengajuan = Pengajuan::create([
            'kode_tiket' => 'PJ-TTD-001',
            'mahasiswa_id' => $mhs->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::Ditandatangani,
            'diajukan_at' => now(),
        ]);

        Surat::create([
            'pengajuan_id' => $pengajuan->id,
            'nomor_surat' => 'B/15/UN47.B5.5/2026',
            'tanggal_surat' => now()->toDateString(),
            'isi_surat' => $template->isi_template,
            'kode_verifikasi' => Str::random(32),
            'pejabat_id' => $pejabat->id,
            'dibuat_oleh' => $operator->id,
            'status_ttd' => 'sudah',
            'ditandatangani_at' => now(),
        ]);

        $this->actingAs($operator)
            ->get(route('operator.surat.index'))
            ->assertOk()
            ->assertSee('Siap Diambil')
            ->assertSee('Cetak');

        $this->actingAs($operator)
            ->getJson(route('operator.status-ringkas'))
            ->assertOk()
            ->assertJsonStructure([
                'total_tindakan',
                'antrean',
                'diproses',
                'ditandatangani',
                'siap_diambil',
            ])
            ->assertJsonPath('ditandatangani', 1);

        $this->actingAs($operator)
            ->get(route('operator.surat.pratinjau', $pengajuan))
            ->assertOk()
            ->assertSee('Cetak Surat')
            ->assertSee('Siap Diambil');

        $this->actingAs($operator)
            ->get(route('operator.surat.cetak', $pengajuan))
            ->assertOk()
            ->assertSee('B/15/UN47.B5.5/2026');

        $this->actingAs($operator)
            ->from(route('operator.surat.index'))
            ->post(route('operator.surat.siap-diambil', $pengajuan))
            ->assertRedirect(route('operator.surat.index'));

        $this->assertEquals(StatusPengajuan::SiapDiambil, $pengajuan->fresh()->status);

        $this->actingAs($operator)
            ->post(route('operator.surat.selesai', $pengajuan))
            ->assertRedirect(route('operator.arsip.index'));

        $this->assertEquals(StatusPengajuan::Selesai, $pengajuan->fresh()->status);

        $this->actingAs($operator)
            ->get(route('operator.arsip.index'))
            ->assertOk()
            ->assertSee('B/15/UN47.B5.5/2026');
    }

    public function test_filter_lengkap_antrean_dan_arsip_surat(): void
    {
        $senin = CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar');
        $this->travelTo($senin);

        $operator = $this->buatOperator();
        $pejabat = $this->buatPejabat();
        $template = $this->buatTemplate();

        $mhs24 = $this->buatMahasiswa();
        $mhs24->update(['angkatan' => '2024']);

        $prodiPti = ProgramStudi::create(['kode' => 'PTI', 'nama' => 'Pendidikan Teknologi Informasi']);
        $user23 = User::create([
            'name' => 'Zulham Arsip',
            'email' => 'zulham-' . Str::random(5) . '@example.com',
            'password' => 'password',
            'role' => RoleUser::Mahasiswa,
            'is_active' => true,
        ]);
        $mhs23 = Mahasiswa::create([
            'user_id' => $user23->id,
            'nim' => '531423999',
            'program_studi_id' => $prodiPti->id,
            'angkatan' => '2023',
        ]);

        // 1. Data Antrean: 1 dibuka hari ini (2024), 1 menunggu kuota (2023) + data tujuan khusus
        $pAktif = Pengajuan::create([
            'kode_tiket' => 'PJ-FLT-01',
            'mahasiswa_id' => $mhs24->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::Diajukan,
            'diajukan_at' => $senin->utc(),
            'antrian_tanggal' => '2026-12-21',
            'nomor_antrian' => 11,
            'dibuka_at' => $senin->utc(),
        ]);

        $pMenunggu = Pengajuan::create([
            'kode_tiket' => 'PJ-FLT-02',
            'mahasiswa_id' => $mhs23->id,
            'jenis_surat_id' => $template->jenis_surat_id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::SudahDiperbaiki,
            'diajukan_at' => $senin->addMinute()->utc(),
            'antrian_tanggal' => '2026-12-21',
            'nomor_antrian' => 12,
            'dibuka_at' => null,
        ]);
        PengajuanData::create([
            'pengajuan_id' => $pMenunggu->id,
            'key' => 'nama_lokasi',
            'value' => 'Diskominfo Gorontalo',
        ]);

        // Filter kesiapan = menunggu_kuota, angkatan = 2023, cari = #12 & cari = Diskominfo
        $this->actingAs($operator)
            ->get(route('operator.pengajuan.index', [
                'status' => 'verifikasi',
                'kesiapan' => 'menunggu_kuota',
                'angkatan' => '2023',
                'cari' => 'Antrian 012',
                'basis_tanggal' => 'antrian',
                'tanggal_dari' => '2026-12-21',
                'tanggal_sampai' => '2026-12-21',
                'urut' => 'antrian_asc',
            ]))
            ->assertOk()
            ->assertSee('Antrian 012 · 21/12/2026')
            ->assertSee('Zulham Arsip')
            ->assertDontSee('Mahasiswa Uji');

        $this->actingAs($operator)
            ->get(route('operator.pengajuan.index', ['cari' => 'Diskominfo']))
            ->assertOk()
            ->assertSee('Zulham Arsip')
            ->assertDontSee('Mahasiswa Uji');

        // 2. Data Arsip Selesai: 2024 vs 2023 + pejabat + bulan/tahun
        $pAktif->update(['status' => StatusPengajuan::Selesai]);
        Surat::create([
            'pengajuan_id' => $pAktif->id,
            'nomor_surat' => 'B/101/UN47.B5.5/2026',
            'tanggal_surat' => '2026-12-21',
            'isi_surat' => $template->isi_template,
            'kode_verifikasi' => Str::random(32),
            'pejabat_id' => $pejabat->id,
            'dibuat_oleh' => $operator->id,
            'status_ttd' => 'sudah',
            'ditandatangani_at' => $senin->utc(),
        ]);

        $pMenunggu->update(['status' => StatusPengajuan::Selesai]);
        Surat::create([
            'pengajuan_id' => $pMenunggu->id,
            'nomor_surat' => 'B/102/UN47.B5.5/2026',
            'tanggal_surat' => '2026-11-10',
            'isi_surat' => $template->isi_template,
            'kode_verifikasi' => Str::random(32),
            'pejabat_id' => $pejabat->id,
            'dibuat_oleh' => $operator->id,
            'status_ttd' => 'sudah',
            'ditandatangani_at' => $senin->utc(),
        ]);

        $this->actingAs($operator)
            ->get(route('operator.arsip.index', [
                'program_studi_id' => $prodiPti->id,
                'angkatan' => '2023',
                'pejabat_id' => $pejabat->id,
                'basis_tanggal' => 'surat',
                'tahun' => '2026',
                'bulan' => '11',
                'urut' => 'nomor_surat',
            ]))
            ->assertOk()
            ->assertSee('B/102/UN47.B5.5/2026')
            ->assertDontSee('B/101/UN47.B5.5/2026');
    }
}
