@extends('layouts.app')

@section('title', 'Dashboard Super Admin')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-head-title">Dashboard Super Admin</h1>
            <p class="page-head-sub">Ringkasan pengguna, pengajuan, dan konfigurasi sistem SIGAP.</p>
        </div>
    </div>

    <x-welcome-card />

    {{-- 1. Perlu perhatian --}}
    @if (count($peringatan) > 0)
        <div class="card mb-4" style="border-left: 4px solid #F59E0B;">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle text-warning"></i>
                Perlu perhatian ({{ count($peringatan) }})
            </div>
            <ul class="list-group list-group-flush">
                @foreach ($peringatan as $item)
                    <li class="list-group-item d-flex justify-content-between align-items-center gap-3">
                        <span>{{ $item['pesan'] }}</span>
                        @if ($item['url'])
                            <a href="{{ $item['url'] }}" class="btn btn-sm btn-outline-secondary flex-shrink-0">
                                {{ $item['tombol'] }}
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="alert alert-success d-flex align-items-center gap-2">
            <i class="bi bi-check-circle"></i>
            Semua berjalan normal, tidak ada yang perlu ditindaklanjuti.
        </div>
    @endif

    {{-- 2. Kartu ringkasan --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div>
                        <p class="stat-label">Total pengguna</p>
                        <p class="stat-value">{{ $totalUser }}</p>
                        <p class="stat-label mt-1">{{ $userAktif }} aktif, {{ $totalUser - $userAktif }} nonaktif</p>
                    </div>
                    <span class="stat-icon stat-icon-sky"><i class="bi bi-people"></i></span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div>
                        <p class="stat-label">Total pengajuan</p>
                        <p class="stat-value">{{ $totalPengajuan }}</p>
                        <p class="stat-label mt-1">{{ $pengajuanBulanIni }} dibuat bulan ini</p>
                    </div>
                    <span class="stat-icon stat-icon-sky"><i class="bi bi-envelope-paper"></i></span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div>
                        <p class="stat-label">Pengajuan berjalan</p>
                        <p class="stat-value">{{ $pengajuanBerjalan }}</p>
                        <p class="stat-label mt-1">belum selesai atau ditolak</p>
                    </div>
                    <span class="stat-icon stat-icon-amber"><i class="bi bi-hourglass-split"></i></span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div>
                        <p class="stat-label">Template aktif</p>
                        <p class="stat-value">{{ $templateAktif }}</p>
                        <p class="stat-label mt-1">dari {{ $totalTemplate }} template</p>
                    </div>
                    <span class="stat-icon stat-icon-green"><i class="bi bi-file-earmark-text"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        {{-- 3. Pengguna per role --}}
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">Pengguna per role</div>
                <div class="card-body">
                    @foreach (\App\RoleUser::cases() as $role)
                        @php
                            $jumlah = $perRole[$role->value] ?? 0;
                            $persen = $totalUser > 0 ? round($jumlah / $totalUser * 100) : 0;
                        @endphp
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>{{ $role->label() }}</span>
                                <span class="fw-semibold">{{ $jumlah }} <span class="text-muted fw-normal">({{ $persen }}%)</span></span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar" style="width: {{ $persen }}%"></div>
                            </div>
                        </div>
                    @endforeach
                    <a href="{{ route('admin.users.index') }}" class="small text-decoration-none fw-semibold">
                        Kelola pengguna <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- 4. Pengajuan per status --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">Pengajuan per status</div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <tbody>
                            @foreach (\App\StatusPengajuan::cases() as $status)
                                <tr>
                                    <td><x-status-badge :status="$status" /></td>
                                    <td class="text-end fw-semibold">{{ $perStatus[$status->value] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        {{-- 5. Tren 6 bulan --}}
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">Pengajuan 6 bulan terakhir</div>
                <div class="card-body">
                    @foreach ($tren as $bulan)
                        <div class="d-flex align-items-center mb-2 gap-2">
                            <div class="small text-muted" style="width: 80px;">{{ $bulan['label'] }}</div>
                            <div class="progress flex-grow-1" style="height: 12px;">
                                <div class="progress-bar" style="width: {{ $trenMaks > 0 ? $bulan['total'] / $trenMaks * 100 : 0 }}%"></div>
                            </div>
                            <div class="text-end small fw-semibold" style="width: 30px;">{{ $bulan['total'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 6. Pengajuan terbaru --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">Pengajuan terbaru</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Nomor Antrian</th>
                                <th>Pengaju</th>
                                <th>Template</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($terbaru as $pengajuan)
                                <tr>
                                    <td class="fw-semibold text-nowrap">{{ $pengajuan->labelAntrian() }}</td>
                                    <td>{{ $pengajuan->mahasiswa->user->name }}</td>
                                    <td class="small">{{ $pengajuan->templateSurat->nama }}</td>
                                    <td><x-status-badge :status="$pengajuan->status" /></td>
                                    <td class="small text-muted text-nowrap">{{ $pengajuan->created_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state"><i class="bi bi-inbox"></i>Belum ada pengajuan.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- 7. Pintasan --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">Pintasan</div>
                <div class="card-body d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.users.create') }}" class="btn btn-outline-primary">
                        <i class="bi bi-person-plus"></i>Tambah pengguna
                    </a>
                    <a href="{{ route('admin.template.index') }}" class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark-text"></i>Kelola template surat
                    </a>
                    <a href="{{ route('admin.jenis-surat.index') }}" class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark"></i>Jenis surat
                    </a>
                    <a href="{{ route('admin.program-studi.index') }}" class="btn btn-outline-primary">
                        <i class="bi bi-mortarboard"></i>Program studi
                    </a>
                    <a href="{{ route('admin.pengaturan.edit') }}" class="btn btn-outline-primary">
                        <i class="bi bi-gear"></i>Pengaturan
                    </a>
                </div>
            </div>
        </div>

        {{-- 8. Info layanan --}}
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">Pengaturan layanan saat ini</div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Jam layanan</span>
                        <span class="fw-semibold">{{ $layanan['jam_mulai'] }} sampai {{ $layanan['jam_selesai'] }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Estimasi proses</span>
                        <span class="fw-semibold">{{ $layanan['estimasi'] }} hari kerja</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
@endsection
