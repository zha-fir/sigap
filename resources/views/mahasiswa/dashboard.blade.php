@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-head-title">Dashboard Mahasiswa</h1>
            <p class="page-head-sub">Pantau pengajuan surat dan status layanan Anda.</p>
        </div>
        @if (Route::has('mahasiswa.pengajuan.create'))
            @if ($infoLayanan['bisa_ajukan_baru'] ?? false)
                <a href="{{ route('mahasiswa.pengajuan.create', ['dari' => 'dashboard']) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i>Ajukan Surat Baru
                </a>
            @else
                <button type="button"
                        class="btn btn-secondary"
                        disabled
                        title="Sisa kuota layanan hari ini 0. Pengajuan surat baru dikunci sementara.">
                    <i class="bi bi-lock"></i>Ajukan Surat Baru (Kuota Habis)
                </button>
            @endif
        @endif
    </div>

    <x-welcome-card />

    @if (isset($infoLayanan))
        @include('mahasiswa.partials.info-layanan', ['infoLayanan' => $infoLayanan])
    @endif

    <h2 class="section-title">Ringkasan Aktivitas</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
        <div class="col">
            <div class="card stat-card">
                <div class="card-body">
                    <div>
                        <p class="stat-label">Total Pengajuan</p>
                        <p class="stat-value">{{ $totalPengajuan }}</p>
                    </div>
                    <span class="stat-icon stat-icon-sky"><i class="bi bi-folder2-open"></i></span>
                </div>
            </div>
        </div>
        @foreach ($ringkasan as $r)
            @php
                $ikonKartu = match ($r['status']) {
                    \App\StatusPengajuan::Diajukan => ['bi-send', 'stat-icon-sky'],
                    \App\StatusPengajuan::PerluRevisi => ['bi-exclamation-triangle', 'stat-icon-amber'],
                    \App\StatusPengajuan::SudahDiperbaiki => ['bi-arrow-repeat', 'stat-icon-sky'],
                    \App\StatusPengajuan::SiapDiambil => ['bi-check2-circle', 'stat-icon-green'],
                    default => ['bi-file-earmark-text', 'stat-icon-sky'],
                };
            @endphp
            <div class="col">
                <a href="{{ Route::has('mahasiswa.pengajuan.index') ? route('mahasiswa.pengajuan.index', ['status' => $r['status']->value]) : '#' }}"
                   class="stat-link" title="{{ $r['status']->label() }}">
                    <div class="card stat-card">
                        <div class="card-body">
                            <div class="min-w-0">
                                <p class="stat-label text-truncate">{{ $r['status']->label() }}</p>
                                <p class="stat-value">{{ $r['total'] }}</p>
                            </div>
                            <span class="stat-icon {{ $ikonKartu[1] }}"><i class="bi {{ $ikonKartu[0] }}"></i></span>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history me-2 text-primary"></i>Pengajuan Terbaru</span>
            <a href="{{ route('mahasiswa.pengajuan.index') }}" class="small text-decoration-none fw-semibold">
                Lihat semua <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Nomor Antrian</th>
                        <th>Jenis Surat</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($terbaru as $p)
                        @php
                            $jumlahFieldRevisi = $p->status === \App\StatusPengajuan::PerluRevisi
                                ? $p->data->where('perlu_revisi', true)
                                    ->reject(fn ($d) => in_array(strtolower((string) $d->key), ['kepada', 'ditujukan_kepada'], true))
                                    ->count()
                                : 0;
                        @endphp
                        <tr>
                            <td class="fw-semibold text-nowrap">
                                @if ($p->nomor_antrian && $p->antrian_tanggal)
                                    {{ $p->labelAntrian() }}
                                @elseif ($p->status === \App\StatusPengajuan::Draft)
                                    <span class="text-muted fw-normal">Belum ada (Draft)</span>
                                @else
                                    {{ $p->labelAntrian() }}
                                @endif
                            </td>
                            <td>{{ $p->jenisSurat->nama ?? '-' }}</td>
                            <td>
                                <x-status-badge :status="$p->status" />
                                @if ($jumlahFieldRevisi > 0)
                                    <div class="small text-warning-emphasis mt-1">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $jumlahFieldRevisi }} bagian perlu direvisi
                                    </div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if ($p->status === \App\StatusPengajuan::PerluRevisi && Route::has('mahasiswa.pengajuan.edit'))
                                    <a href="{{ route('mahasiswa.pengajuan.edit', ['pengajuan' => $p, 'dari' => 'dashboard']) }}"
                                       class="btn btn-sm btn-warning me-1">Perbaiki</a>
                                @endif
                                <a href="{{ route('mahasiswa.pengajuan.show', ['pengajuan' => $p, 'dari' => 'dashboard']) }}"
                                   class="btn btn-sm btn-outline-primary">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <i class="bi bi-inbox"></i>
                                    Belum ada pengajuan.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
