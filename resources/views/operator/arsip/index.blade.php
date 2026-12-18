@extends('layouts.app')
@section('title', 'Arsip Surat')
@section('content')

<div class="mb-3">
    <h1 class="h4 mb-1">Arsip Surat</h1>
    <p class="text-muted small mb-0">
        Arsip surat yang selesai dan sudah diserahkan kepada mahasiswa.
    </p>
</div>

@php
    $adaFilter = request()->filled('cari')
        || request()->filled('program_studi_id')
        || request()->filled('jenis_surat_id')
        || request()->filled('angkatan')
        || request()->filled('pejabat_id')
        || request()->filled('tahun')
        || request()->filled('bulan')
        || request()->filled('tanggal_dari')
        || request()->filled('tanggal_sampai')
        || (request()->filled('basis_tanggal') && request('basis_tanggal') !== 'selesai')
        || (request()->filled('urut') && request('urut') !== 'terbaru')
        || (request()->filled('per_halaman') && (int) request('per_halaman') !== 10);

    $todayWita = \Carbon\CarbonImmutable::now('Asia/Makassar');
@endphp

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3">
        <form method="GET" action="{{ route('operator.arsip.index') }}">
            <div class="row g-2 align-items-end">
                <div class="col-lg-4">
                    <label class="form-label small text-muted mb-1" for="cari">Pencarian Arsip</label>
                    <input class="form-control form-control-sm"
                           type="search"
                           id="cari"
                           name="cari"
                           value="{{ request('cari') }}"
                           placeholder="Nama, NIM, no. surat, tiket, #antrian, tujuan...">
                </div>

                <div class="col-md-4 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="program_studi_id">Program Studi</label>
                    <select class="form-select form-select-sm"
                            id="program_studi_id"
                            name="program_studi_id"
                            onchange="this.form.submit()">
                        <option value="">Semua Prodi</option>
                        @foreach($programStudis as $prodi)
                            <option value="{{ $prodi->id }}"
                                @selected((string) request('program_studi_id') === (string) $prodi->id)>
                                {{ $prodi->kode }} - {{ $prodi->nama }} ({{ $prodi->jumlah_arsip ?? 0 }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-lg-3">
                    <label class="form-label small text-muted mb-1" for="jenis_surat_id">Jenis Surat</label>
                    <select class="form-select form-select-sm"
                            id="jenis_surat_id"
                            name="jenis_surat_id"
                            onchange="this.form.submit()">
                        <option value="">Semua Jenis</option>
                        @foreach($jenisSurats as $jenis)
                            <option value="{{ $jenis->id }}"
                                @selected((string) request('jenis_surat_id') === (string) $jenis->id)>
                                {{ $jenis->kode }} - {{ $jenis->nama }} ({{ $jenis->jumlah_arsip }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2 col-lg-1">
                    <label class="form-label small text-muted mb-1" for="angkatan">Angkatan</label>
                    <select class="form-select form-select-sm"
                            id="angkatan"
                            name="angkatan"
                            onchange="this.form.submit()">
                        <option value="">Semua</option>
                        @foreach($angkatans as $thnAngkatan)
                            <option value="{{ $thnAngkatan }}" @selected((string) request('angkatan') === (string) $thnAngkatan)>
                                {{ $thnAngkatan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2 col-lg-1">
                    <label class="form-label small text-muted mb-1" for="pejabat_id">Penandatangan</label>
                    <select class="form-select form-select-sm"
                            id="pejabat_id"
                            name="pejabat_id"
                            onchange="this.form.submit()">
                        <option value="">Semua</option>
                        @foreach($pejabats as $pejabat)
                            <option value="{{ $pejabat->id }}"
                                @selected((string) request('pejabat_id') === (string) $pejabat->id)>
                                {{ $pejabat->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-1 d-grid">
                    <button class="btn btn-primary btn-sm" type="submit">
                        <i class="bi bi-search me-1"></i>Cari
                    </button>
                </div>
            </div>

            <div class="row g-2 align-items-end mt-1 pt-2 border-top">
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="basis_tanggal">Filter Tanggal</label>
                    <select class="form-select form-select-sm" id="basis_tanggal" name="basis_tanggal">
                        <option value="selesai" @selected($basisTanggal === 'selesai')>Tanggal Selesai</option>
                        <option value="surat" @selected($basisTanggal === 'surat')>Tanggal Surat</option>
                    </select>
                </div>

                <div class="col-6 col-md-2 col-lg-1">
                    <label class="form-label small text-muted mb-1" for="tahun">Tahun</label>
                    <select class="form-select form-select-sm"
                            id="tahun"
                            name="tahun"
                            onchange="this.form.submit()">
                        <option value="">Semua</option>
                        @foreach($daftarTahun as $thn)
                            <option value="{{ $thn }}" @selected((string) request('tahun') === (string) $thn)>
                                {{ $thn }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="bulan">Bulan</label>
                    <select class="form-select form-select-sm"
                            id="bulan"
                            name="bulan"
                            onchange="this.form.submit()">
                        <option value="">Semua Bulan</option>
                        @foreach($daftarBulan as $angkaBulan => $namaBulan)
                            <option value="{{ $angkaBulan }}" @selected((string) request('bulan') === (string) $angkaBulan)>
                                {{ $namaBulan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="tanggal_dari">Dari Tanggal</label>
                    <input class="form-control form-control-sm"
                           type="date"
                           id="tanggal_dari"
                           name="tanggal_dari"
                           value="{{ request('tanggal_dari') }}">
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="tanggal_sampai">Sampai Tanggal</label>
                    <input class="form-control form-control-sm"
                           type="date"
                           id="tanggal_sampai"
                           name="tanggal_sampai"
                           value="{{ request('tanggal_sampai') }}">
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="urut">Urutan</label>
                    <select class="form-select form-select-sm"
                            id="urut"
                            name="urut"
                            onchange="this.form.submit()">
                        <option value="terbaru" @selected($urut === 'terbaru')>Selesai Terbaru</option>
                        <option value="terlama" @selected($urut === 'terlama')>Selesai Terlama</option>
                        <option value="nomor_surat" @selected($urut === 'nomor_surat')>No. Surat A–Z</option>
                        <option value="tanggal_surat_desc" @selected($urut === 'tanggal_surat_desc')>Tgl Surat Terbaru</option>
                        <option value="nama_az" @selected($urut === 'nama_az')>Nama A–Z</option>
                        <option value="nama_za" @selected($urut === 'nama_za')>Nama Z–A</option>
                    </select>
                </div>

                <div class="col-6 col-md-2 col-lg-1">
                    <label class="form-label small text-muted mb-1" for="per_halaman">Baris</label>
                    <select class="form-select form-select-sm"
                            id="per_halaman"
                            name="per_halaman"
                            onchange="this.form.submit()">
                        @foreach([10, 25, 50, 100] as $jumlah)
                            <option value="{{ $jumlah }}" @selected($perHalaman === $jumlah)>
                                {{ $jumlah }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top">
                <div class="d-flex flex-wrap align-items-center gap-1">
                    <span class="small text-muted me-1">Cepat:</span>
                    <a class="btn btn-sm btn-outline-secondary py-0 px-2"
                       href="{{ route('operator.arsip.index', array_merge(request()->except(['tahun','bulan','tanggal_dari','tanggal_sampai','page']), ['tanggal_dari' => $todayWita->toDateString(), 'tanggal_sampai' => $todayWita->toDateString()])) }}">
                        Hari Ini
                    </a>
                    <a class="btn btn-sm btn-outline-secondary py-0 px-2"
                       href="{{ route('operator.arsip.index', array_merge(request()->except(['tahun','bulan','tanggal_dari','tanggal_sampai','page']), ['tanggal_dari' => $todayWita->subDays(6)->toDateString(), 'tanggal_sampai' => $todayWita->toDateString()])) }}">
                        7 Hari
                    </a>
                    <a class="btn btn-sm btn-outline-secondary py-0 px-2"
                       href="{{ route('operator.arsip.index', array_merge(request()->except(['tahun','bulan','tanggal_dari','tanggal_sampai','page']), ['tanggal_dari' => $todayWita->startOfMonth()->toDateString(), 'tanggal_sampai' => $todayWita->toDateString()])) }}">
                        Bulan Ini
                    </a>
                    <a class="btn btn-sm btn-outline-secondary py-0 px-2"
                       href="{{ route('operator.arsip.index', array_merge(request()->except(['tahun','bulan','tanggal_dari','tanggal_sampai','page']), ['tahun' => $todayWita->year])) }}">
                        Tahun {{ $todayWita->year }}
                    </a>
                </div>

                @if($adaFilter)
                    <a class="btn btn-outline-danger btn-sm py-0 px-2"
                       href="{{ route('operator.arsip.index') }}">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Semua
                    </a>
                @endif
            </div>
        </form>

        @if($adaFilter)
            @php
                $prodiDipilih = $programStudis->firstWhere('id', (int) request('program_studi_id'));
                $jenisDipilih = $jenisSurats->firstWhere('id', (int) request('jenis_surat_id'));
                $pejabatDipilih = $pejabats->firstWhere('id', (int) request('pejabat_id'));
            @endphp
            <div class="d-flex flex-wrap align-items-center gap-1 mt-2 pt-2 border-top small">
                <span class="text-muted me-1">Filter aktif:</span>
                @if(request()->filled('cari'))
                    <a href="{{ route('operator.arsip.index', request()->except(['cari', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Cari: "{{ request('cari') }}" &times;
                    </a>
                @endif
                @if($prodiDipilih)
                    <a href="{{ route('operator.arsip.index', request()->except(['program_studi_id', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Prodi: {{ $prodiDipilih->kode }} &times;
                    </a>
                @endif
                @if($jenisDipilih)
                    <a href="{{ route('operator.arsip.index', request()->except(['jenis_surat_id', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Jenis: {{ $jenisDipilih->kode }} &times;
                    </a>
                @endif
                @if(request()->filled('angkatan'))
                    <a href="{{ route('operator.arsip.index', request()->except(['angkatan', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Angkatan: {{ request('angkatan') }} &times;
                    </a>
                @endif
                @if($pejabatDipilih)
                    <a href="{{ route('operator.arsip.index', request()->except(['pejabat_id', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        TTD: {{ $pejabatDipilih->nama }} &times;
                    </a>
                @endif
                @if(request()->filled('tahun'))
                    <a href="{{ route('operator.arsip.index', request()->except(['tahun', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Tahun: {{ request('tahun') }} &times;
                    </a>
                @endif
                @if(request()->filled('bulan') && isset($daftarBulan[(int) request('bulan')]))
                    <a href="{{ route('operator.arsip.index', request()->except(['bulan', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Bulan: {{ $daftarBulan[(int) request('bulan')] }} &times;
                    </a>
                @endif
                @if(request()->filled('tanggal_dari') || request()->filled('tanggal_sampai'))
                    <a href="{{ route('operator.arsip.index', request()->except(['tanggal_dari', 'tanggal_sampai', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        {{ $basisTanggal === 'surat' ? 'Tgl Surat' : 'Tgl Selesai' }}:
                        {{ request('tanggal_dari') ?: '...' }} s/d {{ request('tanggal_sampai') ?: '...' }} &times;
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 px-3">
        <span class="fw-semibold">Daftar Arsip Surat</span>
        <span class="badge text-bg-secondary">{{ $pengajuans->total() }} surat</span>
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
                        <td>{{ $pengajuans->firstItem() + $loop->index }}</td>

                        <td class="fw-semibold text-nowrap">
                            {{ $item->nomor_antrian ? '#' . $item->nomor_antrian : $item->kode_tiket }}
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

                        <td>{{ $item->mahasiswa?->programStudi?->kode ?? '-' }}</td>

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
                            <span class="badge text-bg-dark">Selesai</span>
                        </td>

                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-1">
                                <a class="btn btn-sm btn-outline-primary"
                                   href="{{ route('operator.surat.pratinjau', $item->id) }}">
                                    <i class="bi bi-file-earmark-text me-1"></i>Lihat Surat
                                </a>
                                <a class="btn btn-sm btn-outline-secondary"
                                   target="_blank"
                                   rel="noopener"
                                   href="{{ route('operator.surat.cetak', $item->id) }}"
                                   title="Cetak Surat">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            Belum ada arsip yang cocok.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white small text-muted">
        Menampilkan {{ $pengajuans->firstItem() ?? 0 }}–{{ $pengajuans->lastItem() ?? 0 }}
        dari {{ $pengajuans->total() }} surat
    </div>
</div>

@if($pengajuans->hasPages())
    <div class="mt-3">
        {{ $pengajuans->links('pagination::bootstrap-5') }}
    </div>
@endif

@endsection
