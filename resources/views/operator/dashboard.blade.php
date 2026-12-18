@extends('layouts.app')

@section('title', 'Dashboard Operator')

@section('content')

<div class="page-head">
    <div>
        <h1 class="page-head-title">Dashboard Operator</h1>
        <p class="page-head-sub">Ringkasan pekerjaan layanan surat jurusan.</p>
    </div>
</div>

<x-welcome-card />

@if($errors->any())
    <div class="alert alert-danger">
        {{ $errors->first() }}
    </div>
@endif

<div class="row g-3 mb-4">
    @foreach($statistik as $item)
        @php
            $ikonWarna = match ($item['warna']) {
                'primary' => 'stat-icon-sky',
                'info' => 'stat-icon-sky',
                'warning' => 'stat-icon-amber',
                'success' => 'stat-icon-green',
                'danger' => 'stat-icon-red',
                default => 'stat-icon-sky',
            };
        @endphp
        <div class="col-6 col-xl-3">
            <a href="{{ $item['url'] }}" class="stat-link">
                <div class="card stat-card">
                    <div class="card-body">
                        <div class="min-w-0">
                            <p class="stat-label">{{ $item['nama'] }}</p>
                            <p class="stat-value">{{ $item['jumlah'] }}</p>
                        </div>
                        <span class="stat-icon {{ $ikonWarna }}"><i class="bi bi-{{ $item['ikon'] }}"></i></span>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>

@if(isset($ringkasanLayanan))
<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="small">
            <strong>Layanan Hari Ini:</strong>
            @if($ringkasanLayanan['status_kehadiran'] === 'izin')
                <span class="badge text-bg-warning">Izin</span>
            @elseif($ringkasanLayanan['akhir_pekan'] || $ringkasanLayanan['hari_libur'])
                <span class="badge text-bg-secondary">Libur</span>
            @else
                <span class="badge text-bg-success">Hadir</span>
            @endif
            <span class="text-muted mx-1">&middot;</span>Kuota: <strong>{{ $ringkasanLayanan['kuota'] }}</strong>
            <span class="text-muted mx-1">&middot;</span>Terpakai: <strong>{{ $ringkasanLayanan['sudah_dibuka'] }}</strong>
            <span class="text-muted mx-1">&middot;</span>Sisa Kuota: <strong>{{ $ringkasanLayanan['sisa_kuota'] }}</strong>
            @if(!empty($ringkasanLayanan['catatan_pergeseran']))
                <div class="text-warning-emphasis mt-1">
                    <i class="bi bi-clock-history me-1"></i>{{ $ringkasanLayanan['catatan_pergeseran'] }}
                </div>
            @endif
        </div>

        <a href="{{ route('operator.layanan.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-sliders"></i>Pengaturan Layanan
        </a>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-list-task text-primary"></i>
        Pekerjaan yang Perlu Ditindaklanjuti
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Nomor Antrian</th>
                    <th>Mahasiswa</th>
                    <th>Jenis Surat</th>
                    <th>Status</th>
                    <th>Langkah Berikutnya</th>
                </tr>
            </thead>
            <tbody>
                @forelse($prioritas as $item)
                    @php
                        $aksi = match ($item->status) {
                            \App\StatusPengajuan::SudahDiperbaiki =>
                                ['Periksa Revisi', route('operator.pengajuan.show', $item->id)],

                            \App\StatusPengajuan::Diajukan =>
                                ['Periksa Pengajuan', route('operator.pengajuan.show', $item->id)],

                            \App\StatusPengajuan::Diproses =>
                                ['Buat Surat', route('operator.pengajuan.surat.edit', $item->id)],

                            \App\StatusPengajuan::Ditandatangani =>
                                ['Periksa & Cetak', route('operator.surat.pratinjau', $item->id)],

                            \App\StatusPengajuan::SiapDiambil =>
                                ['Tandai Selesai', route('operator.surat.pratinjau', $item->id)],

                            default =>
                                ['Detail', route('operator.pengajuan.show', $item->id)]
                        };
                    @endphp
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $item->labelAntrian() }}</td>
                        <td>{{ $item->mahasiswa?->user?->name ?? '-' }}</td>
                        <td>{{ $item->jenisSurat?->nama ?? '-' }}</td>
                        <td><x-status-badge :status="$item->status" /></td>
                        <td class="text-nowrap">
                            <a href="{{ $aksi[1] }}" class="btn btn-outline-primary btn-sm">{{ $aksi[0] }}</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <i class="bi bi-check2-circle"></i>
                                Tidak ada pekerjaan yang membutuhkan tindakan saat ini.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
