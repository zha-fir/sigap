@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Dashboard Mahasiswa</h1>
            <span class="text-muted">Selamat datang, {{ auth()->user()->name }}.</span>
        </div>
        @if (Route::has('mahasiswa.pengajuan.create'))
            @if ($infoLayanan['bisa_ajukan_baru'] ?? false)
                {{-- BARU: membawa dari=dashboard --}}
                <a href="{{ route('mahasiswa.pengajuan.create', ['dari' => 'dashboard']) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Ajukan Surat Baru
                </a>
            @else
                <button type="button"
                        class="btn btn-secondary"
                        disabled
                        title="Sisa kuota layanan hari ini 0. Pengajuan surat baru dikunci sementara.">
                    <i class="bi bi-lock me-1"></i>Ajukan Surat Baru (Kuota Habis)
                </button>
            @endif
        @endif
    </div>

    <div class="rounded-4 text-white p-4 mb-4" style="background: #172554;">
        <div class="small fw-semibold text-uppercase mb-1" style="color: #5eead4; letter-spacing: .05em;">
            Sistem Informasi Administrasi
        </div>
        <h2 class="h4 fw-bold mb-1">Halo, {{ auth()->user()->name }}!</h2>
        <p class="mb-0">
            Kamu punya <strong>{{ $totalPengajuan }}</strong> pengajuan surat.
            Pantau status dan riwayatnya di sini.
        </p>
    </div>

    @if (isset($infoLayanan))
        @include('mahasiswa.partials.info-layanan', ['infoLayanan' => $infoLayanan])
    @endif

    <h2 class="h5 fw-bold mb-3">Ringkasan Aktivitas</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-2 mb-4">
        <div class="col">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small text-truncate">Total Pengajuan</div>
                    <div class="fs-5 fw-bold">{{ $totalPengajuan }}</div>
                </div>
            </div>
        </div>
        @foreach ($ringkasan as $r)
            <div class="col">
                <a href="{{ Route::has('mahasiswa.pengajuan.index') ? route('mahasiswa.pengajuan.index', ['status' => $r['status']->value]) : '#' }}"
                   class="text-decoration-none text-body d-block h-100">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body py-2 px-3">
                            <div class="text-muted small text-truncate" title="{{ $r['status']->label() }}">{{ $r['status']->label() }}</div>
                            <div class="fs-5 fw-bold">{{ $r['total'] }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Pengajuan Terbaru</span>
            <a href="{{ route('mahasiswa.pengajuan.index') }}" class="small">Lihat semua</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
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
                            <td class="fw-semibold">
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
                            <td colspan="4" class="text-center text-muted py-4">Belum ada pengajuan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection