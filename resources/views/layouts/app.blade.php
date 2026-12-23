@php
    $pengguna = auth()->user();
    $roleAktif = $pengguna->role->value;

    // Data pusat tindakan topbar: hanya memakai data yang sudah tersedia di sistem.
    $notifTotal = 0;
    $notifMahasiswa = null;
    $notifKajur = collect();
    $notifOperator = null;
    $layananHariIni = null;
    $adminHeader = null;
    $kajurHeader = null;
    $pengajuanPerStatus = collect();
    $mahasiswaBerjalan = 0;
    $mahasiswaSelesai = 0;

    if ($roleAktif === 'mahasiswa') {
        $notifMahasiswa = \App\Http\Controllers\Mahasiswa\NotifikasiController::ringkasan();
        $notifTotal = (int) $notifMahasiswa['total'];

        $mahasiswa = $pengguna->mahasiswa;
        if ($mahasiswa) {
            $pengajuanPerStatus = \App\Models\Pengajuan::toBase()
                ->where('mahasiswa_id', $mahasiswa->id)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $mahasiswaSelesai = (int) ($pengajuanPerStatus[\App\StatusPengajuan::Selesai->value] ?? 0);
            $mahasiswaBerjalan = (int) $pengajuanPerStatus->sum()
                - $mahasiswaSelesai
                - (int) ($pengajuanPerStatus[\App\StatusPengajuan::Ditolak->value] ?? 0)
                - (int) ($pengajuanPerStatus[\App\StatusPengajuan::Draft->value] ?? 0);
        }

        $layananHariIni = app(\App\Services\LayananHarianOperatorService::class)->ringkasanHariIni();
    } elseif ($roleAktif === 'kajur') {
        $notifKajur = \App\Models\Notifikasi::where('user_id', $pengguna->id)
            ->whereNotNull('pengajuan_id')
            ->latest()
            ->take(8)
            ->get();
        $notifTotal = \App\Models\Notifikasi::where('user_id', $pengguna->id)
            ->whereNotNull('pengajuan_id')
            ->whereNull('read_at')
            ->count();

        $pejabatKajur = $pengguna->pejabat;
        $kajurHeader = [
            'menunggu_ttd' => \App\Models\Pengajuan::where('status', \App\StatusPengajuan::MenungguTtd)->count(),
            'arsip' => \App\Models\Pengajuan::sudahDitandatangani()->count(),
            'pejabat' => $pejabatKajur,
            'ttd_siap' => $pejabatKajur && $pejabatKajur->is_active && filled($pejabatKajur->file_ttd),
        ];
    } elseif ($roleAktif === 'operator') {
        $notifOperator = \App\Http\Controllers\Operator\PengajuanController::ringkasanStatus();
        $notifTotal = (int) ($notifOperator['total_tindakan'] ?? 0);
        $layananHariIni = app(\App\Services\LayananHarianOperatorService::class)->ringkasanHariIni();
    } elseif ($roleAktif === 'super_admin') {
        $penggunaNonaktif = \App\Models\User::where('is_active', false)->count();
        $operatorAktif = \App\Models\User::where('role', \App\RoleUser::Operator->value)
            ->where('is_active', true)
            ->count();
        $pejabatAktif = \App\Models\Pejabat::where('is_active', true)->get();
        $ttdBelum = $pejabatAktif->filter(fn ($pejabat) => blank($pejabat->file_ttd))->count();
        $jenisAktif = \App\Models\JenisSurat::where('is_active', true)->count();
        $jenisTotal = \App\Models\JenisSurat::count();
        $templateAktif = \App\Models\TemplateSurat::where('is_active', true)->count();
        $templateTotal = \App\Models\TemplateSurat::count();
        $liburTerdekat = \App\Models\HariLibur::whereDate(
            'tanggal',
            '>=',
            now(\App\Services\LayananHarianOperatorService::ZONA_WAKTU)->toDateString()
        )->orderBy('tanggal')->first();

        $warnings = [];

        if ($operatorAktif === 0) {
            $warnings[] = [
                'judul' => 'Operator belum siap',
                'pesan' => 'Belum ada operator aktif. Pengajuan tidak dapat diproses.',
                'url' => route('admin.users.index', ['role' => 'operator']),
            ];
        }

        if ($pejabatAktif->isEmpty()) {
            $warnings[] = [
                'judul' => 'Ketua jurusan belum siap',
                'pesan' => 'Belum ada ketua jurusan aktif.',
                'url' => route('admin.users.index', ['role' => 'kajur']),
            ];
        } elseif ($ttdBelum > 0) {
            $warnings[] = [
                'judul' => 'Tanda tangan belum lengkap',
                'pesan' => "{$ttdBelum} ketua jurusan belum mengunggah tanda tangan.",
                'url' => route('admin.users.index', ['role' => 'kajur']),
            ];
        }

        if ($jenisAktif === 0) {
            $warnings[] = [
                'judul' => 'Jenis surat belum siap',
                'pesan' => 'Belum ada jenis surat aktif.',
                'url' => route('admin.jenis-surat.index'),
            ];
        }

        if ($templateAktif === 0) {
            $warnings[] = [
                'judul' => 'Template surat belum siap',
                'pesan' => 'Belum ada template surat aktif.',
                'url' => route('admin.template.index'),
            ];
        }

        $adminHeader = [
            'pengguna_nonaktif' => $penggunaNonaktif,
            'operator_aktif' => $operatorAktif,
            'kajur_aktif' => $pejabatAktif->count(),
            'ttd_belum' => $ttdBelum,
            'jenis_aktif' => $jenisAktif,
            'jenis_total' => $jenisTotal,
            'template_aktif' => $templateAktif,
            'template_total' => $templateTotal,
            'libur_terdekat' => $liburTerdekat,
            'warnings' => $warnings,
        ];
        $notifTotal = $penggunaNonaktif + count($warnings);
    }

    $kataNama = preg_split('/\s+/', trim((string) $pengguna->name), -1, PREG_SPLIT_NO_EMPTY);
    $inisial = '';
    foreach (array_slice($kataNama ?: ['?'], 0, 2) as $kata) {
        $inisial .= mb_strtoupper(mb_substr($kata, 0, 1));
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | SIGAP UNG</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/sigap.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="app-body">
    <div class="app-shell" id="appShell">

        {{-- SIDEBAR --}}
        <aside class="app-sidebar" id="appSidebar" aria-label="Navigasi utama">
            <a href="{{ route($pengguna->role->dashboardRoute()) }}" class="sidebar-brand">
                <img src="/images/logo-ung.png" alt="Logo Universitas Negeri Gorontalo" class="sidebar-brand-logo">
                <span class="sidebar-brand-text">
                    <span class="sidebar-brand-name">SIGAP</span>
                    <span class="sidebar-brand-sub">Universitas Negeri Gorontalo</span>
                </span>
            </a>

            <div class="sidebar-scroll">
                @include('layouts.sidebar.' . $roleAktif)
            </div>

            <div class="sidebar-footer d-none d-lg-block">
                <button type="button" class="sidebar-collapse-btn" data-sidebar-toggle
                        aria-controls="appSidebar" aria-expanded="true"
                        aria-label="Perkecil atau perbesar sidebar">
                    <i class="bi bi-chevron-double-left"></i>
                    <span class="sidebar-collapse-label">Perkecil sidebar</span>
                </button>
            </div>
        </aside>

        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        {{-- KONTEN --}}
        <div class="app-content">

            {{-- TOPBAR --}}
            <header class="app-topbar">
                <button type="button" class="topbar-icon-btn" data-sidebar-toggle
                        aria-controls="appSidebar" aria-expanded="true"
                        aria-label="Buka atau tutup menu">
                    <i class="bi bi-list"></i>
                </button>

                <div class="topbar-title-wrap">
                    <span class="topbar-eyebrow">SIGAP &middot; UNG</span>
                    <span class="topbar-title">@yield('title')</span>
                </div>

                <div class="topbar-actions">

                    @if ($roleAktif === 'mahasiswa' && $notifMahasiswa !== null)
                        <x-topbar-notif
                            :total="$notifTotal"
                            :label="'Pusat Notifikasi Mahasiswa: ' . $notifTotal . ' notifikasi baru'">
                            @include('layouts.partials.topbar.mahasiswa')
                        </x-topbar-notif>
                    @elseif ($roleAktif === 'kajur')
                        <x-topbar-notif
                            :total="$notifTotal"
                            :label="'Pusat Tanda Tangan: ' . $notifTotal . ' surat baru'">
                            @include('layouts.partials.topbar.kajur')
                        </x-topbar-notif>
                    @elseif ($roleAktif === 'operator' && $notifOperator !== null)
                        <x-topbar-notif
                            :total="$notifTotal"
                            badge="badge-total-tindakan"
                            :label="'Pusat Tindakan Operator: ' . $notifTotal . ' pekerjaan perlu tindakan'"
                            menu="sigap-dropdown-operator">
                            @include('layouts.partials.topbar.operator')
                        </x-topbar-notif>
                    @elseif ($roleAktif === 'super_admin' && $adminHeader !== null)
                        <x-topbar-notif
                            :total="$notifTotal"
                            :label="'Pusat Pemeriksaan: ' . $notifTotal . ' perlu diperiksa'">
                            @include('layouts.partials.topbar.admin')
                        </x-topbar-notif>
                    @endif

                    <span class="topbar-divider d-none d-md-inline-block"></span>

                    {{-- PROFIL --}}
                    <div class="dropdown">
                        <button type="button" class="topbar-profile" data-bs-toggle="dropdown"
                                data-bs-popper-config='{"strategy":"fixed"}'
                                aria-expanded="false" aria-label="Menu profil">
                            <span class="topbar-avatar" aria-hidden="true">{{ $inisial }}</span>
                            <span class="topbar-profile-text">
                                <span class="topbar-profile-name">{{ $pengguna->name }}</span>
                                <span class="topbar-profile-role">{{ $pengguna->role->label() }}</span>
                            </span>
                            <i class="bi bi-chevron-down small text-muted d-none d-md-inline"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end sigap-dropdown-profile">
                            <div class="sigap-profile-head">
                                <span class="topbar-avatar" aria-hidden="true">{{ $inisial }}</span>
                                <span class="topbar-profile-text">
                                    <span class="topbar-profile-name" title="{{ $pengguna->name }}">{{ $pengguna->name }}</span>
                                    <span class="topbar-profile-role">{{ $pengguna->role->label() }}</span>
                                </span>
                            </div>
                            <div class="sigap-profile-menu">
                                @if ($roleAktif === 'mahasiswa')
                                    <a class="dropdown-item" href="{{ route('mahasiswa.profil.edit') }}">
                                        <i class="bi bi-person"></i>Profil saya
                                    </a>
                                    <a class="dropdown-item" href="{{ route('mahasiswa.notifikasi.index') }}">
                                        <i class="bi bi-bell"></i>Notifikasi
                                    </a>
                                @else
                                    <span class="dropdown-item-text small text-muted d-block px-2 pb-1">
                                        {{ $pengguna->email }}
                                    </span>
                                @endif
                                <div class="dropdown-divider my-1"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right"></i>Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- ISI HALAMAN --}}
            <main class="app-main">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
                        <i class="bi bi-check-circle flex-shrink-0"></i>
                        <div class="flex-grow-1">{{ session('success') }}</div>
                        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle flex-shrink-0"></i>
                        <div class="flex-grow-1">{{ session('error') }}</div>
                        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/sigap.js') }}"></script>
    @stack('scripts')
</body>
</html>
