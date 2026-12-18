@extends('layouts.app')
@section('title', 'Antrean Pengajuan')
@section('content')

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Antrean Pengajuan</h1>
        <p class="text-muted small mb-0">
            Kelola pengajuan masuk sesuai kuota layanan hari ini.
        </p>
    </div>

    @if(isset($ringkasanLayanan))
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="small text-muted">
                Kuota: <strong>{{ $ringkasanLayanan['sudah_dibuka'] }}/{{ $ringkasanLayanan['kuota'] }}</strong>
            </span>

            @if($ringkasanLayanan['bisa_buka_antrian'] && $ringkasanLayanan['kuota'] === 0 && $ringkasanLayanan['menunggu_dibuka'] > 0)
                <form method="POST" action="{{ route('operator.layanan.kuota') }}" class="m-0">
                    @csrf
                    <input type="hidden" name="kuota" value="10">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-unlock me-1"></i>Buka Antrian Hari Ini (10)
                    </button>
                </form>
            @elseif($ringkasanLayanan['bisa_buka_antrian'] && $ringkasanLayanan['sisa_kuota'] > 0 && $ringkasanLayanan['menunggu_dibuka'] > 0)
                <form method="POST" action="{{ route('operator.layanan.buka') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-unlock me-1"></i>Buka Antrian ({{ $ringkasanLayanan['sisa_kuota'] }} slot)
                    </button>
                </form>
            @endif

            <a href="{{ route('operator.layanan.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-sliders me-1"></i>Atur Layanan
            </a>
        </div>
    @endif
</div>

@if(isset($ringkasanLayanan) && !empty($ringkasanLayanan['catatan_pergeseran']))
    <div class="alert alert-warning small py-2 mb-3">
        <i class="bi bi-clock-history me-1"></i>
        {{ $ringkasanLayanan['catatan_pergeseran'] }}
    </div>
@endif

@php
    $adaFilter = request()->filled('cari')
        || request()->filled('program_studi_id')
        || request()->filled('jenis_surat_id')
        || request()->filled('angkatan')
        || request()->filled('kesiapan')
        || request()->filled('tanggal_dari')
        || request()->filled('tanggal_sampai')
        || (request()->filled('basis_tanggal') && request('basis_tanggal') !== 'diajukan')
        || (request()->filled('status') && request('status') !== 'aktif')
        || (request()->filled('urut') && request('urut') !== 'terbaru')
        || (request()->filled('per_halaman') && (int) request('per_halaman') !== 10);

    $todayWita = \Carbon\CarbonImmutable::now('Asia/Makassar');
    $quickTabs = [
        'aktif' => ['label' => 'Antrean Aktif', 'count' => $ringkasanTab['aktif'] ?? 0],
        'verifikasi' => ['label' => 'Perlu Verifikasi', 'count' => $ringkasanTab['verifikasi'] ?? 0],
        'diajukan' => ['label' => 'Diajukan', 'count' => $ringkasanTab['diajukan'] ?? 0],
        'sudah_diperbaiki' => ['label' => 'Sudah Diperbaiki', 'count' => $ringkasanTab['sudah_diperbaiki'] ?? 0],
        'diproses' => ['label' => 'Diproses', 'count' => $ringkasanTab['diproses'] ?? 0],
        'perlu_revisi' => ['label' => 'Perlu Revisi', 'count' => $ringkasanTab['perlu_revisi'] ?? 0],
        'semua' => ['label' => 'Semua Status', 'count' => $ringkasanTab['semua'] ?? 0],
    ];

    $labelKesiapan = [
        'dibuka_hari_ini' => 'Dibuka Hari Ini',
        'sisa_kemarin' => 'Sisa Kemarin',
        'menunggu_kuota' => 'Menunggu Kuota',
    ];
@endphp

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap gap-1 pb-2 mb-2 border-bottom">
            @foreach($quickTabs as $kodeTab => $infoTab)
                @php
                    $isActiveTab = $statusFilter === $kodeTab;
                @endphp
                <a href="{{ route('operator.pengajuan.index', array_merge(request()->except(['status', 'page']), ['status' => $kodeTab])) }}"
                   class="btn btn-sm {{ $isActiveTab ? 'btn-primary' : 'btn-outline-secondary' }} d-inline-flex align-items-center gap-1 py-1 px-2">
                    <span>{{ $infoTab['label'] }}</span>
                    <span class="badge {{ $isActiveTab ? 'text-bg-light text-primary' : 'text-bg-secondary' }}">
                        {{ $infoTab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('operator.pengajuan.index') }}">
            <div class="row g-2 align-items-end">
                <div class="col-lg-4">
                    <label class="form-label small text-muted mb-1" for="cari">Pencarian</label>
                    <input class="form-control form-control-sm"
                           type="search"
                           id="cari"
                           name="cari"
                           value="{{ request('cari') }}"
                           placeholder="Nama, NIM, tiket, #antrian, isi surat...">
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
                                {{ $prodi->kode }} - {{ $prodi->nama }}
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
                        <option value="">Semua Jenis Surat</option>
                        @foreach($jenisSurats as $jenis)
                            <option value="{{ $jenis->id }}"
                                @selected((string) request('jenis_surat_id') === (string) $jenis->id)>
                                {{ $jenis->kode }} - {{ $jenis->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="status">Status Pengajuan</label>
                    <select class="form-select form-select-sm"
                            id="status"
                            name="status"
                            onchange="this.form.submit()">
                        <option value="aktif" @selected($statusFilter === 'aktif')>Antrean Aktif</option>
                        <option value="verifikasi" @selected($statusFilter === 'verifikasi')>Perlu Verifikasi</option>
                        <option value="semua" @selected($statusFilter === 'semua')>Semua Status</option>
                        @foreach($pilihanStatus as $status)
                            <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>
                                {{ $status->label() }}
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
                    <label class="form-label small text-muted mb-1" for="kesiapan">Kesiapan Kuota</label>
                    <select class="form-select form-select-sm"
                            id="kesiapan"
                            name="kesiapan"
                            onchange="this.form.submit()">
                        <option value="">Semua Kesiapan</option>
                        @foreach($labelKesiapan as $kodeKesiapan => $namaKesiapan)
                            <option value="{{ $kodeKesiapan }}" @selected($kesiapan === $kodeKesiapan)>
                                {{ $namaKesiapan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-1">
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

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small text-muted mb-1" for="basis_tanggal">Filter Berdasarkan</label>
                    <select class="form-select form-select-sm" id="basis_tanggal" name="basis_tanggal">
                        <option value="diajukan" @selected($basisTanggal === 'diajukan')>Tgl Pengajuan</option>
                        <option value="antrian" @selected($basisTanggal === 'antrian')>Tgl Antrian</option>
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
                        <option value="terbaru" @selected($urut === 'terbaru')>Terbaru</option>
                        <option value="terlama" @selected($urut === 'terlama')>Terlama (FIFO)</option>
                        <option value="antrian_asc" @selected($urut === 'antrian_asc')>No. Antrian (1–N)</option>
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
                    <a class="btn btn-xs btn-outline-secondary btn-sm py-0 px-2"
                       href="{{ route('operator.pengajuan.index', array_merge(request()->except(['tanggal_dari','tanggal_sampai','page']), ['tanggal_dari' => $todayWita->toDateString(), 'tanggal_sampai' => $todayWita->toDateString()])) }}">
                        Hari Ini
                    </a>
                    <a class="btn btn-xs btn-outline-secondary btn-sm py-0 px-2"
                       href="{{ route('operator.pengajuan.index', array_merge(request()->except(['tanggal_dari','tanggal_sampai','page']), ['tanggal_dari' => $todayWita->subDays(6)->toDateString(), 'tanggal_sampai' => $todayWita->toDateString()])) }}">
                        7 Hari
                    </a>
                    <a class="btn btn-xs btn-outline-secondary btn-sm py-0 px-2"
                       href="{{ route('operator.pengajuan.index', array_merge(request()->except(['tanggal_dari','tanggal_sampai','page']), ['tanggal_dari' => $todayWita->startOfMonth()->toDateString(), 'tanggal_sampai' => $todayWita->toDateString()])) }}">
                        Bulan Ini
                    </a>
                </div>

                <div class="d-flex align-items-center gap-2">
                    @if($adaFilter)
                        <a class="btn btn-outline-danger btn-sm py-0 px-2"
                           href="{{ route('operator.pengajuan.index') }}">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Semua
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if($adaFilter)
            @php
                $prodiDipilih = $programStudis->firstWhere('id', (int) request('program_studi_id'));
                $jenisDipilih = $jenisSurats->firstWhere('id', (int) request('jenis_surat_id'));
            @endphp
            <div class="d-flex flex-wrap align-items-center gap-1 mt-2 pt-2 border-top small">
                <span class="text-muted me-1">Filter aktif:</span>
                @if(request()->filled('cari'))
                    <a href="{{ route('operator.pengajuan.index', request()->except(['cari', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Cari: "{{ request('cari') }}" &times;
                    </a>
                @endif
                @if($prodiDipilih)
                    <a href="{{ route('operator.pengajuan.index', request()->except(['program_studi_id', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Prodi: {{ $prodiDipilih->kode }} &times;
                    </a>
                @endif
                @if($jenisDipilih)
                    <a href="{{ route('operator.pengajuan.index', request()->except(['jenis_surat_id', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Jenis: {{ $jenisDipilih->kode }} &times;
                    </a>
                @endif
                @if(request()->filled('angkatan'))
                    <a href="{{ route('operator.pengajuan.index', request()->except(['angkatan', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Angkatan: {{ request('angkatan') }} &times;
                    </a>
                @endif
                @if($kesiapan !== '' && isset($labelKesiapan[$kesiapan]))
                    <a href="{{ route('operator.pengajuan.index', request()->except(['kesiapan', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        Kesiapan: {{ $labelKesiapan[$kesiapan] }} &times;
                    </a>
                @endif
                @if(request()->filled('tanggal_dari') || request()->filled('tanggal_sampai'))
                    <a href="{{ route('operator.pengajuan.index', request()->except(['tanggal_dari', 'tanggal_sampai', 'page'])) }}"
                       class="badge text-bg-light border text-dark text-decoration-none">
                        {{ $basisTanggal === 'antrian' ? 'Tgl Antrian' : 'Tgl Pengajuan' }}:
                        {{ request('tanggal_dari') ?: '...' }} s/d {{ request('tanggal_sampai') ?: '...' }} &times;
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 px-3">
        <span class="fw-semibold">Daftar Antrean Pengajuan</span>
        <span class="badge text-bg-secondary">{{ $pengajuans->total() }} pengajuan</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Nomor Antrian</th>
                    <th>Mahasiswa</th>
                    <th>Prodi</th>
                    <th>Jenis Surat</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($pengajuans as $item)
                    @php
                        $awalHariIniUtc = ($ringkasanLayanan['tanggal'] ?? \Carbon\CarbonImmutable::now('Asia/Makassar')->startOfDay())->utc();
                        $hariIniStr = ($ringkasanLayanan['tanggal'] ?? \Carbon\CarbonImmutable::now('Asia/Makassar')->startOfDay())->toDateString();
                        $adalahSisaKemarin = ($item->dibuka_at && $item->dibuka_at->lt($awalHariIniUtc))
                            || ($item->antrian_tanggal && $item->antrian_tanggal->toDateString() < $hariIniStr);
                        $dibukaHariIni = $item->dibuka_at && $item->dibuka_at->gte($awalHariIniUtc);
                    @endphp
                    <tr>
                        <td>{{ $pengajuans->firstItem() + $loop->index }}</td>

                        <td class="fw-semibold text-nowrap">
                            @if($item->nomor_antrian)
                                #{{ $item->nomor_antrian }}
                                @if($item->antrian_tanggal)
                                    <small class="d-block text-muted fw-normal">
                                        {{ $item->antrian_tanggal->format('d-m-Y') }}
                                    </small>
                                @endif
                            @else
                                {{ $item->kode_tiket }}
                            @endif

                            @if(in_array($item->status, [\App\StatusPengajuan::Diajukan, \App\StatusPengajuan::SudahDiperbaiki], true))
                                @if($dibukaHariIni)
                                    <span class="badge text-bg-success mt-1">Dibuka</span>
                                @elseif($adalahSisaKemarin)
                                    <span class="badge text-bg-warning mt-1">Sisa Kemarin</span>
                                @else
                                    <span class="badge text-bg-secondary mt-1">Menunggu Kuota</span>
                                @endif
                            @endif
                        </td>

                        <td>
                            {{ $item->mahasiswa?->user?->name ?? '-' }}
                            <small class="d-block text-muted">
                                {{ $item->mahasiswa?->nim ?? '-' }}
                            </small>
                        </td>

                        <td>{{ $item->mahasiswa?->programStudi?->kode ?? '-' }}</td>

                        <td>{{ $item->jenisSurat?->nama ?? '-' }}</td>

                        <td class="text-nowrap">
                            {{ $item->diajukan_at?->copy()->timezone('Asia/Makassar')->format('d-m-Y') ?? '-' }}
                        </td>

                        <td><x-status-badge :status="$item->status" /></td>

                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-1">
                                @if($item->status === \App\StatusPengajuan::Diproses)
                                    <a class="btn btn-sm btn-primary"
                                       href="{{ route('operator.pengajuan.surat.edit', $item->id) }}">
                                        Buat Surat
                                    </a>
                                @elseif(in_array($item->status, [\App\StatusPengajuan::Ditandatangani, \App\StatusPengajuan::SiapDiambil], true))
                                    <a class="btn btn-sm btn-primary"
                                       href="{{ route('operator.surat.pratinjau', $item->id) }}">
                                        Periksa &amp; Cetak
                                    </a>
                                @endif

                                <a class="btn btn-sm btn-outline-primary"
                                   href="{{ route('operator.pengajuan.show', $item->id) }}">
                                    {{ in_array($item->status, [\App\StatusPengajuan::Diajukan, \App\StatusPengajuan::SudahDiperbaiki], true) ? 'Periksa' : 'Detail' }}
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Tidak ada pengajuan yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white small text-muted">
        Menampilkan {{ $pengajuans->firstItem() ?? 0 }}–{{ $pengajuans->lastItem() ?? 0 }}
        dari {{ $pengajuans->total() }} data
    </div>
</div>

@if($pengajuans->hasPages())
    <div class="mt-3">
        {{ $pengajuans->links('pagination::bootstrap-5') }}
    </div>
@endif

@endsection
