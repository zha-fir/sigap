@php
    $perluTindakan = $notifOperator['perlu_tindakan'] ?? [];
    $perkembangan = $notifOperator['perkembangan'] ?? [];
    $perStatusOperator = $notifOperator['per_status'] ?? [];

    $labelLayanan = 'Tutup';
    $warnaLayanan = 'secondary';
    $statusLayanan = 'tutup';
    $layananAktif = $layananHariIni['layanan'] ?? null;

    if (($layananHariIni['status_kehadiran'] ?? 'hadir') === 'izin') {
        $labelLayanan = 'Izin';
        $warnaLayanan = 'warning';
        $statusLayanan = 'izin';
    } elseif (($layananHariIni['akhir_pekan'] ?? false) || ($layananHariIni['hari_libur'] ?? false)) {
        $labelLayanan = 'Libur';
    } elseif ((int) ($layananHariIni['kuota'] ?? 0) > 0) {
        $statusLayanan = 'buka';
        if ($layananAktif && $layananAktif->dibuka_at) {
            $labelLayanan = 'Buka';
            $warnaLayanan = 'success';
        } else {
            $labelLayanan = 'Belum dibuka';
            $warnaLayanan = 'warning';
        }
    }

    $jumlahVerifikasi = (int) ($perStatusOperator['diajukan'] ?? 0)
        + (int) ($perStatusOperator['sudah_diperbaiki'] ?? 0);
    $jumlahBuat = (int) ($perStatusOperator['diproses'] ?? 0);
    $jumlahSerahkan = (int) ($perStatusOperator['ditandatangani'] ?? 0)
        + (int) ($perStatusOperator['siap_diambil'] ?? 0);

    $perluTampil = array_values(array_filter(
        $perluTindakan,
        fn ($item) => (int) ($item['jumlah'] ?? 0) > 0
    ));
    $statusPrioritas = $perluTampil[0]['status']->value ?? null;
    $tanggalLayanan = $layananHariIni['tanggal'] ?? null;
    $tanggalTampil = $tanggalLayanan
        ? $tanggalLayanan->locale('id')->translatedFormat('l, d F Y')
        : '';
    $catatanPergeseran = $layananHariIni['catatan_pergeseran'] ?? null;
@endphp

<div class="sigap-operator-head">
    <div class="sigap-operator-head-main">
        <span class="sigap-operator-head-title">Pusat Tindakan</span>
        <span class="sigap-operator-head-date">{{ $tanggalTampil }}</span>
    </div>
    <span class="sigap-operator-head-total">
        <strong id="operatorHeaderTotal">{{ $notifTotal }}</strong>
        <span>perlu tindakan</span>
    </span>
</div>

<div class="sigap-dropdown-body">
    <div class="sigap-operator-context">
        <div class="sigap-operator-context-main">
            <span class="badge text-bg-{{ $warnaLayanan }}">{{ $labelLayanan }}</span>
            <span class="sigap-operator-context-text">
                @if ($statusLayanan === 'buka')
                    Kuota terpakai <strong>{{ (int) ($layananHariIni['sudah_dibuka'] ?? 0) }}</strong>
                    &middot; sisa <strong>{{ (int) ($layananHariIni['sisa_kuota'] ?? 0) }}</strong>
                @elseif ($statusLayanan === 'izin')
                    Operator hari ini izin.
                @elseif (($layananHariIni['akhir_pekan'] ?? false) || ($layananHariIni['hari_libur'] ?? false))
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
        <a href="{{ route('operator.layanan.index') }}" class="sigap-operator-context-link">
            <i class="bi bi-sliders"></i>Pengaturan Layanan
        </a>
    </div>

    <div class="sigap-operator-cards">
        <a href="{{ route('operator.pengajuan.index', ['status' => 'verifikasi']) }}"
           class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-clipboard-check"></i></span>
            <span class="sigap-operator-card-value" id="operatorCountVerifikasi">{{ $jumlahVerifikasi }}</span>
            <span class="sigap-operator-card-label">Verifikasi</span>
        </a>
        <a href="{{ route('operator.surat.buat') }}" class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-file-earmark-plus"></i></span>
            <span class="sigap-operator-card-value" id="operatorCountBuat">{{ $jumlahBuat }}</span>
            <span class="sigap-operator-card-label">Buat Surat</span>
        </a>
        <a href="{{ route('operator.surat.index') }}" class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-send-check"></i></span>
            <span class="sigap-operator-card-value" id="operatorCountSerahkan">{{ $jumlahSerahkan }}</span>
            <span class="sigap-operator-card-label">Serahkan</span>
        </a>
    </div>

    <div id="operatorTaskSection" class="{{ $perluTampil ? '' : 'd-none' }}">
        <div class="sigap-notif-group-title">Perlu tindakan</div>
        <div id="operatorTaskList">
            @foreach ($perluTindakan as $item)
                @php
                    $adaJumlah = (int) ($item['jumlah'] ?? 0) > 0;
                    $kelasPrioritas = ($adaJumlah && $statusPrioritas === $item['status']->value)
                        ? 'is-priority'
                        : '';
                @endphp
                <a href="{{ $item['url'] }}"
                   data-status="{{ $item['status']->value }}"
                   class="sigap-notif-item sigap-operator-notif-item sigap-operator-task {{ $adaJumlah ? '' : 'd-none' }} {{ $kelasPrioritas }}">
                    <span class="sigap-nav-dot text-{{ $item['status']->badge() }}"></span>
                    <span class="flex-grow-1 min-w-0">
                        <span class="sigap-notif-title d-block">{{ $item['status']->label() }}</span>
                        <span class="sigap-notif-meta d-block">{{ $item['keterangan'] ?? '' }}</span>
                    </span>
                    <span class="sigap-operator-notif-count text-bg-{{ $item['status']->badge() }} {{ $adaJumlah ? '' : 'd-none' }}">
                        {{ (int) ($item['jumlah'] ?? 0) }}
                    </span>
                    <i class="bi bi-chevron-right sigap-operator-task-chevron"></i>
                </a>
            @endforeach
        </div>
    </div>

    <div id="operatorEmptyState" class="sigap-operator-empty {{ $notifTotal > 0 ? 'd-none' : '' }}">
        <i class="bi bi-check-circle-fill"></i>
        <span>Semua pekerjaan operator sudah beres.</span>
    </div>

    <div class="sigap-notif-group-title">Perkembangan</div>
    <div class="sigap-operator-chips">
        @foreach ($perkembangan as $item)
            @php $jumlahPerkembangan = (int) ($item['jumlah'] ?? 0); @endphp
            <a href="{{ $item['url'] }}"
               data-perkembangan-status="{{ $item['status']->value }}"
               class="sigap-operator-chip {{ $jumlahPerkembangan > 0 ? '' : 'is-empty' }}"
               title="{{ $item['keterangan'] ?? '' }}">
                <span class="sigap-nav-dot text-{{ $item['status']->badge() }}"></span>
                <span class="sigap-operator-chip-label">{{ $item['status']->label() }}</span>
                <span class="sigap-operator-chip-count text-bg-{{ $item['status']->badge() }}">{{ $jumlahPerkembangan }}</span>
            </a>
        @endforeach
    </div>
</div>

<div class="sigap-dropdown-foot sigap-operator-foot">
    <a href="{{ route('operator.pengajuan.index') }}">
        <i class="bi bi-inboxes"></i>Antrean Pengajuan
    </a>
    <a href="{{ route('operator.surat.index') }}">
        <i class="bi bi-file-earmark-check"></i>Pemeriksaan Surat
    </a>
</div>
