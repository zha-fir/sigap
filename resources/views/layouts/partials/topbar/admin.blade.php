@php
    $warnings = $adminHeader['warnings'] ?? [];
    $adaPerhatian = (int) $adminHeader['pengguna_nonaktif'] > 0 || count($warnings) > 0;
    $liburTerdekat = $adminHeader['libur_terdekat'] ?? null;
@endphp

<div class="sigap-operator-head">
    <div class="sigap-operator-head-main">
        <span class="sigap-operator-head-title">Pusat Pemeriksaan</span>
        <span class="sigap-operator-head-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
    </div>
    <span class="sigap-operator-head-total">
        <strong>{{ (int) $notifTotal }}</strong>
        <span>perlu diperiksa</span>
    </span>
</div>

<div class="sigap-dropdown-body">
    <div class="sigap-operator-cards">
        <a href="{{ route('admin.users.index') }}" class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-person-dash"></i></span>
            <span class="sigap-operator-card-value">{{ (int) $adminHeader['pengguna_nonaktif'] }}</span>
            <span class="sigap-operator-card-label">Pengguna nonaktif</span>
        </a>
        <a href="{{ route('admin.users.index', ['role' => 'operator']) }}" class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-person-check"></i></span>
            <span class="sigap-operator-card-value">{{ (int) $adminHeader['operator_aktif'] }}</span>
            <span class="sigap-operator-card-label">Operator aktif</span>
        </a>
        <a href="{{ route('admin.users.index', ['role' => 'kajur']) }}" class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-person-badge"></i></span>
            <span class="sigap-operator-card-value">{{ (int) $adminHeader['kajur_aktif'] }}</span>
            <span class="sigap-operator-card-label">Kajur aktif</span>
        </a>
    </div>

    <div class="sigap-notif-group-title">Perlu pemeriksaan</div>

    @if ((int) $adminHeader['pengguna_nonaktif'] > 0)
        <a href="{{ route('admin.users.index') }}" class="sigap-warning-item">
            <i class="bi bi-person-dash"></i>
            <span class="flex-grow-1 min-w-0">
                <strong>{{ (int) $adminHeader['pengguna_nonaktif'] }} pengguna nonaktif</strong>
                Menunggu pemeriksaan akun.
            </span>
            <i class="bi bi-chevron-right sigap-operator-task-chevron"></i>
        </a>
    @endif

    @foreach ($warnings as $warning)
        <a href="{{ $warning['url'] }}" class="sigap-warning-item">
            <i class="bi bi-exclamation-triangle"></i>
            <span class="flex-grow-1 min-w-0">
                <strong>{{ $warning['judul'] }}</strong>
                {{ $warning['pesan'] }}
            </span>
            <i class="bi bi-chevron-right sigap-operator-task-chevron"></i>
        </a>
    @endforeach

    @if (! $adaPerhatian)
        <div class="sigap-operator-empty">
            <i class="bi bi-check-circle-fill"></i>
            <span>Semua konfigurasi siap.</span>
        </div>
    @endif

    <div class="sigap-notif-group-title">Kesiapan sistem</div>

    <a href="{{ route('admin.jenis-surat.index') }}" class="sigap-notif-item sigap-operator-notif-item">
        <span class="sigap-nav-dot text-info"></span>
        <span class="flex-grow-1 min-w-0">
            <span class="sigap-notif-title d-block">Jenis surat aktif</span>
            <span class="sigap-notif-meta d-block">
                {{ (int) $adminHeader['jenis_aktif'] }} aktif dari {{ (int) $adminHeader['jenis_total'] }} jenis surat
            </span>
        </span>
        <i class="bi bi-chevron-right sigap-operator-task-chevron"></i>
    </a>

    <a href="{{ route('admin.template.index') }}" class="sigap-notif-item sigap-operator-notif-item">
        <span class="sigap-nav-dot text-success"></span>
        <span class="flex-grow-1 min-w-0">
            <span class="sigap-notif-title d-block">Template surat aktif</span>
            <span class="sigap-notif-meta d-block">
                {{ (int) $adminHeader['template_aktif'] }} aktif dari {{ (int) $adminHeader['template_total'] }} template
            </span>
        </span>
        <i class="bi bi-chevron-right sigap-operator-task-chevron"></i>
    </a>

    <a href="{{ route('admin.users.index', ['role' => 'kajur']) }}" class="sigap-notif-item sigap-operator-notif-item">
        <span class="sigap-nav-dot {{ (int) $adminHeader['ttd_belum'] > 0 ? 'text-warning' : 'text-success' }}"></span>
        <span class="flex-grow-1 min-w-0">
            <span class="sigap-notif-title d-block">Tanda tangan ketua jurusan</span>
            <span class="sigap-notif-meta d-block">
                @if ((int) $adminHeader['ttd_belum'] > 0)
                    {{ (int) $adminHeader['ttd_belum'] }} belum diunggah
                @else
                    Semua ketua jurusan aktif siap
                @endif
            </span>
        </span>
        <i class="bi bi-chevron-right sigap-operator-task-chevron"></i>
    </a>

    <a href="{{ route('admin.hari-libur.index') }}" class="sigap-notif-item sigap-operator-notif-item">
        <span class="sigap-nav-dot text-primary"></span>
        <span class="flex-grow-1 min-w-0">
            <span class="sigap-notif-title d-block">Hari libur terdekat</span>
            <span class="sigap-notif-meta d-block">
                @if ($liburTerdekat)
                    {{ $liburTerdekat->tanggal->locale('id')->translatedFormat('l, d F Y') }}@if ($liburTerdekat->keterangan) &middot; {{ $liburTerdekat->keterangan }}@endif
                @else
                    Belum ada hari libur mendatang
                @endif
            </span>
        </span>
        <i class="bi bi-chevron-right sigap-operator-task-chevron"></i>
    </a>
</div>

<div class="sigap-dropdown-foot sigap-operator-foot">
    <a href="{{ route('admin.users.index') }}"><i class="bi bi-people"></i>Pengguna</a>
    <a href="{{ route('admin.template.index') }}"><i class="bi bi-file-earmark-text"></i>Template</a>
    <a href="{{ route('admin.pengaturan.edit') }}"><i class="bi bi-gear"></i>Pengaturan</a>
    <a href="{{ route('admin.hari-libur.index') }}"><i class="bi bi-calendar-x"></i>Hari Libur</a>
</div>
