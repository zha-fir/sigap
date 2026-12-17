@extends('layouts.app')
@section('title', 'Arsip Surat')
@section('content')

<div class="mb-3">
    <h1 class="h4 mb-1">Arsip Surat</h1>
    <p class="text-muted small mb-0">
        Arsip surat yang selesai dan sudah diserahkan
        kepada mahasiswa.
    </p>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET"
              action="{{ route('operator.arsip.index') }}"
              class="row g-3 align-items-end">

            <div class="col-lg-4">
                <label class="form-label" for="cari">
                    Nama, NIM, Nomor Surat / Antrian
                </label>
                <input class="form-control"
                       type="search"
                       id="cari"
                       name="cari"
                       value="{{ request('cari') }}"
                       placeholder="Ketik kata kunci...">
            </div>

            <div class="col-md-4 col-lg-4">
                <label class="form-label" for="program_studi_id">
                    Program Studi
                </label>
                <select class="form-select"
                        id="program_studi_id"
                        name="program_studi_id">

                    <option value="">Semua Prodi</option>

                    @foreach($programStudis as $prodi)
                        <option value="{{ $prodi->id }}"
                            @selected((string) request('program_studi_id') === (string) $prodi->id)>
                            {{ $prodi->kode }} - {{ $prodi->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 col-lg-4">
                <label class="form-label" for="jenis_surat_id">
                    Jenis Surat
                </label>
                <select class="form-select"
                        id="jenis_surat_id"
                        name="jenis_surat_id">

                    <option value="">Semua Jenis Surat</option>

                    @foreach($jenisSurats as $jenis)
                        <option value="{{ $jenis->id }}"
                            @selected((string) request('jenis_surat_id') === (string) $jenis->id)>
                            {{ $jenis->kode }} -
                            {{ $jenis->nama }}
                            ({{ $jenis->jumlah_arsip }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6 col-lg-3">
                <label class="form-label" for="tanggal_dari">
                    Tanggal Selesai — Dari
                </label>
                <input class="form-control"
                       type="date"
                       id="tanggal_dari"
                       name="tanggal_dari"
                       value="{{ request('tanggal_dari') }}">
            </div>

            <div class="col-md-6 col-lg-3">
                <label class="form-label" for="tanggal_sampai">
                    Tanggal Selesai — Sampai
                </label>
                <input class="form-control"
                       type="date"
                       id="tanggal_sampai"
                       name="tanggal_sampai"
                       value="{{ request('tanggal_sampai') }}">
            </div>

            <div class="col-md-6 col-lg-3">
                <label class="form-label" for="urut">
                    Urutan
                </label>
                <select class="form-select"
                        id="urut"
                        name="urut">

                    <option value="terbaru"
                        @selected($urut === 'terbaru')>
                        Terbaru Selesai
                    </option>

                    <option value="terlama"
                        @selected($urut === 'terlama')>
                        Terlama Selesai
                    </option>

                    <option value="nama_az"
                        @selected($urut === 'nama_az')>
                        Nama A-Z
                    </option>
                </select>
            </div>

            <div class="col-md-6 col-lg-3">
                <label class="form-label" for="per_halaman">
                    Jumlah Baris
                </label>
                <select class="form-select"
                        id="per_halaman"
                        name="per_halaman">

                    @foreach([10, 25, 50] as $jumlah)
                        <option value="{{ $jumlah }}"
                            @selected($perHalaman === $jumlah)>
                            {{ $jumlah }} per halaman
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 d-flex gap-2 flex-wrap align-items-center">
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-search me-1"></i>
                    Terapkan Filter
                </button>

                <a class="btn btn-outline-secondary"
                   href="{{ route('operator.arsip.index') }}">
                    Reset
                </a>

                <span class="small text-muted ms-auto">
                    Tanggal selesai mengikuti WITA
                </span>
            </div>
        </form>

        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <span class="small text-muted">
                Cari cepat:
            </span>

            <a class="btn btn-sm btn-outline-secondary"
               href="{{ route('operator.arsip.index', array_merge(
                    request()->except(['tanggal_dari','tanggal_sampai','page']),
                    [
                        'tanggal_dari' => now('Asia/Makassar')->toDateString(),
                        'tanggal_sampai' => now('Asia/Makassar')->toDateString()
                    ]
               )) }}">
                Hari Ini
            </a>

            <a class="btn btn-sm btn-outline-secondary"
               href="{{ route('operator.arsip.index', array_merge(
                    request()->except(['tanggal_dari','tanggal_sampai','page']),
                    [
                        'tanggal_dari' => now('Asia/Makassar')->subDays(6)->toDateString(),
                        'tanggal_sampai' => now('Asia/Makassar')->toDateString()
                    ]
               )) }}">
                7 Hari Terakhir
            </a>

            <a class="btn btn-sm btn-outline-secondary"
               href="{{ route('operator.arsip.index', array_merge(
                    request()->except(['tanggal_dari','tanggal_sampai','page']),
                    [
                        'tanggal_dari' => now('Asia/Makassar')->startOfMonth()->toDateString(),
                        'tanggal_sampai' => now('Asia/Makassar')->toDateString()
                    ]
               )) }}">
                Bulan Ini
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">
            Hasil Arsip Surat
        </span>

        <span class="badge text-bg-secondary">
            {{ $pengajuans->total() }} surat
        </span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Nomor Antrian</th>
                    <th>Nomor Surat</th>
                    <th>Mahasiswa</th>
                    <th>Prodi</th>
                    <th>Jenis Surat</th>
                    <th>Tanggal Selesai</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($pengajuans as $item)
                    <tr>
                        <td>
                            {{ $pengajuans->firstItem() + $loop->index }}
                        </td>

                        <td class="fw-semibold text-nowrap">
                            {{ $item->kode_tiket }}
                        </td>

                        <td class="text-nowrap">
                            {{ $item->surat?->nomor_surat ?? '-' }}
                        </td>

                        <td>
                            {{ $item->mahasiswa?->user?->name ?? '-' }}

                            <small class="text-muted d-block">
                                {{ $item->mahasiswa?->nim ?? '-' }}
                            </small>
                        </td>

                        <td>
                            {{ $item->mahasiswa?->programStudi?->kode ?? '-' }}
                        </td>

                        <td>
                            @if($item->jenisSurat)
                                <span class="badge text-bg-light border text-dark">
                                    {{ $item->jenisSurat->kode }}
                                </span>
                            @endif

                            {{ $item->jenisSurat?->nama ?? '-' }}
                        </td>

                        <td class="text-nowrap">
                            {{ $item->selesai_pada
                                ? \Carbon\Carbon::parse($item->selesai_pada, 'UTC')->timezone('Asia/Makassar')->format('d-m-Y')
                                : '-' }}
                        </td>

                        <td>
                            <span class="badge text-bg-dark">
                                Selesai
                            </span>
                        </td>

                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary text-nowrap"
                               href="{{ route('operator.surat.pratinjau', $item->id) }}">
                                <i class="bi bi-file-earmark-text me-1"></i>
                                Lihat Surat
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9"
                            class="text-center text-muted py-4">
                            Belum ada arsip yang cocok.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white small text-muted">
        Menampilkan
        {{ $pengajuans->firstItem() ?? 0 }}–{{ $pengajuans->lastItem() ?? 0 }}
        dari {{ $pengajuans->total() }} surat
    </div>
</div>

@if($pengajuans->hasPages())
    <div class="mt-3">
        {{ $pengajuans->links('pagination::bootstrap-5') }}
    </div>
@endif

@endsection
