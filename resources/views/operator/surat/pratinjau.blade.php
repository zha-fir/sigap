@extends('layouts.app')

@section('title', 'Pemeriksaan Hasil TTD')

@section('content')

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">

    <div>
        <h1 class="h4 mb-1">
            Pemeriksaan Hasil Tanda Tangan
        </h1>

        <p class="text-muted small mb-0">
            {{ $pengajuan->kode_tiket }}
            ·
            {{ $pengajuan->mahasiswa?->user?->name ?? '-' }}
        </p>
    </div>

    <a href="{{ $pengajuan->status === \App\StatusPengajuan::Selesai ? route('operator.arsip.index') : route('operator.surat.index') }}"
       class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>
        Kembali
    </a>

</div>

@if(!$ttdLengkap)
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle me-1"></i>
        Data atau gambar tanda tangan Kajur belum lengkap.
        Periksa hasil surat dan koordinasikan dengan Kajur
        sebelum meneruskannya kepada mahasiswa.
    </div>
@endif

@if($pengajuan->status === \App\StatusPengajuan::Ditandatangani)

    <div class="alert alert-info">
        <i class="bi bi-info-circle me-1"></i>
        Surat telah ditandatangani Kajur.
        Periksa nomor surat, isi, dan tanda tangan.
        Jika sudah sesuai, teruskan surat kepada mahasiswa.
    </div>

@elseif($pengajuan->status === \App\StatusPengajuan::SiapDiambil)

    <div class="alert alert-success">
        <i class="bi bi-check-circle me-1"></i>
        <strong>Surat Berhasil Diteruskan</strong>
        <div class="small mt-1">
            Surat telah tersedia pada akun mahasiswa.
            Proses Operator sudah selesai.
            Status akan berubah menjadi Selesai ketika
            mahasiswa mengakses fitur Cetak Surat.
        </div>
    </div>

@elseif($pengajuan->status === \App\StatusPengajuan::Selesai)

    <div class="alert alert-success">
        <i class="bi bi-check-circle-fill me-1"></i>
        <strong>Surat Sudah Diambil Mahasiswa</strong>
        <div class="small mt-1">
            Mahasiswa telah menggunakan fitur Cetak Surat.
            Pengajuan dinyatakan selesai dan surat telah
            masuk ke Arsip Surat Operator.
        </div>
    </div>

@endif

<style>
    .sigap-preview-surat {
        width: 210mm;
        max-width: 100%;
        min-height: 297mm;
        margin: 0 auto;
        padding: 22mm 18mm;
        box-sizing: border-box;
        background: #fff;
        border: 1px solid #dee2e6;
        color: #111;
        font-family: "Times New Roman", Times, serif;
        font-size: 12pt;
        line-height: 1.45;
        overflow-wrap: anywhere;
    }

    .sigap-preview-surat img {
        max-width: 100%;
        height: auto;
    }

    .sigap-preview-surat table {
        max-width: 100%;
    }

    @media (max-width: 767px) {
        .sigap-preview-surat {
            min-height: 500px;
            padding: 18px;
            font-size: 11pt;
        }
    }
</style>

<div class="bg-light rounded p-2 p-md-4 mb-3">

    <div class="sigap-preview-surat">
        {!! $isiSurat !!}
    </div>

</div>

<div class="d-flex justify-content-end align-items-center flex-wrap gap-2 mb-3">

    @if($pengajuan->status === \App\StatusPengajuan::Ditandatangani)

        <form method="POST"
              action="{{ route('operator.surat.siap-diambil', $pengajuan->id) }}"
              onsubmit="return confirm('Pastikan nomor surat, isi, dan tanda tangan sudah benar. Teruskan surat kepada mahasiswa?')">

            @csrf

            <button type="submit"
                    class="btn btn-primary btn-sm"
                    @disabled(!$ttdLengkap)>

                <i class="bi bi-send me-1"></i>
                Teruskan ke Mahasiswa

            </button>

        </form>

    @elseif($pengajuan->status === \App\StatusPengajuan::SiapDiambil)

        <span class="badge text-bg-success p-2">
            <i class="bi bi-check-circle me-1"></i>
            Sudah Diteruskan ke Mahasiswa
        </span>

    @elseif($pengajuan->status === \App\StatusPengajuan::Selesai)

        <a href="{{ route('operator.arsip.index') }}"
           class="btn btn-outline-primary btn-sm">

            <i class="bi bi-archive me-1"></i>
            Kembali ke Arsip Surat

        </a>

        <span class="badge text-bg-dark p-2">
            <i class="bi bi-check-circle me-1"></i>
            Sudah Diambil
        </span>

    @endif

</div>

@endsection
