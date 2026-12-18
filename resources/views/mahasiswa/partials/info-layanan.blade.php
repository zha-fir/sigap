@php
    $izin = ($infoLayanan['status_kehadiran'] ?? 'hadir') === 'izin';
    $libur = (bool) ($infoLayanan['akhir_pekan'] ?? false) || (bool) ($infoLayanan['hari_libur'] ?? false);
    $hadir = ! $izin && ! $libur;
    $compact = (bool) ($compact ?? false);
    $tampilkanEstimasi = (bool) ($tampilkanEstimasi ?? false);
    $tanggalHariIni = $infoLayanan['tanggal']->locale('id')->translatedFormat('l, d F Y');
    $hariBerikutnya = $infoLayanan['hari_berikutnya']->locale('id')->translatedFormat('l, d F Y');
    $targetAntrian = $infoLayanan['target_antrian_tanggal']->locale('id')->translatedFormat('l, d F Y');
    $kuota = (int) ($infoLayanan['kuota'] ?? 0);
    $sudahDibuka = (int) ($infoLayanan['sudah_dibuka'] ?? 0);
    $sisaKuota = (int) ($infoLayanan['sisa_kuota'] ?? 0);
@endphp

<div class="card border-0 shadow-sm mb-4 {{ $izin ? 'border-start border-4 border-warning' : '' }}">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 px-3">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-calendar-check text-primary"></i>
            <span class="fw-semibold">Informasi Layanan &amp; Kehadiran Operator</span>
        </div>
        <div class="small text-muted">
            {{ $tanggalHariIni }} &middot; Jam layanan {{ $infoLayanan['jam_mulai'] }} - {{ $infoLayanan['jam_selesai'] }} WITA
        </div>
    </div>

    <div class="card-body {{ $compact ? 'py-3 px-3' : 'p-3' }}">
        <div class="row g-3 align-items-center">
            {{-- Status Kehadiran Operator --}}
            <div class="col-lg-5">
                <div class="small text-muted mb-1">Status Kehadiran Operator Hari Ini</div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    @if ($izin)
                        <span class="badge text-bg-warning px-2 py-1">
                            <i class="bi bi-person-x me-1"></i>Operator Izin
                        </span>
                        <span class="small text-warning-emphasis fw-medium">Layanan tutup sementara</span>
                    @elseif ($libur)
                        <span class="badge text-bg-secondary px-2 py-1">
                            <i class="bi bi-calendar-x me-1"></i>Layanan Tutup
                        </span>
                        <span class="small text-muted">
                            {{ !empty($infoLayanan['akhir_pekan']) ? 'Akhir pekan (Sabtu/Minggu)' : 'Hari libur' }}
                        </span>
                    @else
                        <span class="badge text-bg-success px-2 py-1">
                            <i class="bi bi-person-check me-1"></i>Operator Hadir
                        </span>
                        @if (!empty($infoLayanan['dalam_jam_kerja']))
                            <span class="small text-success fw-medium">Sedang jam layanan</span>
                        @elseif (!empty($infoLayanan['melewati_jam_kerja']))
                            <span class="small text-muted">Jam layanan hari ini berakhir</span>
                        @else
                            <span class="small text-muted">Buka pukul {{ $infoLayanan['jam_mulai'] }} WITA</span>
                        @endif
                    @endif
                </div>

                @if ($izin)
                    <div class="mt-2 p-2 rounded-3 bg-warning-subtle border border-warning-subtle small">
                        @if (!empty($infoLayanan['catatan_izin']))
                            <div><strong>Keterangan izin:</strong> {{ $infoLayanan['catatan_izin'] }}</div>
                        @endif
                        @if (!empty($infoLayanan['izin_sampai']))
                            <div>
                                <strong>Izin sampai:</strong>
                                {{ $infoLayanan['izin_sampai']->locale('id')->translatedFormat('l, d F Y') }}
                                @if (!empty($infoLayanan['jumlah_hari_izin']))
                                    <span class="text-muted">({{ $infoLayanan['jumlah_hari_izin'] }} hari)</span>
                                @endif
                            </div>
                        @endif
                        <div class="text-warning-emphasis mt-1">
                            <i class="bi bi-arrow-right-circle me-1"></i>
                            Layanan kembali aktif pada <strong>{{ $hariBerikutnya }}</strong>.
                        </div>
                    </div>
                @elseif ($libur)
                    <div class="small text-muted mt-2">
                        <i class="bi bi-info-circle me-1"></i>
                        Antrian akan diproses pada hari layanan berikutnya: <strong>{{ $hariBerikutnya }}</strong>.
                    </div>
                @endif
            </div>

            {{-- Info Kuota Harian --}}
            <div class="col-lg-7">
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="rounded-3 bg-light border p-2 h-100">
                            <div class="small text-muted">Kuota Hari Ini</div>
                            <div class="fs-5 fw-bold text-primary">{{ $kuota }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="rounded-3 bg-light border p-2 h-100">
                            <div class="small text-muted">Sudah Dibuka</div>
                            <div class="fs-5 fw-bold text-dark">{{ $sudahDibuka }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="rounded-3 bg-light border p-2 h-100">
                            <div class="small text-muted">Sisa Kuota</div>
                            <div class="fs-5 fw-bold {{ $sisaKuota > 0 ? 'text-success' : 'text-secondary' }}">
                                {{ $sisaKuota }}
                            </div>
                        </div>
                    </div>
                </div>

                @if ($hadir && $kuota === 0)
                    <div class="small text-muted mt-2">
                        <i class="bi bi-info-circle me-1"></i>
                        Operator belum mengatur atau membuka kuota antrian hari ini.
                    </div>
                @elseif ($hadir && $sisaKuota === 0)
                    <div class="small text-muted mt-2">
                        <i class="bi bi-info-circle me-1"></i>
                        Kuota yang dibuka hari ini sudah terisi. Pengajuan baru akan menunggu gelombang berikutnya atau hari layanan berikutnya.
                    </div>
                @endif
            </div>
        </div>

        @if (!empty($infoLayanan['catatan_pergeseran']) && ! $izin)
            <div class="alert alert-info py-2 px-3 small mb-0 mt-3">
                <i class="bi bi-clock-history me-1"></i>
                {{ $infoLayanan['catatan_pergeseran'] }}
            </div>
        @endif

        @if ($tampilkanEstimasi)
            @if ($sisaKuota <= 0 && ! ($modeRevisi ?? false))
                <div class="alert alert-danger py-2 px-3 small mb-0 mt-3">
                    <i class="bi bi-lock-fill me-1"></i>
                    Sisa kuota layanan saat ini <strong>0</strong>. Pengajuan surat baru dikunci sementara hingga Operator membuka kuota berikutnya.
                </div>
            @else
                <div class="alert {{ $infoLayanan['target_antrian_hari_ini'] ? 'alert-light border' : 'alert-warning' }} py-2 px-3 small mb-0 mt-3">
                    <i class="bi bi-ticket-perforated me-1"></i>
                    @if ($infoLayanan['target_antrian_hari_ini'])
                        Jika dikirim sekarang, pengajuan akan mendapatkan nomor antrian untuk hari ini
                        (<strong>{{ $targetAntrian }}</strong>).
                    @else
                        Jika dikirim sekarang, pengajuan tetap tersimpan dan akan mendapatkan nomor antrian untuk hari layanan berikutnya:
                        <strong>{{ $targetAntrian }}</strong>.
                    @endif
                </div>
            @endif
        @endif
    </div>
</div>
