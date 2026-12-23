@php
    $isArsipActive = request()->routeIs('kajur.arsip.*');
    $routePengajuan = request()->route('pengajuan');
    $kodeJenisAktif = request()->query('jenis')
        ?? ($isArsipActive && $routePengajuan instanceof \App\Models\Pengajuan ? $routePengajuan->jenisSurat?->kode : null);
    $semuaArsipAktif = $isArsipActive && ! $kodeJenisAktif;

    $dashboardAktif = request()->routeIs('kajur.dashboard');
    $ttdAktif = request()->routeIs('kajur.ttd.*');
    $suratAktif = request()->routeIs('kajur.surat.*');
@endphp

<ul class="sigap-nav">
    <li>
        <a class="sigap-nav-link {{ $dashboardAktif ? 'active' : '' }}"
           href="{{ route('kajur.dashboard') }}" data-tooltip="Dashboard"
           @if ($dashboardAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-speedometer2"></i></span>
            <span class="sigap-nav-label">Dashboard</span>
        </a>
    </li>

    <li>
        <a class="sigap-nav-link {{ $ttdAktif ? 'active' : '' }}"
           href="{{ route('kajur.ttd.edit') }}" data-tooltip="Pengaturan TTD"
           @if ($ttdAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-pen"></i></span>
            <span class="sigap-nav-label">Pengaturan TTD</span>
        </a>
    </li>

    <li>
        <a class="sigap-nav-link {{ $suratAktif ? 'active' : '' }}"
           href="{{ route('kajur.surat.index') }}" data-tooltip="Daftar Surat"
           @if ($suratAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-file-earmark-text"></i></span>
            <span class="sigap-nav-label">Daftar Surat</span>
            <span class="sigap-nav-badge text-bg-danger {{ $jumlahSuratBaru > 0 ? '' : 'd-none' }}">{{ $jumlahSuratBaru > 99 ? '99+' : $jumlahSuratBaru }}</span>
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
                    <a class="sigap-nav-link {{ $semuaArsipAktif ? 'submenu-active' : '' }}"
                       href="{{ route('kajur.arsip.index') }}"
                       @if ($semuaArsipAktif) aria-current="page" @endif>
                        <span class="sigap-nav-label">Semua Arsip</span>
                    </a>
                </li>
                @foreach ($arsipJenisSurats ?? [] as $jenis)
                    @php $jenisArsipAktif = $isArsipActive && $kodeJenisAktif === $jenis->kode; @endphp
                    <li>
                        <a class="sigap-nav-link {{ $jenisArsipAktif ? 'submenu-active' : '' }}"
                           href="{{ route('kajur.arsip.index', ['jenis' => $jenis->kode]) }}"
                           @if ($jenisArsipAktif) aria-current="page" @endif>
                            <span class="sigap-nav-label">{{ $jenis->nama }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </li>
</ul>
