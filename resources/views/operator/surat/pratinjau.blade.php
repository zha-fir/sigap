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
        Kembali
    </a>

</div>

@if($errors->any())
    <div class="alert alert-danger">
        {{ $errors->first() }}
    </div>
@endif

@if(!$ttdLengkap)
    <div class="alert alert-warning">
        Data atau gambar tanda tangan Kajur belum lengkap.
        Periksa hasil surat terlebih dahulu dan koordinasikan
        dengan Kajur sebelum meneruskan.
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

<div class="d-flex justify-content-end align-items-center flex-wrap gap-2">

    @if($pengajuan->status === \App\StatusPengajuan::Ditandatangani)

        <form method="POST"
              action="{{ route('operator.surat.siap-diambil', $pengajuan->id) }}"
              onsubmit="return confirm('Isi, nomor surat, dan tanda tangan sudah sesuai? Teruskan surat ke mahasiswa?')">

            @csrf

            <button type="submit"
                    class="btn btn-sm btn-primary"
                    @disabled(!$ttdLengkap)>
                Teruskan ke Mahasiswa
            </button>

        </form>

    @elseif($pengajuan->status === \App\StatusPengajuan::SiapDiambil)

        <span class="small text-muted">
            Surat telah diteruskan. Tunggu konfirmasi penerimaan mahasiswa.
        </span>

        <form method="POST"
              action="{{ route('operator.surat.selesai', $pengajuan->id) }}"
              onsubmit="return confirm('Hanya lanjut jika mahasiswa sudah benar-benar menerima surat. Konfirmasi Selesai?')">

            @csrf

            <button type="submit" class="btn btn-sm btn-success">
                Konfirmasi Sudah Diterima
            </button>

        </form>

    @else

        <span class="badge text-bg-dark">
            Selesai · Tersimpan di Arsip
        </span>

    @endif

</div>

@endsection
