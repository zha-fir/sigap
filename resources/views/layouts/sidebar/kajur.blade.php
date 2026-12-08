@php
    $isArsipActive = request()->routeIs('kajur.arsip.*');
    $routePengajuan = request()->route('pengajuan');
    $kodeJenisAktif = request()->query('jenis')
        ?? ($isArsipActive && $routePengajuan instanceof \App\Models\Pengajuan ? $routePengajuan->jenisSurat?->kode : null);
@endphp

<ul class="nav flex-column gap-1 sidebar-nav">
    <li class="nav-item">
        <a class="nav-link d-flex align-items-center gap-2 {{ request()->routeIs('kajur.dashboard') ? 'active' : '' }}"
           href="{{ route('kajur.dashboard') }}">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link d-flex align-items-center gap-2 {{ request()->routeIs('kajur.ttd.*') ? 'active' : '' }}"
           href="{{ route('kajur.ttd.edit') }}">
            <i class="bi bi-pen"></i>
            <span>Pengaturan TTD</span>
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('kajur.surat.*') ? 'active' : '' }}"
           href="{{ route('kajur.surat.index') }}">
            <span class="d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-text"></i>
                <span>Daftar Surat</span>
            </span>

            @if ($jumlahSuratBaru > 0)
                <span class="badge rounded-pill bg-danger">
                    {{ $jumlahSuratBaru }}
                </span>
            @endif
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link d-flex justify-content-between align-items-center {{ $isArsipActive ? 'active' : '' }}"
           data-bs-toggle="collapse"
           href="#arsipSuratMenu"
           role="button"
           aria-expanded="{{ $isArsipActive ? 'true' : 'false' }}"
           aria-controls="arsipSuratMenu">
            <span class="d-flex align-items-center gap-2">
                <i class="bi bi-archive"></i>
                <span>Arsip Surat</span>
            </span>
            <i class="bi bi-chevron-down small chevron-icon"></i>
        </a>

        <div class="collapse {{ $isArsipActive ? 'show' : '' }}" id="arsipSuratMenu">
            <ul class="nav flex-column gap-1 mt-1 sidebar-submenu">
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center {{ $isArsipActive && ! $kodeJenisAktif ? 'submenu-active' : '' }}"
                       href="{{ route('kajur.arsip.index') }}">
                        <span>Semua Arsip</span>
                    </a>
                </li>

                @foreach ($arsipJenisSurats ?? [] as $jenis)
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center {{ $isArsipActive && $kodeJenisAktif === $jenis->kode ? 'submenu-active' : '' }}"
                           href="{{ route('kajur.arsip.index', ['jenis' => $jenis->kode]) }}">
                            <span>{{ $jenis->nama }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </li>
</ul>
