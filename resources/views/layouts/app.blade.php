@php
    $pengguna = auth()->user();
    $roleAktif = $pengguna->role->value;

    // Data notifikasi topbar: hanya memakai data yang sudah tersedia di sistem.
    $notifTotal = 0;
    $notifMahasiswa = null;
    $notifKajur = collect();

    if ($roleAktif === 'mahasiswa') {
        $notifMahasiswa = \App\Http\Controllers\Mahasiswa\NotifikasiController::ringkasan();
        $notifTotal = (int) $notifMahasiswa['total'];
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
                <button type="button" class="topbar-icon-btn" data-sidebar-toggle aria-label="Buka atau tutup menu">
                    <i class="bi bi-list"></i>
                </button>

                <div class="topbar-title-wrap">
                    <span class="topbar-eyebrow">SIGAP &middot; UNG</span>
                    <span class="topbar-title">@yield('title')</span>
                </div>

                <div class="topbar-actions">

                    @if ($roleAktif === 'mahasiswa' && $notifMahasiswa !== null)
                        {{-- NOTIFIKASI (terpisah dari profil) --}}
                        <div class="dropdown topbar-bell">
                            <button type="button" class="topbar-icon-btn" data-bs-toggle="dropdown"
                                    data-bs-popper-config='{"strategy":"fixed"}'
                                    aria-expanded="false" aria-label="Notifikasi">
                                <i class="bi bi-bell"></i>
                                @if ($notifTotal > 0)
                                    <span class="topbar-bell-badge">{{ $notifTotal > 99 ? '99+' : $notifTotal }}</span>
                                @endif
                            </button>
                            <div class="dropdown-menu dropdown-menu-end sigap-dropdown-notif">
                                <div class="sigap-dropdown-head">
                                    <span>Notifikasi</span>
                                    <a href="{{ route('mahasiswa.notifikasi.index') }}">Lihat semua</a>
                                </div>
                                <div class="sigap-dropdown-body">
                                    @php $adaNotif = false; @endphp
                                    @foreach ($notifMahasiswa['per_status'] as $item)
                                        @if ($item['jumlah'] > 0)
                                            @php $adaNotif = true; @endphp
                                            <a href="{{ route('mahasiswa.notifikasi.index', ['status' => $item['status']->value]) }}"
                                               class="sigap-notif-item is-unread">
                                                <span class="sigap-notif-dot"></span>
                                                <span class="flex-grow-1">
                                                    <span class="sigap-notif-title d-block">
                                                        Status: {{ $item['status']->label() }}
                                                    </span>
                                                    <span class="sigap-notif-meta d-block">
                                                        {{ $item['jumlah'] }} pengajuan dengan status ini
                                                    </span>
                                                </span>
                                            </a>
                                        @endif
                                    @endforeach
                                    @if (! $adaNotif)
                                        <div class="sigap-dropdown-empty">
                                            <i class="bi bi-bell-slash d-block mb-1 fs-5"></i>
                                            Belum ada notifikasi baru.
                                        </div>
                                    @endif
                                </div>
                                <div class="sigap-dropdown-foot">
                                    <a href="{{ route('mahasiswa.notifikasi.index') }}">Buka semua notifikasi</a>
                                </div>
                            </div>
                        </div>
                    @elseif ($roleAktif === 'kajur')
                        <div class="dropdown topbar-bell">
                            <button type="button" class="topbar-icon-btn" data-bs-toggle="dropdown"
                                    data-bs-popper-config='{"strategy":"fixed"}'
                                    aria-expanded="false" aria-label="Notifikasi">
                                <i class="bi bi-bell"></i>
                                @if ($notifTotal > 0)
                                    <span class="topbar-bell-badge">{{ $notifTotal > 99 ? '99+' : $notifTotal }}</span>
                                @endif
                            </button>
                            <div class="dropdown-menu dropdown-menu-end sigap-dropdown-notif">
                                <div class="sigap-dropdown-head">
                                    <span>Notifikasi Surat</span>
                                    <a href="{{ route('kajur.surat.index') }}">Daftar surat</a>
                                </div>
                                <div class="sigap-dropdown-body">
                                    @forelse ($notifKajur as $n)
                                        <a href="{{ route('kajur.surat.index') }}"
                                           class="sigap-notif-item {{ $n->read_at ? '' : 'is-unread' }}">
                                            <span class="sigap-notif-dot {{ $n->read_at ? 'is-read' : '' }}"></span>
                                            <span class="flex-grow-1">
                                                <span class="sigap-notif-title d-block">{{ $n->judul }}</span>
                                                <span class="sigap-notif-meta d-block">
                                                    {{ $n->pesan }} &middot; {{ $n->created_at->diffForHumans() }}
                                                </span>
                                            </span>
                                        </a>
                                    @empty
                                        <div class="sigap-dropdown-empty">
                                            <i class="bi bi-bell-slash d-block mb-1 fs-5"></i>
                                            Belum ada notifikasi.
                                        </div>
                                    @endforelse
                                </div>
                                <div class="sigap-dropdown-foot">
                                    <a href="{{ route('kajur.surat.index') }}">Lihat daftar surat</a>
                                </div>
                            </div>
                        </div>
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
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
                        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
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
