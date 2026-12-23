@php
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

    $kejadian = collect($notifPratinjau ?? []);
    $statusPrioritas = [
        \App\StatusPengajuan::PerluRevisi,
        \App\StatusPengajuan::SiapDiambil,
        \App\StatusPengajuan::Ditolak,
    ];
@endphp

<div class="sigap-operator-head">
    <div class="sigap-operator-head-main">
        <span class="sigap-operator-head-title">Pusat Notifikasi</span>
        <span class="sigap-operator-head-date">{{ $tanggalTampil }}</span>
    </div>
    <span class="sigap-operator-head-total">
        <strong>{{ (int) $notifTotal }}</strong>
        <span>belum dilihat</span>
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

    <div class="sigap-notif-group-title">Kejadian terbaru</div>

    @forelse ($kejadian as $n)
        @php
            $pengajuan = $n->pengajuan;
            $status = \App\StatusPengajuan::tryFrom($n->status_ke);
            $prioritas = $status && in_array($status, $statusPrioritas, true);
            $labelAntrianKejadian = $pengajuan
                ? (($pengajuan->nomor_antrian && $pengajuan->antrian_tanggal)
                    ? $pengajuan->labelAntrian()
                    : ($pengajuan->status === \App\StatusPengajuan::Draft
                        ? 'Belum ada (Draft)'
                        : $pengajuan->labelAntrian()))
                : '-';
            $tindakan = $status
                ? \App\Http\Controllers\Mahasiswa\NotifikasiController::labelTindakan($status)
                : 'Status diperbarui';
        @endphp
        <a href="{{ route('mahasiswa.pengajuan.show', ['pengajuan' => $n->pengajuan_id, 'dari' => 'notifikasi']) }}"
           class="sigap-notif-item {{ $prioritas ? 'is-priority' : 'is-unread' }}">
            <span class="sigap-nav-dot text-{{ $status?->badge() ?? 'secondary' }}"></span>
            <span class="flex-grow-1 min-w-0">
                <span class="sigap-notif-title d-block">{{ $pengajuan->jenisSurat->nama ?? '-' }}</span>
                <span class="sigap-notif-meta d-block">
                    {{ $labelAntrianKejadian }}
                    &middot;
                    <span class="fw-semibold">{{ $status?->label() ?? $n->status_ke }}</span>
                    &middot; {{ $tindakan }}
                </span>
                @if ($n->catatan)
                    <span class="sigap-notif-meta sigap-notif-catatan d-block">{{ \Illuminate\Support\Str::limit($n->catatan, 60) }}</span>
                @endif
                <span class="sigap-notif-time d-block">{{ $n->created_at->translatedFormat('d M Y, H:i') }}</span>
            </span>
            <i class="bi bi-chevron-right sigap-operator-task-chevron"></i>
        </a>
    @empty
        <div class="sigap-dropdown-empty">
            <i class="bi bi-bell-slash d-block mb-1 fs-5"></i>
            <span class="d-block fw-semibold">Belum ada notifikasi baru.</span>
            <span class="d-block">Kabar pengajuan baru akan muncul di sini.</span>
        </div>
    @endforelse
</div>

<div class="sigap-dropdown-foot sigap-operator-foot">
    <a href="{{ route('mahasiswa.pengajuan.index') }}"><i class="bi bi-folder2-open"></i>Pengajuan Saya</a>
    <a href="{{ route('mahasiswa.pengajuan.create') }}"><i class="bi bi-plus-lg"></i>Buat Pengajuan</a>
    <a href="{{ route('mahasiswa.notifikasi.index') }}"><i class="bi bi-bell"></i>Semua Notifikasi</a>
</div>
