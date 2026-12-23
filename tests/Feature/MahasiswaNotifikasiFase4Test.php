<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\ProgramStudi;
use App\Models\RiwayatStatus;
use App\Models\TemplateSurat;
use App\Models\User;
use App\RoleUser;
use App\StatusPengajuan;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MahasiswaNotifikasiFase4Test extends TestCase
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

    private function buatPengajuan(Mahasiswa $mahasiswa, string $namaJenis, array $atribut = []): Pengajuan
    {
        $jenis = JenisSurat::create([
            'nama' => $namaJenis,
            'kode' => 'K-' . Str::upper(Str::random(4)),
            'deskripsi' => 'Uji notifikasi',
            'is_active' => true,
        ]);

        $template = TemplateSurat::create([
            'jenis_surat_id' => $jenis->id,
            'nama' => 'Template ' . $namaJenis,
            'isi_template' => '<p>Isi</p>',
            'format_nomor' => null,
            'is_active' => true,
        ]);

        return Pengajuan::create(array_merge([
            'kode_tiket' => 'PJ-' . Str::upper(Str::random(8)),
            'mahasiswa_id' => $mahasiswa->id,
            'jenis_surat_id' => $jenis->id,
            'template_surat_id' => $template->id,
            'status' => StatusPengajuan::Diajukan,
            'diajukan_at' => now(),
            'nomor_antrian' => random_int(1000, 999999),
            'antrian_tanggal' => '2026-12-21',
        ], $atribut));
    }

    private function buatRiwayat(Pengajuan $pengajuan, StatusPengajuan $status, CarbonImmutable $waktu, ?string $catatan = null): RiwayatStatus
    {
        $riwayat = RiwayatStatus::create([
            'pengajuan_id' => $pengajuan->id,
            'status_dari' => StatusPengajuan::Diajukan->value,
            'status_ke' => $status->value,
            'user_id' => null,
            'catatan' => $catatan,
        ]);
        $riwayat->forceFill(['created_at' => $waktu])->save();

        return $riwayat;
    }

    private function navAktif(string $html): array
    {
        preg_match_all('/<a class="sigap-nav-link active"\s+href="([^"]+)"/', $html, $m);

        return $m[1];
    }

    public function test_sidebar_mahasiswa_tepat_empat_menu_tanpa_badge_dan_satu_menu_aktif(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        [$user, $mhs] = $this->buatMahasiswa();
        $pengajuan = $this->buatPengajuan($mhs, 'Surat Aktif', ['status' => StatusPengajuan::PerluRevisi]);
        $this->buatRiwayat($pengajuan, StatusPengajuan::PerluRevisi, now()->toImmutable());

        $respons = $this->actingAs($user)->get(route('mahasiswa.dashboard'));
        $respons->assertOk();

        $html = $respons->getContent();
        $this->assertSame(['Dashboard', 'Pengajuan Saya', 'Notifikasi', 'Profil'], $this->labelNav($html));
        $this->assertStringNotContainsString('sigap-nav-badge', $html);
        $this->assertStringNotContainsString('Daftar Pengajuan', $html);
        $this->assertStringNotContainsString('Semua Notifikasi</span>', $html);

        $this->assertSame([route('mahasiswa.dashboard')], $this->navAktif($html));

        $kasus = [
            route('mahasiswa.pengajuan.index') => route('mahasiswa.pengajuan.index'),
            route('mahasiswa.pengajuan.show', $pengajuan) => route('mahasiswa.pengajuan.index'),
            route('mahasiswa.pengajuan.edit', $pengajuan) => route('mahasiswa.pengajuan.index'),
            route('mahasiswa.notifikasi.index') => route('mahasiswa.notifikasi.index'),
            route('mahasiswa.profil.edit') => route('mahasiswa.profil.edit'),
        ];

        foreach ($kasus as $url => $harapan) {
            $r = $this->actingAs($user)->get($url);
            $r->assertOk();
            $this->assertSame([$harapan], $this->navAktif($r->getContent()), "Menu aktif salah untuk {$url}");
        }
    }

    private function labelNav(string $html): array
    {
        preg_match_all('/<span class="sigap-nav-label">([^<]+)<\/span>/', $html, $m);

        return array_map('trim', $m[1]);
    }

    public function test_badge_header_nol_sembunyi_tiga_tampil_dan_seratus_lebih_jadi_99_plus(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));
        [$user, $mhs] = $this->buatMahasiswa();

        $pengajuan = $this->buatPengajuan($mhs, 'Surat Badge');

        $r = $this->actingAs($user)->get(route('mahasiswa.dashboard'));
        $r->assertOk()->assertSee('topbar-bell-badge d-none', false);

        for ($i = 1; $i <= 3; $i++) {
            $this->buatRiwayat($pengajuan, StatusPengajuan::Diproses, now()->toImmutable()->addMinutes($i));
        }

        $r = $this->actingAs($user)->get(route('mahasiswa.dashboard'));
        $r->assertOk()->assertDontSee('topbar-bell-badge d-none', false);
        $r->assertSee('>3</span>', false);

        $this->actingAs($user)->get(route('mahasiswa.notifikasi.index'))->assertOk();

        for ($i = 1; $i <= 120; $i++) {
            $this->buatRiwayat($pengajuan, StatusPengajuan::Diproses, now()->toImmutable()->addMinutes(10 + $i));
        }

        $r = $this->actingAs($user)->get(route('mahasiswa.dashboard'));
        $r->assertOk()->assertSee('>99+</span>', false);
    }

    public function test_pratinjau_header_maksimal_lima_urut_prioritas_memuat_data_dan_tautan_detail(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        [$user, $mhs] = $this->buatMahasiswa();
        $pengajuan = $this->buatPengajuan($mhs, 'Surat Observasi', [
            'nomor_antrian' => 7,
            'antrian_tanggal' => '2026-12-21',
        ]);

        $dasar = now()->toImmutable();
        $this->buatRiwayat($pengajuan, StatusPengajuan::Diproses, $dasar->addMinutes(1), 'catatan-diproses');
        $this->buatRiwayat($pengajuan, StatusPengajuan::Selesai, $dasar->addMinutes(2), 'catatan-selesai');
        $this->buatRiwayat($pengajuan, StatusPengajuan::MenungguTtd, $dasar->addMinutes(3), 'catatan-ttd');
        $this->buatRiwayat($pengajuan, StatusPengajuan::Ditolak, $dasar->addMinutes(4), 'catatan-ditolak');
        $this->buatRiwayat($pengajuan, StatusPengajuan::SiapDiambil, $dasar->addMinutes(5), 'catatan-diambil');
        $this->buatRiwayat($pengajuan, StatusPengajuan::PerluRevisi, $dasar->addMinutes(6), 'catatan-revisi');

        $html = $this->actingAs($user)->get(route('mahasiswa.dashboard'))->assertOk()->getContent();

        $urutan = ['catatan-revisi', 'catatan-diambil', 'catatan-ditolak', 'catatan-ttd', 'catatan-selesai'];
        $posisi = array_map(fn ($token) => strpos($html, $token), $urutan);
        foreach ($posisi as $p) {
            $this->assertNotFalse($p);
        }
        $terurut = $posisi;
        sort($terurut);
        $this->assertSame($terurut, $posisi);
        $this->assertStringNotContainsString('catatan-diproses', $html);

        $this->assertStringContainsString('Surat Observasi', $html);
        $this->assertStringContainsString('Antrian 007', $html);
        $this->assertStringContainsString('Perbaiki pengajuan', $html);
        $this->assertStringContainsString('Ambil surat di loket', $html);
        $this->assertStringContainsString('Lihat alasan penolakan', $html);
        $this->assertStringContainsString(e(route('mahasiswa.pengajuan.show', ['pengajuan' => $pengajuan->id, 'dari' => 'notifikasi'])), $html);
        $this->assertStringContainsString('sigap-notif-item is-priority', $html);
    }

    public function test_kejadian_terlihat_hilang_dari_header_dan_keadaan_kosong_jelas(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        [$user, $mhs] = $this->buatMahasiswa();

        $r = $this->actingAs($user)->get(route('mahasiswa.dashboard'));
        $r->assertOk()
            ->assertSee('Belum ada notifikasi baru.')
            ->assertSee('Kabar pengajuan baru akan muncul di sini.');

        $pengajuan = $this->buatPengajuan($mhs, 'Surat Kosong');
        $this->buatRiwayat($pengajuan, StatusPengajuan::SiapDiambil, now()->toImmutable());

        $this->actingAs($user)->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertDontSee('Belum ada notifikasi baru.');

        $this->actingAs($user)->get(route('mahasiswa.notifikasi.index'))->assertOk();

        $this->actingAs($user)->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada notifikasi baru.')
            ->assertSee('topbar-bell-badge d-none', false);
    }

    public function test_filter_chip_semua_dan_status_aktif_sta_tidak_valid_kembali_ke_semua(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        [$user, $mhs] = $this->buatMahasiswa();
        $pengajuanRevisi = $this->buatPengajuan($mhs, 'Jenis Revisi');
        $pengajuanDiambil = $this->buatPengajuan($mhs, 'Jenis Diambil');

        $this->buatRiwayat($pengajuanRevisi, StatusPengajuan::PerluRevisi, now()->toImmutable()->addMinute(), 'catatan-revisi');
        $this->buatRiwayat($pengajuanDiambil, StatusPengajuan::SiapDiambil, now()->toImmutable()->addMinutes(2), 'catatan-diambil');

        $r = $this->actingAs($user)->get(route('mahasiswa.notifikasi.index'));
        $r->assertOk()
            ->assertSee('sigap-notif-chip is-active', false)
            ->assertSee('Perlu Revisi')
            ->assertSee('Siap Diambil')
            ->assertSee('catatan-revisi')
            ->assertSee('catatan-diambil')
            ->assertSee('dari=notifikasi');

        $r = $this->actingAs($user)->get(route('mahasiswa.notifikasi.index', ['status' => 'perlu_revisi']));
        $r->assertOk()
            ->assertSee('catatan-revisi')
            ->assertSee('Jenis Revisi');
        $main = $this->kontenUtama($r->getContent());
        $this->assertStringNotContainsString('catatan-diambil', $main);
        $this->assertSame(1, substr_count($main, 'list-group-item-action sigap-notif-row'));

        $r = $this->actingAs($user)->get(route('mahasiswa.notifikasi.index', ['status' => 'tidak-ada']));
        $r->assertOk()
            ->assertSee('catatan-revisi')
            ->assertSee('catatan-diambil');
    }

    private function kontenUtama(string $html): string
    {
        $pos = strpos($html, '<main class="app-main">');

        return $pos === false ? $html : substr($html, $pos);
    }

    public function test_penanda_baru_benar_untuk_semua_dan_filter(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        [$user, $mhs] = $this->buatMahasiswa();
        $pengajuan = $this->buatPengajuan($mhs, 'Surat Baru');

        $this->buatRiwayat($pengajuan, StatusPengajuan::PerluRevisi, now()->toImmutable()->subMinute(), 'lama');

        // Filter: kunjungan pertama semua dianggap baru.
        $r = $this->actingAs($user)->get(route('mahasiswa.notifikasi.index', ['status' => 'perlu_revisi']));
        $r->assertOk();
        $this->assertSame(1, substr_count($r->getContent(), 'text-bg-danger">Baru<'));

        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:05:00', 'Asia/Makassar'));
        $this->buatRiwayat($pengajuan, StatusPengajuan::PerluRevisi, now()->toImmutable(), 'baru');

        $r = $this->actingAs($user)->get(route('mahasiswa.notifikasi.index', ['status' => 'perlu_revisi']));
        $r->assertOk();
        $this->assertSame(1, substr_count($r->getContent(), 'text-bg-danger">Baru<'));

        // Semua: status lain yang belum pernah dilihat juga dapat penanda Baru.
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:06:00', 'Asia/Makassar'));
        $pengajuanLain = $this->buatPengajuan($mhs, 'Surat Lain');
        $this->buatRiwayat($pengajuanLain, StatusPengajuan::Ditolak, now()->toImmutable(), 'ditolak');

        $r = $this->actingAs($user)->get(route('mahasiswa.notifikasi.index'));
        $r->assertOk();
        $this->assertStringContainsString('ditolak', $r->getContent());
        $html = $r->getContent();
        $this->assertSame(1, substr_count($html, 'text-bg-danger">Baru<'));

        // Kunjungan Semua menandai semua status sudah dilihat.
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:10:00', 'Asia/Makassar'));
        $r = $this->actingAs($user)->get(route('mahasiswa.notifikasi.index'));
        $r->assertOk();
        $this->assertSame(0, substr_count($r->getContent(), 'text-bg-danger">Baru<'));
    }

    public function test_batas_tiga_puluh_item_dan_keadaan_kosong_halaman(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 10:00:00', 'Asia/Makassar'));

        [$user, $mhs] = $this->buatMahasiswa();

        $r = $this->actingAs($user)->get(route('mahasiswa.notifikasi.index'));
        $r->assertOk()
            ->assertSee('Belum ada notifikasi')
            ->assertSee('Kabar pengajuan Anda akan muncul di sini.');

        $r = $this->actingAs($user)->get(route('mahasiswa.notifikasi.index', ['status' => 'ditolak']));
        $r->assertOk()
            ->assertSee('Belum ada notifikasi')
            ->assertSee('Belum ada notifikasi dengan status ini.');

        $pengajuan = $this->buatPengajuan($mhs, 'Surat Banyak');
        for ($i = 1; $i <= 35; $i++) {
            $this->buatRiwayat($pengajuan, StatusPengajuan::Diproses, now()->toImmutable()->addMinutes($i), 'catatan-' . $i);
        }

        $r = $this->actingAs($user)->get(route('mahasiswa.notifikasi.index'));
        $r->assertOk();
        $this->assertSame(30, substr_count($r->getContent(), 'list-group-item-action sigap-notif-row'));
    }
}
