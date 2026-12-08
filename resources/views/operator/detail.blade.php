@extends('layouts.app')
@section('title', 'Detail Pengajuan')
@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1">Detail Pengajuan</h4>
            <p class="text-muted small mb-0">
                {{ $pengajuan->kode_tiket }}
            </p>
        </div>

        <a href="{{ route('operator.pengajuan.index') }}"
           class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="row g-3">

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white fw-semibold">
                    Data Mahasiswa
                </div>

                <div class="card-body">

                    <div class="mb-3">
                        <div class="fw-semibold">Nama Mahasiswa</div>
                        <div class="text-muted">
                            {{ $pengajuan->mahasiswa?->user?->name ?? '-' }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="fw-semibold">NIM</div>
                        <div class="text-muted">
                            {{ $pengajuan->mahasiswa?->nim ?? '-' }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="fw-semibold">Program Studi</div>
                        <div class="text-muted">
                            {{ $pengajuan->mahasiswa?->programStudi?->nama ?? '-' }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="fw-semibold">Angkatan</div>
                        <div class="text-muted">
                            {{ $pengajuan->mahasiswa?->angkatan ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div class="fw-semibold">Nomor Telepon</div>
                        <div class="text-muted">
                            {{ $pengajuan->mahasiswa?->no_hp ?? '-' }}
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white fw-semibold">
                    Informasi Pengajuan
                </div>

                <div class="card-body">

                    <div class="mb-3">
                        <div class="fw-semibold">Kode Tiket</div>
                        <div>{{ $pengajuan->kode_tiket }}</div>
                    </div>

                    <div class="mb-3">
                        <div class="fw-semibold">Jenis Surat</div>
                        <div>
                            {{ $pengajuan->jenisSurat?->nama ?? '-' }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="fw-semibold">Tanggal Pengajuan</div>
                        <div>
                            {{ $pengajuan->diajukan_at?->format('d-m-Y H:i') ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div class="fw-semibold mb-2">Status</div>
                        <x-status-badge :status="$pengajuan->status" />
                    </div>

                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white fw-semibold">
                    Data Formulir
                </div>

                <div class="card-body">
                    <div class="row g-3">

                        @forelse($pengajuan->data as $data)

                            <div class="col-md-6">
                                <div class="fw-semibold mb-1">
                                    {{ $pengajuan->templateSurat?->fields?->firstWhere('key', $data->key)?->label ?? ucwords(str_replace('_', ' ', $data->key)) }}
                                </div>

                                <div class="form-control bg-light">
                                    {{ $data->value ?? '-' }}
                                </div>
                            </div>

                        @empty

                            <p class="text-muted mb-0">
                                Belum ada data formulir.
                            </p>

                        @endforelse

                    </div>
                </div>

            </div>
        </div>

        <div class="col-12">
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white fw-semibold">
                    Anggota Kelompok
                </div>

                <div class="card-body">
                    <div class="table-responsive">

                        <table class="table table-hover table-sm align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>NIM</th>
                                    <th>Program Studi</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($pengajuan->anggotas as $anggota)

                                    <tr>
                                        <td>{{ $loop->iteration }}</td>

                                        <td>
                                            {{ $anggota->nama }}

                                            @if($anggota->is_ketua)
                                                <span class="badge bg-secondary">
                                                    Ketua
                                                </span>
                                            @endif
                                        </td>

                                        <td>{{ $anggota->nim }}</td>

                                        <td>
                                            {{ $anggota->programStudi?->nama ?? '-' }}
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="4"
                                            class="text-center text-muted">
                                            Belum ada anggota kelompok.
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>
                </div>

            </div>
        </div>

        <div class="col-12">
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white fw-semibold">
                    Lampiran Pengajuan
                </div>

                <div class="card-body">

                    @forelse($pengajuan->lampirans as $lampiran)

                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">

                            <span>
                                <i class="bi bi-paperclip me-1"></i>
                                {{ $lampiran->nama_file }}
                            </span>

                            <a href="{{ route('operator.lampiran.unduh', $lampiran->id) }}"
                               class="btn btn-outline-primary btn-sm">
                                Unduh
                            </a>

                        </div>

                    @empty

                        <p class="text-muted mb-0">
                            Tidak ada lampiran.
                        </p>

                    @endforelse

                </div>

            </div>
        </div>

        <div class="col-12">
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white fw-semibold">
                    Riwayat Status
                </div>

                <div class="card-body">

                    @forelse($pengajuan->riwayats as $riwayat)

                        <div class="border-start border-2 ps-3 mb-3">

                            <div class="fw-semibold">
                                {{ \App\StatusPengajuan::tryFrom($riwayat->status_ke)?->label() ?? $riwayat->status_ke }}
                            </div>

                            <div class="small text-muted">
                                {{ $riwayat->created_at?->format('d-m-Y H:i') }}
                                —
                                {{ $riwayat->user?->name ?? 'Sistem' }}
                            </div>

                            @if($riwayat->catatan)

                                <div class="small mt-1">
                                    {{ $riwayat->catatan }}
                                </div>

                            @endif

                        </div>

                    @empty

                        <p class="text-muted mb-0">
                            Belum ada riwayat status.
                        </p>

                    @endforelse

                </div>

            </div>
        </div>

        @if($pengajuan->catatan_revisi || $pengajuan->alasan_tolak)

            <div class="col-12">
                <div class="alert alert-warning mb-0">

                    @if($pengajuan->catatan_revisi)
                        <div>
                            <strong>Catatan Revisi:</strong>
                            {{ $pengajuan->catatan_revisi }}
                        </div>
                    @endif

                    @if($pengajuan->alasan_tolak)
                        <div>
                            <strong>Alasan Penolakan:</strong>
                            {{ $pengajuan->alasan_tolak }}
                        </div>
                    @endif

                </div>
            </div>

        @endif

        <div class="col-12">
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white fw-semibold">
                    Tindakan Operator
                </div>

                <div class="card-body">

                    @if(in_array($pengajuan->status, [
                        \App\StatusPengajuan::Diajukan,
                        \App\StatusPengajuan::Diproses
                    ], true))

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                            <div>
                                <div class="fw-semibold mb-1">
                                    Pilih Tindakan
                                </div>

                                <p class="small text-muted mb-0">
                                    @if($pengajuan->status === \App\StatusPengajuan::Diajukan)
                                        Periksa kelengkapan dokumen sebelum menerima,
                                        meminta revisi, atau menolak pengajuan.
                                    @else
                                        Pengajuan telah diterima.
                                        Operator dapat membuat surat atau meminta perbaikan.
                                    @endif
                                </p>
                            </div>

                            <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 ms-auto">

                                @if($pengajuan->status === \App\StatusPengajuan::Diajukan)

                                    <form method="POST"
                                          action="{{ route('operator.pengajuan.terima', $pengajuan->id) }}"
                                          class="m-0"
                                          onsubmit="return confirm('Terima pengajuan ini dan lanjutkan ke pembuatan surat?')">

                                        @csrf

                                        <button type="submit"
                                                class="btn btn-success btn-sm">
                                            <i class="bi bi-check-circle me-1"></i>
                                            Terima Pengajuan
                                        </button>

                                    </form>

                                @elseif($pengajuan->status === \App\StatusPengajuan::Diproses)

                                    <a href="{{ route('operator.pengajuan.surat.edit', $pengajuan->id) }}"
                                       class="btn btn-primary btn-sm">
                                        <i class="bi bi-file-earmark-text me-1"></i>
                                        Buat Surat
                                    </a>

                                @endif

                                <button type="button"
                                        class="btn btn-warning btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalRevisiOperator">
                                    <i class="bi bi-pencil-square me-1"></i>
                                    Minta Revisi
                                </button>

                                <button type="button"
                                        class="btn btn-danger btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalTolakOperator">
                                    <i class="bi bi-x-circle me-1"></i>
                                    Tolak
                                </button>

                            </div>
                        </div>

                        <div class="modal fade"
                             id="modalRevisiOperator"
                             tabindex="-1"
                             aria-labelledby="judulModalRevisi"
                             aria-hidden="true">

                            <div class="modal-dialog modal-dialog-centered">

                                <div class="modal-content">

                                    <form method="POST"
                                          action="{{ route('operator.pengajuan.revisi', $pengajuan->id) }}">

                                        @csrf

                                        <div class="modal-header">
                                            <h5 class="modal-title"
                                                id="judulModalRevisi">
                                                <i class="bi bi-pencil-square text-warning me-2"></i>
                                                Minta Revisi Pengajuan
                                            </h5>

                                            <button type="button"
                                                    class="btn-close"
                                                    data-bs-dismiss="modal"
                                                    aria-label="Tutup">
                                            </button>
                                        </div>

                                        <div class="modal-body">

                                            <p class="text-muted small mb-3">
                                                Tuliskan bagian yang harus diperbaiki mahasiswa.
                                                Catatan ini akan disampaikan kepada mahasiswa.
                                            </p>

                                            <label for="catatanRevisiOperator"
                                                   class="form-label fw-semibold">
                                                Catatan Revisi
                                                <span class="text-danger">*</span>
                                            </label>

                                            <textarea name="catatan"
                                                      id="catatanRevisiOperator"
                                                      class="form-control @error('catatan') is-invalid @enderror"
                                                      rows="4"
                                                      maxlength="1000"
                                                      placeholder="Contoh: Mohon lengkapi lampiran dan perbaiki data lokasi kegiatan."
                                                      required>{{ old('catatan') }}</textarea>

                                            @error('catatan')
                                                <div class="invalid-feedback">
                                                    {{ $message }}
                                                </div>
                                            @enderror

                                        </div>

                                        <div class="modal-footer">

                                            <button type="button"
                                                    class="btn btn-outline-secondary btn-sm"
                                                    data-bs-dismiss="modal">
                                                Batal
                                            </button>

                                            <button type="submit"
                                                    class="btn btn-warning btn-sm">
                                                <i class="bi bi-send me-1"></i>
                                                Kirim Permintaan Revisi
                                            </button>

                                        </div>

                                    </form>

                                </div>
                            </div>
                        </div>

                        <div class="modal fade"
                             id="modalTolakOperator"
                             tabindex="-1"
                             aria-labelledby="judulModalTolak"
                             aria-hidden="true">

                            <div class="modal-dialog modal-dialog-centered">

                                <div class="modal-content">

                                    <form method="POST"
                                          action="{{ route('operator.pengajuan.tolak', $pengajuan->id) }}">

                                        @csrf

                                        <div class="modal-header">

                                            <h5 class="modal-title"
                                                id="judulModalTolak">
                                                <i class="bi bi-x-circle text-danger me-2"></i>
                                                Tolak Pengajuan
                                            </h5>

                                            <button type="button"
                                                    class="btn-close"
                                                    data-bs-dismiss="modal"
                                                    aria-label="Tutup">
                                            </button>

                                        </div>

                                        <div class="modal-body">

                                            <p class="text-muted small mb-3">
                                                Tuliskan alasan penolakan secara jelas
                                                agar mahasiswa memahami keputusan Operator.
                                            </p>

                                            <label for="alasanTolakOperator"
                                                   class="form-label fw-semibold">
                                                Alasan Penolakan
                                                <span class="text-danger">*</span>
                                            </label>

                                            <textarea name="alasan"
                                                      id="alasanTolakOperator"
                                                      class="form-control @error('alasan') is-invalid @enderror"
                                                      rows="4"
                                                      maxlength="1000"
                                                      placeholder="Contoh: Pengajuan tidak memenuhi persyaratan administrasi."
                                                      required>{{ old('alasan') }}</textarea>

                                            @error('alasan')
                                                <div class="invalid-feedback">
                                                    {{ $message }}
                                                </div>
                                            @enderror

                                        </div>

                                        <div class="modal-footer">

                                            <button type="button"
                                                    class="btn btn-outline-secondary btn-sm"
                                                    data-bs-dismiss="modal">
                                                Batal
                                            </button>

                                            <button type="submit"
                                                    class="btn btn-danger btn-sm">
                                                <i class="bi bi-x-circle me-1"></i>
                                                Konfirmasi Penolakan
                                            </button>

                                        </div>

                                    </form>

                                </div>
                            </div>
                        </div>

                        @if($errors->has('catatan') || $errors->has('alasan'))

                            <script>
                                window.addEventListener('load', function () {
                                    const modalId = @json(
                                        $errors->has('catatan')
                                            ? 'modalRevisiOperator'
                                            : 'modalTolakOperator'
                                    );

                                    const element = document.getElementById(modalId);

                                    if (element && window.bootstrap) {
                                        bootstrap.Modal.getOrCreateInstance(element).show();
                                    }
                                });
                            </script>

                        @endif

                    @elseif($pengajuan->status === \App\StatusPengajuan::PerluRevisi)

                        <div class="alert alert-warning mb-0">
                            Pengajuan sedang menunggu perbaikan dari mahasiswa.
                        </div>

                    @elseif($pengajuan->status === \App\StatusPengajuan::MenungguTtd)

                        <div class="alert alert-info mb-0">
                            Surat sedang menunggu tanda tangan Kajur.
                        </div>

                    @elseif($pengajuan->status === \App\StatusPengajuan::Ditolak)

                        <div class="alert alert-danger mb-0">
                            Pengajuan telah ditolak.
                        </div>

                    @elseif(in_array($pengajuan->status, [
                        \App\StatusPengajuan::Ditandatangani,
                        \App\StatusPengajuan::SiapDiambil,
                        \App\StatusPengajuan::Selesai
                    ], true))

                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">

                            <span class="text-muted small">
                                Surat telah ditandatangani atau sedang dalam
                                tahap tindak lanjut penyerahan.
                            </span>

                            <a href="{{ route('operator.surat.index') }}"
                               class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-file-earmark-check me-1"></i>
                                Pemeriksaan Surat
                            </a>

                        </div>

                    @endif

                </div>

            </div>
        </div>

    </div>

</div>

@endsection
