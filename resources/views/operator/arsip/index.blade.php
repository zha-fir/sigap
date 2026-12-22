@extends('layouts.app')
@section('title', 'Arsip Surat')

@push('styles')
<style>
    .sigap-filter-card .form-control,
    .sigap-filter-card .form-select { min-width: 0; max-width: 100%; }
    .sigap-filter-group {
        background: var(--sigap-bg);
        border: 1px solid var(--sigap-border);
        border-radius: var(--sigap-radius-sm);
    }
    .sigap-filter-card .filter-actions .btn { white-space: nowrap; }
</style>
@endpush

@section('content')

<div class="mb-3">
    <h1 class="h4 mb-1">Arsip Surat</h1>
    <p class="text-muted small mb-0">
        Arsip surat yang selesai dan sudah diserahkan kepada mahasiswa.
    </p>
</div>

@php
    $todayWita = \Carbon\CarbonImmutable::now('Asia/Makassar');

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

    $modePeriode = 'semua';
    if (request()->filled('tanggal_dari') || request()->filled('tanggal_sampai')) {
        $dari = request('tanggal_dari');
        $sampai = request('tanggal_sampai');
        if ($dari === $todayWita->toDateString() && $sampai === $todayWita->toDateString()) {
            $modePeriode = 'hari_ini';
        } elseif ($dari === $todayWita->subDays(6)->toDateString() && $sampai === $todayWita->toDateString()) {
            $modePeriode = '7_hari';
        } elseif ($dari === $todayWita->startOfMonth()->toDateString() && $sampai === $todayWita->toDateString()) {
            $modePeriode = 'bulan_ini';
        } else {
            $modePeriode = 'range';
        }
    } elseif (request()->filled('bulan')) {
        $modePeriode = 'bulan';
    } elseif (request()->filled('tahun')) {
        $modePeriode = 'tahun';
    }

    $pakaiTahun = in_array($modePeriode, ['bulan', 'tahun'], true);
    $pakaiBulan = $modePeriode === 'bulan';
    $pakaiTanggal = in_array($modePeriode, ['range', 'hari_ini', '7_hari', 'bulan_ini'], true);

    $angkatanAktif = request()->filled('angkatan');
    $pejabatAktif = request()->filled('pejabat_id');
    $periodeAktif = request()->filled('tahun')
        || request()->filled('bulan')
        || request()->filled('tanggal_dari')
        || request()->filled('tanggal_sampai')
        || $basisTanggal !== 'selesai';

    $jumlahFilterLanjutan = (int) $angkatanAktif
        + (int) $pejabatAktif
        + (int) $periodeAktif;
    $bukaLanjutan = $jumlahFilterLanjutan > 0;
@endphp

<div class="card border-0 shadow-sm mb-3 sigap-filter-card">
    <div class="card-body py-2 px-3">
        <form method="GET" action="{{ route('operator.arsip.index') }}" id="formFilterArsip">
            <input type="hidden" name="urut" value="{{ $urut }}">
            <input type="hidden" name="per_halaman" value="{{ $perHalaman }}">

            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label class="form-label small text-muted mb-1" for="cari">Pencarian Arsip</label>
                    <input class="form-control form-control-sm"
                           type="search"
                           id="cari"
                           name="cari"
                           value="{{ request('cari') }}"
                           placeholder="Nama, NIM, no. surat, tiket, #antrian, tujuan...">
                </div>

                <div class="col-12 col-md-6 col-lg-3">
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

                <div class="col-12 col-md-6 col-lg-3">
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

                <div class="col-12 col-lg-3 filter-actions">
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary btn-sm flex-grow-1" type="submit">
                            <i class="bi bi-search me-1"></i>Cari
                        </button>
                        <button class="btn btn-outline-secondary btn-sm" type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#filterLanjutan"
                                aria-expanded="{{ $bukaLanjutan ? 'true' : 'false' }}"
                                aria-controls="filterLanjutan">
                            <i class="bi bi-funnel me-1"></i>Filter lanjutan
                            @if($jumlahFilterLanjutan > 0)
                                <span class="badge text-bg-primary ms-1">{{ $jumlahFilterLanjutan }}</span>
                            @endif
                        </button>
                    </div>
                </div>
            </div>

            <div class="collapse {{ $bukaLanjutan ? 'show' : '' }}" id="filterLanjutan">
                <div class="mt-3 pt-3 border-top">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-6 col-lg-4">
                            <label class="form-label small text-muted mb-1" for="angkatan">Angkatan</label>
                            <select class="form-select form-select-sm"
                                    id="angkatan"
                                    name="angkatan"
                                    onchange="this.form.submit()">
                                <option value="">Semua Angkatan</option>
                                @foreach($angkatans as $thnAngkatan)
                                    <option value="{{ $thnAngkatan }}" @selected((string) request('angkatan') === (string) $thnAngkatan)>
                                        {{ $thnAngkatan }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-6 col-lg-4">
                            <label class="form-label small text-muted mb-1" for="pejabat_id">Penandatangan</label>
                            <select class="form-select form-select-sm"
                                    id="pejabat_id"
                                    name="pejabat_id"
                                    onchange="this.form.submit()">
                                <option value="">Semua Penandatangan</option>
                                @foreach($pejabats as $pejabat)
                                    <option value="{{ $pejabat->id }}"
                                        @selected((string) request('pejabat_id') === (string) $pejabat->id)>
                                        {{ $pejabat->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="sigap-filter-group p-2 p-md-3 mt-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-4 col-lg-3">
                                <label class="form-label small text-muted mb-1" for="basis_tanggal">Filter Tanggal</label>
                                <select class="form-select form-select-sm" id="basis_tanggal" name="basis_tanggal">
                                    <option value="selesai" @selected($basisTanggal === 'selesai')>Tanggal Selesai</option>
                                    <option value="surat" @selected($basisTanggal === 'surat')>Tanggal Surat</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-4 col-lg-3">
                                <label class="form-label small text-muted mb-1" for="mode_periode">Mode Periode</label>
                                <select class="form-select form-select-sm"
                                        id="mode_periode"
                                        onchange="terapkanModePeriodeArsip(this.value, ['semua','hari_ini','7_hari','bulan_ini','tahun'].indexOf(this.value) !== -1)">
                                    <option value="semua" @selected($modePeriode === 'semua')>Semua Waktu</option>
                                    <option value="hari_ini" @selected($modePeriode === 'hari_ini')
                                            data-dari="{{ $todayWita->toDateString() }}"
                                            data-sampai="{{ $todayWita->toDateString() }}">Hari Ini</option>
                                    <option value="7_hari" @selected($modePeriode === '7_hari')
                                            data-dari="{{ $todayWita->subDays(6)->toDateString() }}"
                                            data-sampai="{{ $todayWita->toDateString() }}">7 Hari Terakhir</option>
                                    <option value="bulan_ini" @selected($modePeriode === 'bulan_ini')
                                            data-dari="{{ $todayWita->startOfMonth()->toDateString() }}"
                                            data-sampai="{{ $todayWita->toDateString() }}">Bulan Ini</option>
                                    <option value="range" @selected($modePeriode === 'range')>Rentang Tanggal</option>
                                    <option value="bulan" @selected($modePeriode === 'bulan')>Bulan Tertentu</option>
                                    <option value="tahun" @selected($modePeriode === 'tahun')>Tahun Tertentu</option>
                                </select>
                            </div>

                            <div id="wrap_tahun" class="col-6 col-md-2 col-lg-2 @if(!$pakaiTahun) d-none @endif">
                                <label class="form-label small text-muted mb-1" for="tahun">Tahun</label>
                                <select class="form-select form-select-sm"
                                        id="tahun"
                                        name="tahun"
                                        data-tahun-default="{{ $todayWita->year }}"
                                        @disabled(!$pakaiTahun)
                                        onchange="this.form.submit()">
                                    <option value="">Semua</option>
                                    @foreach($daftarTahun as $thn)
                                        <option value="{{ $thn }}" @selected((string) request('tahun') === (string) $thn)>
                                            {{ $thn }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div id="wrap_bulan" class="col-6 col-md-2 col-lg-2 @if(!$pakaiBulan) d-none @endif">
                                <label class="form-label small text-muted mb-1" for="bulan">Bulan</label>
                                <select class="form-select form-select-sm"
                                        id="bulan"
                                        name="bulan"
                                        @disabled(!$pakaiBulan)
                                        onchange="this.form.submit()">
                                    <option value="">Semua Bulan</option>
                                    @foreach($daftarBulan as $angkaBulan => $namaBulan)
                                        <option value="{{ $angkaBulan }}" @selected((string) request('bulan') === (string) $angkaBulan)>
                                            {{ $namaBulan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div id="wrap_tanggal" class="row g-2 align-items-end mt-1 @if(!$pakaiTanggal) d-none @endif">
                            <div class="col-6 col-md-3 col-lg-2">
                                <label class="form-label small text-muted mb-1" for="tanggal_dari">Dari Tanggal</label>
                                <input class="form-control form-control-sm"
                                       type="date"
                                       id="tanggal_dari"
                                       name="tanggal_dari"
                                       value="{{ request('tanggal_dari') }}"
                                       @disabled(!$pakaiTanggal)>
                            </div>

                            <div class="col-6 col-md-3 col-lg-2">
                                <label class="form-label small text-muted mb-1" for="tanggal_sampai">Sampai Tanggal</label>
                                <input class="form-control form-control-sm"
                                       type="date"
                                       id="tanggal_sampai"
                                       name="tanggal_sampai"
                                       value="{{ request('tanggal_sampai') }}"
                                       @disabled(!$pakaiTanggal)>
                            </div>
                        </div>
                    </div>
                </div>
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
                <a class="btn btn-outline-danger btn-sm py-0 px-2 ms-auto"
                   href="{{ route('operator.arsip.index') }}">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Semua
                </a>
            </div>
        @endif
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
        <span class="fw-semibold">
            Daftar Arsip Surat
            <span class="badge text-bg-secondary ms-1">{{ $pengajuans->total() }} surat</span>
        </span>

        <form method="GET" action="{{ route('operator.arsip.index') }}" class="d-flex flex-wrap align-items-center gap-2 small">
            @foreach(request()->except(['urut', 'per_halaman', 'page']) as $key => $value)
                @if(is_string($value) || is_numeric($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach

            <label class="d-flex align-items-center gap-1 mb-0 text-muted text-nowrap" for="urut">
                Urutan
                <select class="form-select form-select-sm w-auto"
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
            </label>

            <label class="d-flex align-items-center gap-1 mb-0 text-muted text-nowrap" for="per_halaman">
                Baris
                <select class="form-select form-select-sm w-auto"
                        id="per_halaman"
                        name="per_halaman"
                        onchange="this.form.submit()">
                    @foreach([10, 25, 50, 100] as $jumlah)
                        <option value="{{ $jumlah }}" @selected($perHalaman === $jumlah)>
                            {{ $jumlah }}
                        </option>
                    @endforeach
                </select>
            </label>
        </form>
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
                            {{ $item->labelAntrian() }}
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

@push('scripts')
<script>
    window.terapkanModePeriodeArsip = function (mode, kirim) {
        var form = document.getElementById('formFilterArsip');
        if (!form) return;

        var T = document.getElementById('tahun');
        var B = document.getElementById('bulan');
        var D = document.getElementById('tanggal_dari');
        var S = document.getElementById('tanggal_sampai');
        if (!T || !B || !D || !S) return;

        var wrapT = document.getElementById('wrap_tahun');
        var wrapB = document.getElementById('wrap_bulan');
        var wrapD = document.getElementById('wrap_tanggal');

        var aktifT = (mode === 'bulan' || mode === 'tahun');
        var aktifB = (mode === 'bulan');
        var aktifD = (mode === 'range' || mode === 'hari_ini' || mode === '7_hari' || mode === 'bulan_ini');

        if (wrapT) wrapT.classList.toggle('d-none', !aktifT);
        if (wrapB) wrapB.classList.toggle('d-none', !aktifB);
        if (wrapD) wrapD.classList.toggle('d-none', !aktifD);

        if (!aktifT) T.value = '';
        if (!aktifB) B.value = '';
        if (!aktifD) {
            D.value = '';
            S.value = '';
        }

        if (aktifD) {
            if (mode !== 'range') {
                var opsi = document.querySelector('#mode_periode option[value="' + mode + '"]');
                if (opsi) {
                    D.value = opsi.dataset.dari || '';
                    S.value = opsi.dataset.sampai || '';
                }
            }
        }

        if (aktifT && !T.value) {
            T.value = T.dataset.tahunDefault || '';
        }

        T.disabled = !aktifT;
        B.disabled = !aktifB;
        D.disabled = !aktifD;
        S.disabled = !aktifD;

        if (kirim) {
            form.submit();
        }
    };
</script>
@endpush
