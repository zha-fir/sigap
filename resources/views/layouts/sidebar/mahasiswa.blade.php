@php
    $notif = \App\Http\Controllers\Mahasiswa\NotifikasiController::ringkasan();
    $dashboardAktif = request()->routeIs('mahasiswa.dashboard');
    $pengajuanAktif = request()->routeIs('mahasiswa.pengajuan.*');
    $notifikasiAktif = request()->routeIs('mahasiswa.notifikasi.*');
    $profilAktif = request()->routeIs('mahasiswa.profil.*');
@endphp

<ul class="sigap-nav">
    <li>
        <a class="sigap-nav-link {{ $dashboardAktif ? 'active' : '' }}"
           href="{{ route('mahasiswa.dashboard') }}"
           data-tooltip="Dashboard" @if ($dashboardAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-speedometer2"></i></span>
            <span class="sigap-nav-label">Dashboard</span>
        </a>
    </li>
    <li>
        <a class="sigap-nav-link {{ $pengajuanAktif ? 'active' : '' }}"
           href="{{ route('mahasiswa.pengajuan.index') }}"
           data-tooltip="Daftar Pengajuan" @if ($pengajuanAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-envelope-paper"></i></span>
            <span class="sigap-nav-label">Daftar Pengajuan</span>
        </a>
    </li>
    <li>
        <a class="sigap-nav-link {{ $notifikasiAktif ? 'active' : '' }}"
           href="{{ route('mahasiswa.notifikasi.index') }}"
           data-tooltip="Semua Notifikasi" @if ($notifikasiAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-bell"></i></span>
            <span class="sigap-nav-label">Semua Notifikasi</span>
            <span class="sigap-nav-badge text-bg-danger {{ $notif['total'] > 0 ? '' : 'd-none' }}">{{ $notif['total'] > 99 ? '99+' : $notif['total'] }}</span>
        </a>
    </li>
    <li>
        <a class="sigap-nav-link {{ $profilAktif ? 'active' : '' }}"
           href="{{ route('mahasiswa.profil.edit') }}"
           data-tooltip="Profil" @if ($profilAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-person-circle"></i></span>
            <span class="sigap-nav-label">Profil</span>
        </a>
    </li>
</ul>
