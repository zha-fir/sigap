@extends('layouts.app')

@section('title', 'Detail Pengajuan')

@section('content')

    @php
        $kembaliUrl = match (request('dari')) {
            'dashboard' => route('mahasiswa.dashboard'),
            'notifikasi' => route('mahasiswa.notifikasi.index'),
            default => route('mahasiswa.pengajuan.index'),
        };

        $asal = in_array(request('dari'), ['dashboard', 'notifikasi'], true) ? request('dari') : null;

        $isian = $pengajuan->dataArray();
        $dataPerKey = $pengajuan->data->keyBy('key');
        $fields = ($pengajuan->templateSurat?->fields ?? collect())->reject(function ($f) {
            $key = strtolower((string) ($f->key ?? ''));
            $label = strtolower((string) ($f->label ?? ''));

            return in_array($key, ['kepada', 'ditujukan_kepada'], true) || str_contains($label, 'ditujukan kepada');
        });

        $status = $pengajuan->status;
        $ditolak = $status === \App\StatusPengajuan::Ditolak;
        $revisi = $status === \App\StatusPengajuan::PerluRevisi;
        $sudahDiperbaiki = $status === \App\StatusPengajuan::SudahDiperbaiki;

        $labelAntrian =
            $pengajuan->nomor_antrian && $pengajuan->antrian_tanggal
                ? $pengajuan->labelAntrian()
                : ($status === \App\StatusPengajuan::Draft
                    ? 'Belum ada (Draft)'
                    : $pengajuan->labelAntrian());

        $fieldDitandaiRevisi = $pengajuan->data
            ->where('perlu_revisi', true)
            ->whereIn('key', $fields->pluck('key'))
            ->map(fn($d) => $fields->firstWhere('key', $d->key)?->label ?? ucwords(str_replace('_', ' ', $d->key)))
            ->values();

        $menungguVerifikasi = in_array(
            $status,
            [\App\StatusPengajuan::Diajukan, \App\StatusPengajuan::SudahDiperbaiki],
            true,
        );

        $alur = [
            [\App\StatusPengajuan::Draft, 'bi-pencil'],
            [\App\StatusPengajuan::Diajukan, 'bi-send'],
            [\App\StatusPengajuan::Diproses, 'bi-gear'],
            [\App\StatusPengajuan::MenungguTtd, 'bi-pen'],
            [\App\StatusPengajuan::Ditandatangani, 'bi-patch-check'],
            [\App\StatusPengajuan::SiapDiambil, 'bi-file-earmark-check'],
            [\App\StatusPengajuan::Selesai, 'bi-check2-circle'],
        ];

        $urutan = array_map(fn($a) => $a[0], $alur);

        if ($ditolak) {
            $dari = $pengajuan->riwayats->where('status_ke', 'ditolak')->last()?->status_dari;

            $posisi = array_search(\App\StatusPengajuan::tryFrom((string) $dari), $urutan, true);

            $posisi = $posisi === false ? 1 : $posisi;
        } elseif ($revisi || $sudahDiperbaiki) {
            // BARU: sudah diperbaiki juga berada di tahap Diajukan
            $posisi = 1;
        } else {
            $posisi = array_search($status, $urutan, true);
        }

        $langkah = [];

        foreach ($alur as $i => [$s, $ikon]) {
            if ($ditolak && $i > $posisi) {
                break;
            }

            if ($i < $posisi || ($i === $posisi && ($ditolak || $status === \App\StatusPengajuan::Selesai))) {
                $kelas = 'done';
            } elseif ($i === $posisi) {
                $kelas = $revisi ? 'warning' : 'current';
            } else {
                $kelas = 'upcoming';
            }

            $label = match (true) {
                $sudahDiperbaiki && $s === \App\StatusPengajuan::Diajukan => 'Sudah Diperbaiki',
                $s === \App\StatusPengajuan::SiapDiambil => 'Siap Diambil',
                default => $s->label(),
            };

            $kunciWaktu =
                $sudahDiperbaiki && $s === \App\StatusPengajuan::Diajukan
                    ? \App\StatusPengajuan::SudahDiperbaiki->value
                    : $s->value;

            $langkah[] = [
                'label' => $label,
                'ikon' => $kelas === 'warning' ? 'bi-exclamation-triangle' : $ikon,
                'kelas' => $kelas,
                'waktu' =>
                    $kelas === 'upcoming'
                        ? null
                        : $pengajuan->riwayats->where('status_ke', $kunciWaktu)->last()?->created_at,
            ];
        }

        if ($ditolak) {
            $langkah[] = [
                'label' => 'Ditolak',
                'ikon' => 'bi-x-circle',
                'kelas' => 'danger',
                'waktu' => $pengajuan->riwayats->where('status_ke', 'ditolak')->last()?->created_at,
            ];
        }

        $keterangan = match ($status) {
            \App\StatusPengajuan::Draft => 'Pengajuan masih berupa draft. Lengkapi data lalu tekan Ajukan.',

            \App\StatusPengajuan::Diajukan => 'Pengajuan sudah dikirim dan menunggu verifikasi Operator.',

            \App\StatusPengajuan::Diproses => 'Pengajuan diterima Operator. Surat sedang disiapkan.',

            \App\StatusPengajuan::PerluRevisi
                => 'Operator meminta perbaikan. Periksa catatan revisi lalu ajukan kembali.',
            // BARU
            \App\StatusPengajuan::SudahDiperbaiki => 'Perbaikan sudah dikirim dan menunggu diperiksa Operator.',

            \App\StatusPengajuan::MenungguTtd => 'Surat sedang menunggu pemeriksaan dan tanda tangan Ketua Jurusan.',

            \App\StatusPengajuan::Ditandatangani
                => 'Surat telah ditandatangani Kajur dan sedang menunggu pemeriksaan akhir Operator.',

            \App\StatusPengajuan::SiapDiambil => 'Surat sudah dicetak Operator. Silakan ambil surat di ruang Operator.',

            \App\StatusPengajuan::Selesai => 'Proses pengajuan selesai. Surat sudah kamu terima.',

            \App\StatusPengajuan::Ditolak => 'Pengajuan ditolak. Periksa alasan penolakan yang diberikan Operator.',
        };
    @endphp

    <style>
        .min-w-0 {
            min-width: 0;
        }

        .card-body dd,
        .card-body dt {
            overflow-wrap: anywhere;
        }

        .tracker {
            display: flex;
            overflow-x: auto;
            padding: .35rem .25rem .25rem;
        }

        .tracker-step {
            flex: 1 0 105px;
            position: relative;
            text-align: center;
            padding: 0 .25rem;
        }

        .tracker-step::before {
            content: '';
            position: absolute;
            top: 19px;
            right: 50%;
            width: 100%;
            height: 3px;
            background: #dee2e6;
        }

        .tracker-step:first-child::before {
            display: none;
        }

        .tracker-icon {
            position: relative;
            z-index: 1;
            width: 40px;
            height: 40px;
            margin: 0 auto .5rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            background: #e9ecef;
            color: #adb5bd;
            border: 3px solid #dee2e6;
        }

        .tracker-label {
            font-size: .85rem;
            font-weight: 600;
        }

        .tracker-time {
            display: block;
            color: #6c757d;
            font-size: .75rem;
        }

        .tracker-step.upcoming .tracker-label {
            color: #adb5bd;
            font-weight: 500;
        }

        .tracker-step.done::before,
        .tracker-step.current::before,
        .tracker-step.warning::before {
            background: #198754;
        }

        .tracker-step.done .tracker-icon {
            background: #198754;
            border-color: #198754;
            color: #fff;
        }

        .tracker-step.current .tracker-icon {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
            box-shadow: 0 0 0 .25rem rgba(13, 110, 253, .2);
        }

        .tracker-step.warning .tracker-icon {
            background: #ffc107;
            border-color: #ffc107;
            color: #000;
        }

        .tracker-step.danger::before {
            background: #dc3545;
        }

        .tracker-step.danger .tracker-icon {
            background: #dc3545;
            border-color: #dc3545;
            color: #fff;
        }
    </style>

    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">

        <div>
            <h1 class="h4 mb-1">
                Nomor Antrian: {{ $labelAntrian }}
            </h1>

            <span class="text-muted">
                {{ $pengajuan->jenisSurat?->nama ?? '-' }}
                @if ($pengajuan->antrian_tanggal && $pengajuan->nomor_antrian)
                    &middot; Tanggal Antrian: {{ $pengajuan->antrian_tanggal->locale('id')->translatedFormat('l, d F Y') }}
                @endif
            </span>
        </div>

        <div class="d-flex flex-column align-items-end gap-2">
            <x-status-badge :status="$pengajuan->status" />

            <a href="{{ $kembaliUrl }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali
            </a>
        </div>

    </div>

    @if (
        $pengajuan->status === \App\StatusPengajuan::PerluRevisi &&
            ($pengajuan->catatan_revisi || $fieldDitandaiRevisi->isNotEmpty()))

        <div class="alert alert-warning d-flex justify-content-between align-items-start gap-3">

            <div>
                @if ($pengajuan->catatan_revisi)
                    <div>
                        <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Catatan revisi dari Operator:</strong>
                        {{ $pengajuan->catatan_revisi }}
                    </div>
                @endif

                @if ($fieldDitandaiRevisi->isNotEmpty())
                    <div class="small mt-2">
                        <strong>Bagian yang ditandai perlu diperbaiki:</strong>
                        @foreach ($fieldDitandaiRevisi as $namaField)
                            <span class="badge text-bg-warning border border-warning-subtle ms-1">{{ $namaField }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            @if (Route::has('mahasiswa.pengajuan.edit'))
                <a href="{{ route('mahasiswa.pengajuan.edit', [
                    'pengajuan' => $pengajuan,
                    'dari' => $asal,
                ]) }}"
                    class="btn btn-warning btn-sm flex-shrink-0">
                    <i class="bi bi-pencil-square me-1"></i>
                    Perbaiki Sekarang
                </a>
            @endif

        </div>

    @endif

    @if ($menungguVerifikasi && isset($infoLayanan))
        @php
            $hariIniStr = $infoLayanan['tanggal']->toDateString();
            $antrianMendatang =
                $pengajuan->antrian_tanggal && $pengajuan->antrian_tanggal->toDateString() > $hariIniStr;
            $hariBerikutnyaTeks = $infoLayanan['hari_berikutnya']->locale('id')->translatedFormat('l, d F Y');
        @endphp

        @if (($infoLayanan['status_kehadiran'] ?? 'hadir') === 'izin')
            <div class="alert alert-warning small">
                <i class="bi bi-person-x me-1"></i>
                <strong>Operator sedang izin</strong>
                @if (!empty($infoLayanan['catatan_izin']))
                    ({{ $infoLayanan['catatan_izin'] }})
                @endif
                @if (!empty($infoLayanan['izin_sampai']))
                    sampai <strong>{{ $infoLayanan['izin_sampai']->locale('id')->translatedFormat('l, d F Y') }}</strong>.
                @else
                    hari ini.
                @endif
                Pengajuanmu akan diproses pada hari layanan berikutnya: <strong>{{ $hariBerikutnyaTeks }}</strong>.
            </div>
        @elseif($sudahDibukaHariIni && !empty($infoLayanan['melewati_jam_kerja']))
            <div class="alert alert-info small">
                <i class="bi bi-clock-history me-1"></i>
                Jam layanan hari ini telah berakhir ({{ $infoLayanan['jam_selesai'] }} WITA).
                Pengajuanmu yang belum selesai akan diprioritaskan pada hari layanan berikutnya:
                <strong>{{ $hariBerikutnyaTeks }}</strong>.
            </div>
        @elseif($sudahDibukaHariIni)
            <div class="alert alert-success small">
                <i class="bi bi-unlock me-1"></i>
                Pengajuanmu sudah masuk kuota antrian yang dibuka Operator hari ini dan sedang menunggu giliran pemeriksaan.
            </div>
        @elseif($antrianMendatang)
            <div class="alert alert-info small">
                <i class="bi bi-calendar-event me-1"></i>
                Pengajuanmu terjadwal pada antrian hari layanan
                <strong>{{ $pengajuan->antrian_tanggal->locale('id')->translatedFormat('l, d F Y') }}</strong>.
            </div>
        @elseif(
            !empty($infoLayanan['akhir_pekan']) ||
                !empty($infoLayanan['hari_libur']) ||
                !empty($infoLayanan['melewati_jam_kerja']))
            <div class="alert alert-info small">
                <i class="bi bi-clock-history me-1"></i>
                Pengajuanmu akan diproses pada hari layanan berikutnya:
                <strong>{{ $hariBerikutnyaTeks }}</strong>.
            </div>
        @else
            <div class="alert alert-light border small">
                <i class="bi bi-hourglass-split me-1 text-primary"></i>
                Pengajuanmu sedang menunggu dibuka dalam kuota antrian Operator hari ini
                (Kuota: <strong>{{ $infoLayanan['kuota'] }}</strong>,
                Dibuka: <strong>{{ $infoLayanan['sudah_dibuka'] }}</strong>,
                Sisa: <strong>{{ $infoLayanan['sisa_kuota'] }}</strong>).
            </div>
        @endif
    @endif

    @if ($pengajuan->alasan_tolak && $pengajuan->status === \App\StatusPengajuan::Ditolak)
        <div class="alert alert-danger">
            <strong>Alasan Penolakan:</strong>
            {{ $pengajuan->alasan_tolak }}
        </div>
    @endif

    <div class="card mb-3">

        <div class="card-header fw-semibold">
            Status Pengajuan
        </div>

        <div class="card-body">

            <div class="tracker">

                @foreach ($langkah as $l)
                    <div class="tracker-step {{ $l['kelas'] }}">

                        <div class="tracker-icon">
                            <i class="bi {{ $l['ikon'] }}"></i>
                        </div>

                        <div class="tracker-label">
                            {{ $l['label'] }}
                        </div>

                        @if ($l['waktu'])
                            <small class="tracker-time">
                                {{ $l['waktu']->translatedFormat('d M Y, H:i') }}
                            </small>
                        @endif

                    </div>
                @endforeach

            </div>

            <p class="text-muted small mb-0 mt-3">
                {{ $keterangan }}
            </p>

        </div>

    </div>

    <div class="row g-3">

        <div class="col-lg-8 min-w-0">

            <div class="card mb-3">

                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="fw-semibold">Data Isian</span>
                    @if ($revisi && $fieldDitandaiRevisi->isNotEmpty())
                        <span class="badge text-bg-warning">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            {{ $fieldDitandaiRevisi->count() }} bagian perlu direvisi
                        </span>
                    @endif
                </div>

                <div class="card-body">

                    @forelse($fields as $f)
                        @php
                            $dataField = $dataPerKey->get($f->key);
                            $ditandai = (bool) ($dataField?->perlu_revisi ?? false);
                            $sorotRevisi = $revisi && $ditandai;
                            $infoSudahDiperbaiki = $sudahDiperbaiki && $ditandai;
                        @endphp

                        <div
                            class="row py-2 {{ $sorotRevisi ? 'px-2 mx-0 mb-2 rounded-3 border border-2 border-warning bg-warning-subtle' : ($infoSudahDiperbaiki ? 'px-2 mx-0 mb-2 rounded-3 border border-info-subtle bg-info-subtle' : 'border-bottom') }}">
                            <div class="col-sm-4 fw-semibold {{ $sorotRevisi ? 'text-warning-emphasis' : '' }}">
                                {{ $f->label ?? $f->key }}
                                @if ($sorotRevisi)
                                    <div class="mt-1">
                                        <span class="badge text-bg-warning">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Perlu Direvisi
                                        </span>
                                    </div>
                                @elseif ($infoSudahDiperbaiki)
                                    <div class="mt-1">
                                        <span class="badge text-bg-info">
                                            <i class="bi bi-arrow-repeat me-1"></i>Bagian Direvisi
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <div class="col-sm-8">
                                <div>{{ $isian[$f->key] ?? '-' }}</div>

                                @if ($sorotRevisi)
                                    <div class="small text-warning-emphasis mt-1">
                                        <i class="bi bi-chat-left-text-fill me-1"></i>
                                        @if ($dataField?->catatan_revisi)
                                            <strong>Catatan Operator:</strong> {{ $dataField->catatan_revisi }}
                                        @else
                                            Bagian ini ditandai oleh Operator untuk diperbaiki.
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                    @empty

                        <dl class="row mb-0">
                            @foreach ($isian as $key => $value)
                                @continue(in_array(strtolower((string) $key), ['kepada', 'ditujukan_kepada'], true))

                                <dt class="col-sm-4">
                                    {{ $key }}
                                </dt>

                                <dd class="col-sm-8">
                                    {{ $value }}
                                </dd>
                            @endforeach
                        </dl>

                    @endforelse

                </div>

            </div>

            <div class="card mb-3">

                <div class="card-header fw-semibold">
                    Anggota Kelompok
                </div>

                <div class="table-responsive">

                    <table class="table mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Nama</th>
                                <th>NIM</th>
                                <th>Program Studi</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($pengajuan->anggotas as $a)
                                <tr>
                                    <td>{{ $a->nama }}</td>
                                    <td>{{ $a->nim }}</td>

                                    <td>
                                        {{ $a->programStudi?->nama ?? '-' }}
                                    </td>

                                    <td>
                                        @if ($a->is_ketua)
                                            <span class="badge text-bg-primary">
                                                Ketua
                                            </span>
                                        @endif
                                    </td>
                                </tr>

                            @empty

                                <tr>
                                    <td colspan="4" class="text-center text-muted">
                                        Belum ada anggota.
                                    </td>
                                </tr>
                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>


            <div class="d-flex flex-wrap gap-2 mb-3">

                @if (Route::has('mahasiswa.pengajuan.edit') && $pengajuan->status === \App\StatusPengajuan::Draft)
                    <a href="{{ route('mahasiswa.pengajuan.edit', [
                        'pengajuan' => $pengajuan,
                        'dari' => $asal,
                    ]) }}"
                        class="btn btn-warning">

                        <i class="bi bi-pencil-square me-1"></i>
                        Edit Pengajuan

                    </a>
                @endif

            </div>

            @if ($pengajuan->status === \App\StatusPengajuan::Ditandatangani)
                <div class="alert alert-info small">
                    <i class="bi bi-info-circle me-1"></i>
                    Surat sudah ditandatangani Kajur.
                    Tunggu Operator memeriksa dan mencetak surat.
                </div>
            @elseif($pengajuan->status === \App\StatusPengajuan::SiapDiambil)
                <div class="alert alert-success small">
                    <i class="bi bi-box-seam me-1"></i>
                    Surat sudah dicetak. Silakan ambil di ruang Operator.
                </div>
            @endif

        </div>

        <div class="col-lg-4 min-w-0">

            <div class="card">

                <div class="card-header fw-semibold">
                    Riwayat Status
                </div>

                <div class="card-body">

                    @forelse($pengajuan->riwayats as $r)
                        @php
                            $statusKe = \App\StatusPengajuan::tryFrom($r->status_ke);
                        @endphp

                        <div class="d-flex mb-3">

                            <div class="me-3 text-primary">
                                <i class="bi bi-circle-fill small"></i>
                            </div>

                            <div>

                                <div class="fw-semibold">
                                    {{ $statusKe?->label() ?? $r->status_ke }}
                                </div>

                                <small class="text-muted d-block">
                                    {{ $r->created_at->translatedFormat('d F Y, H:i') }}

                                    @if ($r->user)
                                        &middot;
                                        {{ $r->user->name }}
                                    @endif
                                </small>

                                @if ($r->catatan)
                                    <div class="small mt-1">
                                        {{ $r->catatan }}
                                    </div>
                                @endif

                            </div>

                        </div>

                    @empty

                        <p class="text-muted mb-0">
                            Belum ada riwayat.
                        </p>
                    @endforelse

                </div>

            </div>

        </div>

    </div>
    @if ($pengajuan->urlFotoBuktiPengambilan())
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body">
                <h2 class="h6 fw-bold">Foto Bukti Pengambilan</h2>
                <p class="small text-muted">Dokumentasi penyerahan surat fisik di jurusan.</p>
                <a href="{{ $pengajuan->urlFotoBuktiPengambilan() }}" target="_blank" rel="noopener">
                    <img src="{{ $pengajuan->urlFotoBuktiPengambilan() }}" alt="Foto bukti pengambilan surat"
                        class="img-fluid rounded border" style="max-width: 320px;">
                </a>
            </div>
        </div>
    @endif
@endsection
