@extends('layouts.app')

@section('title', 'Pemeriksaan Hasil TTD')

@section('content')

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">

        <div>
            <h1 class="h4 mb-1">
                Pemeriksaan &amp; Cetak Surat
            </h1>

            <p class="text-muted small mb-0 d-flex align-items-center gap-2 flex-wrap">
                <span>
                    {{ $pengajuan->labelAntrian() }}
                    ·
                    {{ $pengajuan->mahasiswa?->user?->name ?? '-' }}
                </span>
                <x-status-badge :status="$pengajuan->status" />
            </p>
        </div>

        <a href="{{ $pengajuan->status === \App\StatusPengajuan::Selesai ? route('operator.arsip.index') : route('operator.surat.index') }}"
            class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>

    </div>

    @if (!$ttdLengkap)
        <div class="alert alert-warning py-2 small">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Data atau gambar tanda tangan Ketua Jurusan belum lengkap.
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

        @if ($ttdLengkap)
            <a href="{{ route('operator.surat.cetak', $pengajuan->id) }}" target="_blank" rel="noopener"
                class="btn btn-outline-primary btn-sm">
                <i class="bi bi-printer me-1"></i>
                Cetak Surat
            </a>
        @endif

        @if ($pengajuan->status === \App\StatusPengajuan::Ditandatangani)
            <form method="POST" action="{{ route('operator.surat.siap-diambil', $pengajuan->id) }}"
                onsubmit="return confirm('Pastikan surat sudah diperiksa dan dicetak. Tandai surat Siap Diambil agar mahasiswa datang mengambil ke jurusan?')">

                @csrf

                <button type="submit" class="btn btn-primary btn-sm" @disabled(!$ttdLengkap)>

                    <i class="bi bi-megaphone me-1"></i>
                    Siap Diambil

                </button>

            </form>
        @elseif($pengajuan->status === \App\StatusPengajuan::SiapDiambil)
            <form method="POST" action="{{ route('operator.surat.selesai', $pengajuan->id) }}"
                enctype="multipart/form-data" class="d-flex align-items-end flex-wrap gap-2"
                onsubmit="return confirm('Konfirmasi bahwa surat fisik sudah diambil oleh mahasiswa di jurusan?')">

                @csrf

                <div>
                    <label for="foto_bukti_pengambilan" class="form-label small fw-semibold">
                        Foto bukti pengambilan (opsional)
                    </label>
                    <input type="file" id="foto_bukti_pengambilan" name="foto_bukti_pengambilan" accept="image/*"
                        class="form-control form-control-sm">
                    @error('foto_bukti_pengambilan')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-check2-circle me-1"></i>
                    Tandai Selesai
                </button>

            </form>
        @elseif($pengajuan->status === \App\StatusPengajuan::Selesai)
            <a href="{{ route('operator.arsip.index') }}" class="btn btn-outline-secondary btn-sm">

                <i class="bi bi-archive me-1"></i>
                Kembali ke Arsip Surat

            </a>

            <span class="badge text-bg-dark p-2">
                <i class="bi bi-check-circle me-1"></i>
                Selesai Diambil
            </span>
            @if ($pengajuan->urlFotoBuktiPengambilan())
                <div class="mt-3">
                    <div class="small fw-semibold mb-1">Foto bukti pengambilan</div>
                    <a href="{{ $pengajuan->urlFotoBuktiPengambilan() }}" target="_blank" rel="noopener">
                        <img src="{{ $pengajuan->urlFotoBuktiPengambilan() }}" alt="Foto bukti pengambilan surat"
                            class="img-fluid rounded border" style="max-width: 320px;">
                    </a>
                </div>
            @endif
        @endif

    </div>

@endsection
