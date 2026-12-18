@php
    $isArsipActive = request()->routeIs('kajur.arsip.*');
    $routePengajuan = request()->route('pengajuan');
    $kodeJenisAktif = request()->query('jenis')
        ?? ($isArsipActive && $routePengajuan instanceof \App\Models\Pengajuan ? $routePengajuan->jenisSurat?->kode : null);
@endphp

<ul class="sigap-nav">
    <li>
        <a class="sigap-nav-link {{ request()->routeIs('kajur.dashboard') ? 'active' : '' }}"
           href="{{ route('kajur.dashboard') }}" data-tooltip="Dashboard">
            <span class="sigap-nav-icon"><i class="bi bi-speedometer2"></i></span>
            <span class="sigap-nav-label">Dashboard</span>
        </a>
    </li>

    <li>
        <a class="sigap-nav-link {{ request()->routeIs('kajur.ttd.*') ? 'active' : '' }}"
           href="{{ route('kajur.ttd.edit') }}" data-tooltip="Pengaturan TTD">
            <span class="sigap-nav-icon"><i class="bi bi-pen"></i></span>
            <span class="sigap-nav-label">Pengaturan TTD</span>
        </a>
    </li>

    <li>
        <a class="sigap-nav-link {{ request()->routeIs('kajur.surat.*') ? 'active' : '' }}"
           href="{{ route('kajur.surat.index') }}" data-tooltip="Daftar Surat">
            <span class="sigap-nav-icon"><i class="bi bi-file-earmark-text"></i></span>
            <span class="sigap-nav-label">Daftar Surat</span>
            @if ($jumlahSuratBaru > 0)
                <span class="sigap-nav-badge text-bg-danger">{{ $jumlahSuratBaru }}</span>
            @endif
        </a>
    </li>

    <li>
        <a class="sigap-nav-link {{ $isArsipActive ? 'active' : '' }}"
           data-bs-toggle="collapse"
           href="#arsipSuratMenu"
           role="button"
           aria-expanded="{{ $isArsipActive ? 'true' : 'false' }}"
           aria-controls="arsipSuratMenu"
           data-tooltip="Arsip Surat">
            <span class="sigap-nav-icon"><i class="bi bi-archive"></i></span>
            <span class="sigap-nav-label">Arsip Surat</span>
            <i class="bi bi-chevron-down sigap-nav-chevron"></i>
        </a>

        <div class="collapse {{ $isArsipActive ? 'show' : '' }}" id="arsipSuratMenu">
            <ul class="sigap-submenu">
                <li>
                    <a class="sigap-nav-link {{ $isArsipActive && ! $kodeJenisAktif ? 'submenu-active' : '' }}"
                       href="{{ route('kajur.arsip.index') }}">
                        <span class="sigap-nav-label">Semua Arsip</span>
                    </a>
                </li>
                @foreach ($arsipJenisSurats ?? [] as $jenis)
                    <li>
                        <a class="sigap-nav-link {{ $isArsipActive && $kodeJenisAktif === $jenis->kode ? 'submenu-active' : '' }}"
                           href="{{ route('kajur.arsip.index', ['jenis' => $jenis->kode]) }}">
                            <span class="sigap-nav-label">{{ $jenis->nama }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </li>
</ul>
