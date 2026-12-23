<ul class="sigap-nav">
    <li>
        <a class="sigap-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
           href="{{ route('admin.dashboard') }}" data-tooltip="Dashboard"
           @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-speedometer2"></i></span>
            <span class="sigap-nav-label">Dashboard</span>
        </a>
    </li>
    <li>
        <a class="sigap-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"
           href="{{ route('admin.users.index') }}" data-tooltip="Kelola Pengguna"
           @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-people"></i></span>
            <span class="sigap-nav-label">Kelola Pengguna</span>
        </a>
    </li>

    <li class="sigap-nav-section">Data Master</li>
    <li>
        <a class="sigap-nav-link {{ request()->routeIs('admin.program-studi.*') ? 'active' : '' }}"
           href="{{ route('admin.program-studi.index') }}" data-tooltip="Program Studi"
           @if (request()->routeIs('admin.program-studi.*')) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-mortarboard"></i></span>
            <span class="sigap-nav-label">Program Studi</span>
        </a>
    </li>
    <li>
        <a class="sigap-nav-link {{ request()->routeIs('admin.jenis-surat.*') ? 'active' : '' }}"
           href="{{ route('admin.jenis-surat.index') }}" data-tooltip="Jenis Surat"
           @if (request()->routeIs('admin.jenis-surat.*')) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-file-earmark"></i></span>
            <span class="sigap-nav-label">Jenis Surat</span>
        </a>
    </li>
    <li>
        <a class="sigap-nav-link {{ request()->routeIs('admin.template.*') ? 'active' : '' }}"
           href="{{ route('admin.template.index') }}" data-tooltip="Template Surat"
           @if (request()->routeIs('admin.template.*')) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-file-earmark-text"></i></span>
            <span class="sigap-nav-label">Template Surat</span>
        </a>
    </li>

    <li class="sigap-nav-section">Sistem</li>
    <li>
        <a class="sigap-nav-link {{ request()->routeIs('admin.pengaturan.*') ? 'active' : '' }}"
           href="{{ route('admin.pengaturan.edit') }}" data-tooltip="Pengaturan"
           @if (request()->routeIs('admin.pengaturan.*')) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-gear"></i></span>
            <span class="sigap-nav-label">Pengaturan</span>
        </a>
    </li>
    <li>
        <a class="sigap-nav-link {{ request()->routeIs('admin.hari-libur.*') ? 'active' : '' }}"
           href="{{ route('admin.hari-libur.index') }}" data-tooltip="Hari Libur"
           @if (request()->routeIs('admin.hari-libur.*')) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-calendar-x"></i></span>
            <span class="sigap-nav-label">Hari Libur</span>
        </a>
    </li>
    {{-- <li>
        <a class="sigap-nav-link {{ request()->routeIs('admin.log.*') ? 'active' : '' }}"
           href="{{ route('admin.log.index') }}" data-tooltip="Log Aktivitas"
           @if (request()->routeIs('admin.log.*')) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-clock-history"></i></span>
            <span class="sigap-nav-label">Log Aktivitas</span>
        </a>
    </li> --}}
</ul>
