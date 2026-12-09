@extends('layouts.app')

@section('title', 'Dashboard Super Admin')

@section('content')
    <h1 class="h4 mb-3">Dashboard Super Admin</h1>

    {{-- 1. Perlu perhatian --}}
    @if (count($peringatan) > 0)
        <div class="card border-warning mb-4">
            <div class="card-header bg-warning-subtle fw-semibold">
                Perlu perhatian ({{ count($peringatan) }})
            </div>
            <ul class="list-group list-group-flush">
                @foreach ($peringatan as $item)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>{{ $item['pesan'] }}</span>
                        @if ($item['url'])
                            <a href="{{ $item['url'] }}" class="btn btn-sm btn-outline-secondary ms-3 flex-shrink-0">
                                {{ $item['tombol'] }}
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="alert alert-success">Semua berjalan normal, tidak ada yang perlu ditindaklanjuti.</div>
    @endif

    {{-- 2. Kartu ringkasan --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Total pengguna</div>
                    <div class="fs-2 fw-semibold">{{ $totalUser }}</div>
                    <div class="small text-muted">{{ $userAktif }} aktif, {{ $totalUser - $userAktif }} nonaktif</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Total pengajuan</div>
                    <div class="fs-2 fw-semibold">{{ $totalPengajuan }}</div>
                    <div class="small text-muted">{{ $pengajuanBulanIni }} dibuat bulan ini</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Pengajuan berjalan</div>
                    <div class="fs-2 fw-semibold">{{ $pengajuanBerjalan }}</div>
                    <div class="small text-muted">belum selesai atau ditolak</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Template aktif</div>
                    <div class="fs-2 fw-semibold">{{ $templateAktif }}</div>
                    <div class="small text-muted">dari {{ $totalTemplate }} template</div>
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
                            <div class="d-flex justify-content-between small">
                                <span>{{ $role->label() }}</span>
                                <span class="fw-semibold">{{ $jumlah }}</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar" style="width: {{ $persen }}%"></div>
                            </div>
                        </div>
                    @endforeach
                    <a href="{{ route('admin.users.index') }}" class="small">Kelola pengguna</a>
                </div>
            </div>
        </div>

        {{-- 4. Pengajuan per status --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">Pengajuan per status</div>
                <ul class="list-group list-group-flush">
                    @foreach (\App\StatusPengajuan::cases() as $status)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <x-status-badge :status="$status" />
                            <span class="fw-semibold">{{ $perStatus[$status->value] ?? 0 }}</span>
                        </li>
                    @endforeach
                </ul>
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
                        <div class="d-flex align-items-center mb-2">
                            <div class="small text-muted" style="width: 80px;">{{ $bulan['label'] }}</div>
                            <div class="progress flex-grow-1" style="height: 16px;">
                                <div class="progress-bar" style="width: {{ $bulan['total'] / $trenMaks * 100 }}%"></div>
                            </div>
                            <div class="ms-2 text-end" style="width: 30px;">{{ $bulan['total'] }}</div>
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
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode tiket</th>
                                <th>Pengaju</th>
                                <th>Template</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($terbaru as $pengajuan)
                                <tr>
                                    <td>{{ $pengajuan->kode_tiket }}</td>
                                    <td>{{ $pengajuan->mahasiswa->user->name }}</td>
                                    <td class="small">{{ $pengajuan->templateSurat->nama }}</td>
                                    <td><x-status-badge :status="$pengajuan->status" /></td>
                                    <td class="small text-muted">{{ $pengajuan->created_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">Belum ada pengajuan.</td>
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
                    <a href="{{ route('admin.users.create') }}" class="btn btn-outline-primary">Tambah pengguna</a>
                    <a href="{{ route('admin.template.index') }}" class="btn btn-outline-primary">Kelola template surat</a>
                    <a href="{{ route('admin.jenis-surat.index') }}" class="btn btn-outline-primary">Jenis surat</a>
                    <a href="{{ route('admin.program-studi.index') }}" class="btn btn-outline-primary">Program studi</a>
                    <a href="{{ route('admin.pengaturan.edit') }}" class="btn btn-outline-primary">Pengaturan</a>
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
                        <span>{{ $layanan['jam_mulai'] }} sampai {{ $layanan['jam_selesai'] }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Estimasi proses</span>
                        <span>{{ $layanan['estimasi'] }} hari kerja</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Batas pengambilan surat</span>
                        <span>{{ $layanan['batas'] }} hari</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
@endsection