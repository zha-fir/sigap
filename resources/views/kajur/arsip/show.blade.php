@extends('layouts.app')

@section('title', 'Detail Arsip Surat')

@section('content')
<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="fw-bold mb-1" style="color: #1e293b;">
                Detail Arsip Surat
            </h2>
            <p class="text-muted mb-0">
                Informasi surat yang berstatus sudah ditandatangani oleh Ketua Jurusan.
            </p>
        </div>

        <a href="{{ route('kajur.arsip.index', $pengajuan->jenisSurat ? ['jenis' => $pengajuan->jenisSurat->kode] : []) }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    {{-- Informasi Pengajuan & Pengesahan --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Informasi Pengajuan &amp; Pengesahan</h5>
                <span class="badge rounded-pill px-3 py-2"
                      style="background: #dcfce7; color: #15803d;">
                    <i class="bi bi-check-circle me-1"></i>
                    Sudah Ditandatangani
                </span>
            </div>

            <div class="row g-3">
                <div class="col-md-4">
                    <small class="text-muted">Nomor Surat</small>
                    <div class="fw-semibold">{{ $pengajuan->surat?->nomor_surat ?? '-' }}</div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Nomor Antrian</small>
                    <div class="fw-semibold">{{ $pengajuan->labelAntrian() }}</div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Jenis Surat</small>
                    <div class="fw-semibold">{{ $pengajuan->jenisSurat?->nama ?? '-' }}</div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Nama Pemohon</small>
                    <div class="fw-semibold">{{ $pengajuan->mahasiswa?->user?->name ?? '-' }}</div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">NIM</small>
                    <div class="fw-semibold">{{ $pengajuan->mahasiswa?->nim ?? '-' }}</div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Program Studi</small>
                    <div class="fw-semibold">{{ $pengajuan->mahasiswa?->programStudi?->nama ?? '-' }}</div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Tanggal Pengajuan</small>
                    <div class="fw-semibold">{{ $pengajuan->diajukan_at?->format('d F Y') ?? '-' }}</div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Tanggal Ditandatangani</small>
                    <div class="fw-semibold">{{ $pengajuan->surat?->ditandatangani_at?->format('d F Y H:i') ?? '-' }}</div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Penandatangan</small>
                    <div class="fw-semibold">
                        {{ $pengajuan->surat?->pejabat?->nama ?? '-' }}
                        @if ($pengajuan->surat?->pejabat?->nip)
                            <small class="text-muted d-block">NIP. {{ $pengajuan->surat->pejabat->nip }}</small>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Isi Dokumen Surat --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Informasi Isi Surat</h5>
                    <p class="text-muted small mb-0">
                        Pratinjau isi surat yang telah ditandatangani Ketua Jurusan.
                    </p>
                </div>
                <i class="bi bi-file-earmark-check fs-3" style="color: #0d9488;"></i>
            </div>

            <div class="p-4 p-md-5 border rounded-3"
                 style="background: #fff; min-height: 360px;">
                <div style="line-height: 1.8; color: #1e293b;">
                    {!! $isiSurat !!}
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
