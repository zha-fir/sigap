@php
    $notif = \App\Http\Controllers\Mahasiswa\NotifikasiController::ringkasan();
    $statusDibuka = request()->routeIs('mahasiswa.notifikasi.*');
@endphp

<ul class="sigap-nav">
    <li>
        <a class="sigap-nav-link {{ request()->routeIs('mahasiswa.dashboard') ? 'active' : '' }}"
           href="{{ route('mahasiswa.dashboard') }}"
           data-tooltip="Dashboard" @if (request()->routeIs('mahasiswa.dashboard')) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-speedometer2"></i></span>
            <span class="sigap-nav-label">Dashboard</span>
        </a>
    </li>
    <li>
        <a class="sigap-nav-link {{ request()->routeIs('mahasiswa.pengajuan.*') ? 'active' : '' }}"
           href="{{ route('mahasiswa.pengajuan.index') }}"
           data-tooltip="Daftar Pengajuan">
            <span class="sigap-nav-icon"><i class="bi bi-envelope-paper"></i></span>
            <span class="sigap-nav-label">Daftar Pengajuan</span>
        </a>
    </li>

    <li>
        <a href="#statusMahasiswa"
           class="sigap-nav-link {{ $statusDibuka ? 'active' : '' }}"
           data-bs-toggle="collapse" role="button"
           aria-expanded="{{ $statusDibuka ? 'true' : 'false' }}" aria-controls="statusMahasiswa"
           data-tooltip="Notifikasi">
            <span class="sigap-nav-icon"><i class="bi bi-bell"></i></span>
            <span class="sigap-nav-label">Notifikasi</span>
            @if ($notif['total'] > 0)
                <span class="sigap-nav-badge text-bg-danger">{{ $notif['total'] }}</span>
            @endif
            <i class="bi bi-chevron-down sigap-nav-chevron"></i>
        </a>

        <div class="collapse {{ $statusDibuka ? 'show' : '' }}" id="statusMahasiswa">
            <ul class="sigap-submenu">
                <li>
                    <a href="{{ route('mahasiswa.notifikasi.index') }}" class="sigap-nav-link">
                        <span class="sigap-nav-label">Semua notifikasi</span>
                    </a>
                </li>
                @foreach ($notif['per_status'] as $item)
                    <li>
                        <a href="{{ route('mahasiswa.notifikasi.index', ['status' => $item['status']->value]) }}"
                           class="sigap-nav-link d-flex justify-content-between align-items-center gap-2">
                            <span class="d-inline-flex align-items-center gap-2 min-w-0">
                                <span class="sigap-nav-dot text-{{ $item['status']->badge() }}"></span>
                                <span class="sigap-nav-label">{{ $item['status']->label() }}</span>
                            </span>
                            @if ($item['jumlah'] > 0)
                                <span class="sigap-nav-badge text-bg-{{ $item['status']->badge() }}">{{ $item['jumlah'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </li>

    <li>
        <a class="sigap-nav-link {{ request()->routeIs('mahasiswa.profil.*') ? 'active' : '' }}"
           href="{{ route('mahasiswa.profil.edit') }}"
           data-tooltip="Profil">
            <span class="sigap-nav-icon"><i class="bi bi-person-circle"></i></span>
            <span class="sigap-nav-label">Profil</span>
        </a>
    </li>
</ul>
