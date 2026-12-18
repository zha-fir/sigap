@extends('layouts.app')

@section('title', 'Dashboard Kajur')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-head-title">Dashboard Kajur</h1>
            <p class="page-head-sub">Halaman administrasi Ketua Jurusan.</p>
        </div>
        <span class="badge text-bg-info d-inline-flex align-items-center gap-1 px-3 py-2">
            <i class="bi bi-mortarboard"></i> Panel Ketua Jurusan
        </span>
    </div>

    <x-welcome-card />

    {{-- Peringatan Surat Harus Segera Ditandatangani --}}
    @if ($jumlahMenungguTtd > 0)
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4" role="alert">
            <div class="d-flex align-items-start gap-3">
                <span class="stat-icon stat-icon-amber"><i class="bi bi-exclamation-triangle-fill"></i></span>
                <div>
                    <div class="fw-bold">
                        Terdapat {{ $jumlahMenungguTtd }} surat yang harus segera ditandatangani!
                    </div>
                    <div class="small mt-1">
                        @if ($jumlahSuratBaru > 0)
                            <strong>{{ $jumlahSuratBaru }} surat baru</strong> belum Anda lihat. Segera periksa dan lakukan pengesahan tanda tangan.
                        @else
                            Segera periksa daftar surat untuk menyelesaikan proses pengesahan tanda tangan.
                        @endif
                    </div>
                </div>
            </div>
            <a href="{{ route('kajur.surat.index') }}" class="btn btn-warning btn-sm fw-semibold">
                <i class="bi bi-pen"></i> Tanda Tangani Sekarang
            </a>
        </div>
    @endif

    {{-- Ringkasan --}}
    <h2 class="section-title">Ringkasan Aktivitas</h2>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div>
                        <p class="stat-label">Total Pengajuan</p>
                        <p class="stat-value">{{ $totalPengajuan }}</p>
                        <p class="stat-label mt-1"><i class="bi bi-info-circle me-1"></i>Seluruh pengajuan tercatat</p>
                    </div>
                    <span class="stat-icon stat-icon-sky"><i class="bi bi-envelope-paper"></i></span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div>
                        <p class="stat-label">Menunggu TTD</p>
                        <p class="stat-value">{{ $jumlahMenungguTtd }}</p>
                        <p class="stat-label mt-1">
                            <i class="bi bi-exclamation-circle me-1"></i>
                            {{ $jumlahSuratBaru > 0 ? $jumlahSuratBaru . ' surat baru belum dilihat' : 'Perlu segera ditandatangani' }}
                        </p>
                    </div>
                    <span class="stat-icon stat-icon-amber"><i class="bi bi-clock-history"></i></span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div>
                        <p class="stat-label">Surat Disahkan</p>
                        <p class="stat-value">{{ $jumlahDisahkan }}</p>
                        <p class="stat-label mt-1"><i class="bi bi-archive me-1"></i>Tersimpan di arsip surat</p>
                    </div>
                    <span class="stat-icon stat-icon-green"><i class="bi bi-check-circle"></i></span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div>
                        <p class="stat-label">Surat Dikembalikan</p>
                        <p class="stat-value">{{ $jumlahDikembalikan }}</p>
                        <p class="stat-label mt-1"><i class="bi bi-info-circle me-1"></i>Dikembalikan ke Operator</p>
                    </div>
                    <span class="stat-icon stat-icon-red"><i class="bi bi-arrow-return-left"></i></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Aktivitas dan Informasi --}}
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Aktivitas Terbaru</span>
                    <i class="bi bi-clock text-muted"></i>
                </div>
                <div class="card-body">
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <div class="fw-semibold text-dark">Belum Ada Aktivitas</div>
                        <div class="small mt-1">Aktivitas terbaru akan ditampilkan di sini.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">Informasi Akun</div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 pb-3 border-bottom">
                        <span class="stat-icon stat-icon-sky"><i class="bi bi-person-badge"></i></span>
                        <div>
                            <div class="stat-label">Hak Akses</div>
                            <div class="fw-semibold">Ketua Jurusan</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 pt-3">
                        <span class="stat-icon stat-icon-green"><i class="bi bi-shield-check"></i></span>
                        <div>
                            <div class="stat-label">Status Sistem</div>
                            <div class="fw-semibold">Terhubung</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
