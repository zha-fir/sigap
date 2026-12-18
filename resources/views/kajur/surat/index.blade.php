@extends('layouts.app')

@section('title', 'Surat Menunggu Tanda Tangan')

@section('content')
<div class="container-fluid py-3">

    <div class="mb-4">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">
            Surat Menunggu Tanda Tangan
        </h2>
        <p class="text-muted mb-0">
            Daftar pengajuan surat yang perlu diperiksa dan ditandatangani oleh Ketua Jurusan.
        </p>
    </div>

    {{-- Peringatan Surat Harus Segera Ditandatangani --}}
    @if ($pengajuans->total() > 0)
        <div class="alert alert-warning border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4"
             role="alert"
             style="border-radius: 14px; border-left: 5px solid #d97706 !important; background: #fffbeb; color: #92400e;">
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0"
                     style="background: #fef3c7; color: #d97706; width: 42px; height: 42px;">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1" style="color: #78350f;">
                        Peringatan: Ada {{ $pengajuans->total() }} surat yang harus segera ditandatangani!
                    </h6>
                    <p class="small mb-0">
                        @if ($jumlahBelumDilihat > 0)
                            Terdapat <strong>{{ $jumlahBelumDilihat }} surat terbaru</strong> yang baru masuk dan belum dilihat,
                            serta <strong>{{ max(0, $pengajuans->total() - $jumlahBelumDilihat) }} surat</strong> yang sudah dilihat namun menunggu tanda tangan Anda.
                        @else
                            Semua surat di bawah ini sudah dilihat dan masih menunggu pengesahan tanda tangan Anda.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- Ringkasan --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="rounded-3 p-3 me-3" style="background: #fef3c7; color: #d97706;">
                        <i class="bi bi-clock-history fs-3"></i>
                    </div>
                    <div>
                        <p class="text-muted small mb-1">Total Antrean TTD</p>
                        <h3 class="fw-bold mb-0">{{ $pengajuans->total() }}</h3>
                        <small class="text-muted">Menunggu tanda tangan</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="rounded-3 p-3 me-3" style="background: #fee2e2; color: #dc2626;">
                        <i class="bi bi-envelope-exclamation fs-3"></i>
                    </div>
                    <div>
                        <p class="text-muted small mb-1">Surat Terbaru (Belum Dilihat)</p>
                        <h3 class="fw-bold mb-0 text-danger">{{ $jumlahBelumDilihat }}</h3>
                        <small class="text-muted">Baru masuk &amp; belum dibuka</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="rounded-3 p-3 me-3" style="background: #e2e8f0; color: #475569;">
                        <i class="bi bi-eye fs-3"></i>
                    </div>
                    <div>
                        <p class="text-muted small mb-1">Sudah Dilihat (Belum TTD)</p>
                        <h3 class="fw-bold mb-0">{{ max(0, $pengajuans->total() - $jumlahBelumDilihat) }}</h3>
                        <small class="text-muted">Sudah dibuka, menunggu TTD</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Daftar Surat --}}
    <div class="card border-0 shadow-sm" style="border-radius: 14px;">
        <div class="card-body p-4">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="fw-bold mb-1">Daftar Pengajuan</h5>
                    <p class="text-muted small mb-0">
                        Surat terbaru yang belum dilihat ditandai warna merah muda di bagian atas daftar.
                    </p>
                </div>

                <form method="GET"
                      action="{{ route('kajur.surat.index') }}"
                      class="d-flex gap-2 mt-3 mt-md-0">

                    <input
                        type="text"
                        name="cari"
                        value="{{ $cari }}"
                        class="form-control"
                        placeholder="Cari nomor antrian, nama, atau NIM..."
                    >

                    <button class="btn text-white"
                            style="background: #075985;">
                        <i class="bi bi-search"></i>
                    </button>

                    @if ($cari)
                        <a href="{{ route('kajur.surat.index') }}"
                           class="btn btn-outline-secondary">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th class="text-muted small py-3">No.</th>
                            <th class="text-muted small py-3">Kode Tiket</th>
                            <th class="text-muted small py-3">Pemohon</th>
                            <th class="text-muted small py-3">Jenis Surat</th>
                            <th class="text-muted small py-3">Tanggal Pengajuan</th>
                            <th class="text-muted small py-3">Keterangan</th>
                            <th class="text-muted small py-3 text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($pengajuans as $index => $pengajuan)
                            @php
                                $belumDilihat = $pengajuan->notifikasis->isNotEmpty();
                            @endphp
                            <tr style="{{ $belumDilihat
                                ? 'background-color: #fff1f2; border-left: 4px solid #dc2626;'
                                : 'background-color: #ffffff; border-left: 4px solid #f59e0b;' }}">
                                <td class="{{ $belumDilihat ? 'fw-bold' : '' }}">
                                    {{ $pengajuans->firstItem() + $index }}
                                </td>

                                <td>
                                    <div class="d-flex align-items-center flex-wrap gap-1">
                                        <span class="{{ $belumDilihat ? 'fw-bold text-danger' : 'fw-semibold' }}">
                                            {{ $pengajuan->labelAntrian() }}
                                        </span>

                                        @if ($belumDilihat)
                                            <span class="badge bg-danger">
                                                <i class="bi bi-stars me-1"></i>BARU
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td>
                                    <div class="{{ $belumDilihat ? 'fw-bold' : 'fw-semibold' }}">
                                        {{ $pengajuan->mahasiswa?->user?->name ?? 'Nama tidak tersedia' }}
                                    </div>
                                    <small class="text-muted">
                                        NIM: {{ $pengajuan->mahasiswa?->nim ?? '-' }}
                                    </small>
                                </td>

                                <td class="{{ $belumDilihat ? 'fw-semibold' : '' }}">
                                    {{ $pengajuan->jenisSurat?->nama ?? '-' }}
                                </td>

                                <td>
                                    {{ $pengajuan->diajukan_at?->format('d/m/Y') ?? '-' }}
                                </td>

                                <td>
                                    @if ($belumDilihat)
                                        <span class="badge rounded-pill px-3 py-2 bg-danger-subtle text-danger border border-danger-subtle">
                                            <i class="bi bi-envelope-exclamation me-1"></i>
                                            Baru Masuk &bull; Belum Dilihat
                                        </span>
                                    @else
                                        <span class="badge rounded-pill px-3 py-2"
                                              style="background: #fef3c7; color: #b45309;">
                                            <i class="bi bi-eye me-1"></i>
                                            Sudah Dilihat &bull; Belum TTD
                                        </span>
                                    @endif
                                </td>

                                <td class="text-center">
                                    <a href="{{ route('kajur.surat.show', $pengajuan) }}"
                                       class="btn btn-sm {{ $belumDilihat ? 'btn-danger' : 'text-white' }}"
                                       @if (!$belumDilihat) style="background: #075985;" @endif>
                                        <i class="bi bi-eye me-1"></i>
                                        {{ $belumDilihat ? 'Buka Surat Baru' : 'Pratinjau' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bi bi-inbox"
                                       style="font-size: 45px; color: #94a3b8;"></i>

                                    <h6 class="fw-bold mt-3">
                                        Belum Ada Surat
                                    </h6>

                                    <p class="text-muted small mb-0">
                                        Tidak ada pengajuan yang menunggu tanda tangan saat ini.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $pengajuans->links() }}
            </div>

        </div>
    </div>

</div>
@endsection
