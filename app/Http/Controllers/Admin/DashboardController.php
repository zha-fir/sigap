<?php

namespace App\Http\Controllers\Admin;

use App\RoleUser;
use App\Http\Controllers\Controller;
use App\Models\Pejabat;
use App\Models\Pengajuan;
use App\Models\Pengaturan;
use App\Models\TemplateSurat;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Kartu ringkasan
        $totalUser         = User::count();
        $userAktif         = User::where('is_active', true)->count();
        $totalPengajuan    = Pengajuan::count();
        $pengajuanBulanIni = Pengajuan::where('created_at', '>=', now()->startOfMonth())->count();
        $pengajuanBerjalan = Pengajuan::whereNotIn('status', ['draft', 'selesai', 'ditolak'])->count();
        $totalTemplate     = TemplateSurat::count();
        $templateAktif     = TemplateSurat::where('is_active', true)->count();

        // 2. Pengguna per role, hasilnya berbentuk ['operator' => 1, 'kajur' => 1, ...]
        $perRole = User::selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        // 3. Pengajuan per status, hasilnya berbentuk ['diajukan' => 1, ...]
        $perStatus = Pengajuan::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // 4. Tren pengajuan 6 bulan terakhir
        $tren = collect(range(5, 0))->map(function ($mundur) {
            $awal = now()->startOfMonth()->subMonths($mundur);

            return [
                'label' => $awal->translatedFormat('M Y'),
                'total' => Pengajuan::whereBetween('created_at', [$awal, $awal->copy()->endOfMonth()])->count(),
            ];
        });
        $trenMaks = max(1, $tren->max('total'));

        // 5. Peringatan yang perlu ditindaklanjuti admin
        $peringatan = $this->peringatan($templateAktif);

        // 6. Lima pengajuan terbaru
        $terbaru = Pengajuan::with(['mahasiswa.user', 'templateSurat'])
            ->latest('id')
            ->take(5)
            ->get();

        // 7. Informasi layanan dari halaman Pengaturan
        $layanan = [
            'jam_mulai'   => Pengaturan::ambil('jam_kerja_mulai', '08:00'),
            'jam_selesai' => Pengaturan::ambil('jam_kerja_selesai', '15:00'),
            'estimasi'    => Pengaturan::ambil('estimasi_proses_hari', 3),
            'batas'       => Pengaturan::ambil('batas_pengambilan_hari', 7),
        ];

        return view('admin.dashboard', compact(
            'totalUser',
            'userAktif',
            'totalPengajuan',
            'pengajuanBulanIni',
            'pengajuanBerjalan',
            'totalTemplate',
            'templateAktif',
            'perRole',
            'perStatus',
            'tren',
            'trenMaks',
            'peringatan',
            'terbaru',
            'layanan'
        ));
    }

    // Mengumpulkan hal-hal yang perlu diperhatikan admin
    private function peringatan(int $templateAktif): array
    {
        $daftar = [];

        // Ketua jurusan
        $pejabatAktif = Pejabat::where('is_active', true)->get();
        if ($pejabatAktif->isEmpty()) {
            $daftar[] = [
                'pesan'  => 'Belum ada ketua jurusan yang aktif, sehingga surat tidak dapat ditandatangani.',
                'url'    => route('admin.users.index', ['role' => 'kajur']),
                'tombol' => 'Kelola pengguna',
            ];
        } elseif ($pejabatAktif->whereNull('file_ttd')->isNotEmpty()) {
            $daftar[] = [
                'pesan'  => 'Gambar tanda tangan ketua jurusan belum diunggah. Minta ketua jurusan mengunggahnya di menu Pengaturan TTD.',
                'url'    => null,
                'tombol' => null,
            ];
        }

        // Operator
        $adaOperator = User::where('role', RoleUser::Operator->value)->where('is_active', true)->exists();
        if (! $adaOperator) {
            $daftar[] = [
                'pesan'  => 'Belum ada operator yang aktif, sehingga pengajuan tidak dapat diproses.',
                'url'    => route('admin.users.index', ['role' => 'operator']),
                'tombol' => 'Kelola pengguna',
            ];
        }

        // Template
        if ($templateAktif === 0) {
            $daftar[] = [
                'pesan'  => 'Tidak ada template surat yang aktif, sehingga mahasiswa tidak dapat mengajukan surat.',
                'url'    => route('admin.template.index'),
                'tombol' => 'Kelola template',
            ];
        }

        // Pengajuan yang melewati estimasi proses
        $estimasi  = (int) Pengaturan::ambil('estimasi_proses_hari', 3);
        $terlambat = Pengajuan::whereIn('status', ['diajukan', 'diproses'])
            ->where('diajukan_at', '<', now()->subDays($estimasi))
            ->count();

        if ($terlambat > 0) {
            $daftar[] = [
                'pesan'  => "{$terlambat} pengajuan belum selesai diproses operator dan sudah melewati estimasi {$estimasi} hari.",
                'url'    => null,
                'tombol' => null,
            ];
        }

        return $daftar;
    }
}
