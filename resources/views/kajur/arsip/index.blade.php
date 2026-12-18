@extends('layouts.app')

@section('title', $jenisAktif ? 'Arsip Surat - ' . $jenisAktif->nama : 'Arsip Surat Ditandatangani')

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="fw-bold mb-1" style="color: #1e293b;">
                {{ $jenisAktif ? 'Arsip ' . $jenisAktif->nama : 'Arsip Surat Ditandatangani' }}
            </h2>
            <p class="text-muted mb-0">
                @if ($jenisAktif)
                    Daftar surat <strong>{{ $jenisAktif->nama }}</strong> yang telah ditandatangani oleh Ketua Jurusan.
                @else
                    Daftar seluruh surat yang telah ditandatangani oleh Ketua Jurusan.
                @endif
            </p>
        </div>

        <span class="badge rounded-pill px-3 py-2"
              style="background: #E0F2FE; color: #075985;">
            <i class="bi bi-archive me-1"></i>
            {{ $jenisAktif ? $jenisAktif->nama : 'Semua Jenis Surat' }}
        </span>
    </div>

    {{-- Ringkasan --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-4">
            <div class="d-flex align-items-center">
                <div class="rounded-3 p-3 me-3"
                     style="background: #E0F2FE; color: #075985;">
                    <i class="bi bi-file-earmark-check fs-3"></i>
                </div>
                <div>
                    <p class="text-muted small mb-1">Total Arsip Surat</p>
                    <h3 class="fw-bold mb-0">{{ $pengajuans->total() }}</h3>
                    <small class="text-muted">
                        {{ $jenisAktif ? 'Surat ' . $jenisAktif->nama . ' sudah ditandatangani' : 'Surat sudah ditandatangani' }}
                    </small>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Jenis Surat (Quick Pills) --}}
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('kajur.arsip.index', array_filter(['cari' => $cari, 'dari' => $tanggalDari, 'sampai' => $tanggalSampai])) }}"
           class="btn btn-sm {{ !$jenisAktif ? 'text-white' : 'btn-outline-secondary bg-white' }}"
           @if (!$jenisAktif) style="background: #075985;" @endif>
            Semua Jenis
        </a>

        @foreach ($jenisSurats as $jenis)
            <a href="{{ route('kajur.arsip.index', array_filter(['jenis' => $jenis->kode, 'cari' => $cari, 'dari' => $tanggalDari, 'sampai' => $tanggalSampai])) }}"
               class="btn btn-sm {{ $jenisAktif?->id === $jenis->id ? 'text-white' : 'btn-outline-secondary bg-white' }}"
               @if ($jenisAktif?->id === $jenis->id) style="background: #075985;" @endif>
                {{ $jenis->nama }}
            </a>
        @endforeach
    </div>

    {{-- Tabel Arsip --}}
    <div class="card border-0 shadow-sm" style="border-radius: 14px;">
        <div class="card-body p-4">

            <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
                <div>
                    <h5 class="fw-bold mb-1">Daftar Arsip Surat</h5>
                    <p class="text-muted small mb-0">
                        Informasi daftar surat dengan status sudah ditandatangani oleh Ketua Jurusan.
                    </p>
                </div>

                <form method="GET"
                      action="{{ route('kajur.arsip.index') }}"
                      class="d-flex flex-wrap align-items-end gap-2">

                    @if ($jenisAktif)
                        <input type="hidden" name="jenis" value="{{ $jenisAktif->kode }}">
                    @endif

                    <div>
                        <label for="dari" class="form-label small text-muted mb-1">Dari Tanggal TTD</label>
                        <input type="date"
                               id="dari"
                               name="dari"
                               value="{{ $tanggalDari }}"
                               class="form-control form-control-sm">
                    </div>

                    <div>
                        <label for="sampai" class="form-label small text-muted mb-1">Sampai Tanggal</label>
                        <input type="date"
                               id="sampai"
                               name="sampai"
                               value="{{ $tanggalSampai }}"
                               class="form-control form-control-sm">
                    </div>

                    <div>
                        <label for="cari" class="form-label small text-muted mb-1">Pencarian</label>
                        <input type="text"
                               id="cari"
                               name="cari"
                               value="{{ $cari }}"
                               class="form-control form-control-sm"
                               placeholder="Nomor surat, kode, nama, NIM...">
                    </div>

                    <button type="submit"
                            class="btn btn-sm text-white"
                            style="background: #075985;">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>

                    @if ($cari || $tanggalDari || $tanggalSampai)
                        <a href="{{ route('kajur.arsip.index', $jenisAktif ? ['jenis' => $jenisAktif->kode] : []) }}"
                           class="btn btn-sm btn-outline-secondary">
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
                            <th class="text-muted small py-3">Nomor Surat & Antrian</th>
                            <th class="text-muted small py-3">Pemohon</th>
                            <th class="text-muted small py-3">Jenis Surat</th>
                            <th class="text-muted small py-3">Tanggal TTD</th>
                            <th class="text-muted small py-3">Status</th>
                            <th class="text-muted small py-3 text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($pengajuans as $index => $pengajuan)
                            <tr>
                                <td>{{ $pengajuans->firstItem() + $index }}</td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $pengajuan->surat?->nomor_surat ?? '-' }}
                                    </div>
                                    <small class="text-muted">
                                        Antrian: {{ $pengajuan->labelAntrian() }}
                                    </small>
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $pengajuan->mahasiswa?->user?->name ?? 'Nama tidak tersedia' }}
                                    </div>
                                    <small class="text-muted">
                                        NIM: {{ $pengajuan->mahasiswa?->nim ?? '-' }}
                                    </small>
                                </td>

                                <td>
                                    {{ $pengajuan->jenisSurat?->nama ?? '-' }}
                                </td>

                                <td>
                                    <div>
                                        {{ $pengajuan->surat?->ditandatangani_at?->format('d/m/Y') ?? '-' }}
                                    </div>
                                    @if ($pengajuan->surat?->ditandatangani_at)
                                        <small class="text-muted">
                                            {{ $pengajuan->surat->ditandatangani_at->format('H:i') }} WIB
                                        </small>
                                    @endif
                                </td>

                                <td>
                                    <span class="badge rounded-pill px-3 py-2"
                                          style="background: #dcfce7; color: #15803d;">
                                        <i class="bi bi-check-circle me-1"></i>
                                        Sudah Ditandatangani
                                    </span>
                                </td>

                                <td class="text-center">
                                    <a href="{{ route('kajur.arsip.show', $pengajuan) }}"
                                       class="btn btn-sm text-white"
                                       style="background: #075985;">
                                        <i class="bi bi-eye me-1"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bi bi-archive"
                                       style="font-size: 45px; color: #94a3b8;"></i>

                                    <h6 class="fw-bold mt-3">
                                        Belum Ada Arsip Surat
                                    </h6>

                                    <p class="text-muted small mb-0">
                                        Belum ada surat {{ $jenisAktif ? $jenisAktif->nama . ' ' : '' }}yang ditandatangani.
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
