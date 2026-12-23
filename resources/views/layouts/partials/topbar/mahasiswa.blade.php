@php
    $ringkasanPerStatus = collect($notifMahasiswa['per_status'] ?? [])
        ->keyBy(fn ($item) => $item['status']->value);

    $layanan = $layananHariIni ?? null;
    $layananAktif = $layanan['layanan'] ?? null;
    $labelLayanan = 'Tutup';
    $warnaLayanan = 'secondary';
    $statusLayanan = 'tutup';

    if (($layanan['status_kehadiran'] ?? 'hadir') === 'izin') {
        $labelLayanan = 'Izin';
        $warnaLayanan = 'warning';
        $statusLayanan = 'izin';
    } elseif (($layanan['akhir_pekan'] ?? false) || ($layanan['hari_libur'] ?? false)) {
        $labelLayanan = 'Libur';
    } elseif ((int) ($layanan['kuota'] ?? 0) > 0) {
        $statusLayanan = 'buka';
        if ($layananAktif && $layananAktif->dibuka_at) {
            $labelLayanan = 'Buka';
            $warnaLayanan = 'success';
        } else {
            $labelLayanan = 'Belum dibuka';
            $warnaLayanan = 'warning';
        }
    }

    $tanggalTampil = isset($layanan['tanggal'])
        ? $layanan['tanggal']->locale('id')->translatedFormat('l, d F Y')
        : now()->locale('id')->translatedFormat('l, d F Y');
    $catatanPergeseran = $layanan['catatan_pergeseran'] ?? null;

    $statusAksi = [
        \App\StatusPengajuan::PerluRevisi,
        \App\StatusPengajuan::SiapDiambil,
        \App\StatusPengajuan::Ditolak,
        \App\StatusPengajuan::Diproses,
        \App\StatusPengajuan::MenungguTtd,
        \App\StatusPengajuan::Ditandatangani,
        \App\StatusPengajuan::Selesai,
    ];
    $adaAksi = false;
@endphp

<div class="sigap-operator-head">
    <div class="sigap-operator-head-main">
        <span class="sigap-operator-head-title">Pusat Notifikasi</span>
        <span class="sigap-operator-head-date">{{ $tanggalTampil }}</span>
    </div>
    <span class="sigap-operator-head-total">
        <strong>{{ (int) $notifTotal }}</strong>
        <span>notifikasi baru</span>
    </span>
</div>

<div class="sigap-dropdown-body">
    <div class="sigap-operator-context">
        <div class="sigap-operator-context-main">
            <span class="badge text-bg-{{ $warnaLayanan }}">{{ $labelLayanan }}</span>
            <span class="sigap-operator-context-text">
                @if ($statusLayanan === 'buka')
                    Kuota terpakai <strong>{{ (int) ($layanan['sudah_dibuka'] ?? 0) }}</strong>
                    &middot; sisa <strong>{{ (int) ($layanan['sisa_kuota'] ?? 0) }}</strong>
                @elseif ($statusLayanan === 'izin')
                    Operator hari ini izin.
                @elseif (($layanan['akhir_pekan'] ?? false) || ($layanan['hari_libur'] ?? false))
                    Hari ini bukan hari layanan.
                @else
                    Kuota layanan hari ini kosong atau ditutup.
                @endif
            </span>
        </div>
        @if ($catatanPergeseran)
            <div class="sigap-operator-context-note">
                <i class="bi bi-clock-history"></i>
                <span>{{ $catatanPergeseran }}</span>
            </div>
        @endif
        <a href="{{ route('mahasiswa.dashboard') }}" class="sigap-operator-context-link">
            <i class="bi bi-info-circle"></i>Lihat info layanan
        </a>
    </div>

    <div class="sigap-operator-cards is-two">
        <a href="{{ route('mahasiswa.pengajuan.index') }}" class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-hourglass-split"></i></span>
            <span class="sigap-operator-card-value">{{ (int) $mahasiswaBerjalan }}</span>
            <span class="sigap-operator-card-label">Pengajuan berjalan</span>
        </a>
        <a href="{{ route('mahasiswa.pengajuan.index', ['status' => \App\StatusPengajuan::Selesai->value]) }}" class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-check2-circle"></i></span>
            <span class="sigap-operator-card-value">{{ (int) $mahasiswaSelesai }}</span>
            <span class="sigap-operator-card-label">Pengajuan selesai</span>
        </a>
    </div>

    <div class="sigap-notif-group-title">Perlu perhatian</div>

    @foreach ($statusAksi as $status)
        @php
            $jumlah = (int) ($ringkasanPerStatus[$status->value]['jumlah'] ?? 0);
            $prioritas = in_array($status, [
                \App\StatusPengajuan::PerluRevisi,
                \App\StatusPengajuan::SiapDiambil,
                \App\StatusPengajuan::Ditolak,
            ], true);
        @endphp
        @if ($jumlah > 0)
            @php $adaAksi = true; @endphp
            <a href="{{ route('mahasiswa.notifikasi.index', ['status' => $status->value]) }}"
               class="sigap-notif-item sigap-operator-notif-item {{ $prioritas ? 'is-priority' : '' }}">
                <span class="sigap-nav-dot text-{{ $status->badge() }}"></span>
                <span class="flex-grow-1 min-w-0">
                    <span class="sigap-notif-title d-block">{{ $status->label() }}</span>
                    <span class="sigap-notif-meta d-block">
                        {{ $prioritas ? 'Perlu ditindaklanjuti' : 'Perkembangan pengajuan' }}
                    </span>
                </span>
                <span class="sigap-operator-notif-count text-bg-{{ $status->badge() }}">
                    {{ $jumlah > 99 ? '99+' : $jumlah }}
                </span>
                <i class="bi bi-chevron-right sigap-operator-task-chevron"></i>
            </a>
        @endif
    @endforeach

    @if (! $adaAksi)
        <div class="sigap-operator-empty">
            <i class="bi bi-bell-slash"></i>
            <span>Tidak ada notifikasi baru.</span>
        </div>
    @endif
</div>

<div class="sigap-dropdown-foot sigap-operator-foot">
    <a href="{{ route('mahasiswa.pengajuan.index') }}"><i class="bi bi-folder2-open"></i>Pengajuan</a>
    <a href="{{ route('mahasiswa.pengajuan.create') }}"><i class="bi bi-plus-lg"></i>Buat Pengajuan</a>
    <a href="{{ route('mahasiswa.notifikasi.index') }}"><i class="bi bi-bell"></i>Semua Notifikasi</a>
</div>
