@extends('layouts.app')

@section('title', 'Dashboard Operator')

@section('content')

<div class="mb-3">
    <h1 class="h4 mb-1">Dashboard Operator</h1>
    <p class="text-muted small mb-0">
        Ringkasan pekerjaan layanan surat jurusan
    </p>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        {{ $errors->first() }}
    </div>
@endif

<div class="row g-3 mb-4">

    @foreach($statistik as $item)
        <div class="col-6 col-xl-3">

            <a href="{{ $item['url'] }}"
               class="text-decoration-none text-body">

                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-3">

                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <span class="small text-muted">
                                {{ $item['nama'] }}
                            </span>

                            <i class="bi bi-{{ $item['ikon'] }} text-{{ $item['warna'] }}"></i>
                        </div>

                        <h4 class="mt-2 mb-0 fw-semibold">
                            {{ $item['jumlah'] }}
                        </h4>

                    </div>
                </div>

            </a>

        </div>
    @endforeach

</div>

@if(isset($ringkasanLayanan))
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="small">
            <strong>Layanan Hari Ini:</strong>
            @if($ringkasanLayanan['status_kehadiran'] === 'izin')
                <span class="badge text-bg-warning">Izin</span>
            @elseif($ringkasanLayanan['akhir_pekan'] || $ringkasanLayanan['hari_libur'])
                <span class="badge text-bg-secondary">Libur</span>
            @else
                <span class="badge text-bg-success">Hadir</span>
            @endif
            · Kuota: <strong>{{ $ringkasanLayanan['kuota'] }}</strong>
            · Dibuka: <strong>{{ $ringkasanLayanan['sudah_dibuka'] }}</strong>
            · Sisa: <strong>{{ $ringkasanLayanan['sisa_kuota'] }}</strong>
            · Menunggu: <strong>{{ $ringkasanLayanan['menunggu_dibuka'] }}</strong>
            @if(!empty($ringkasanLayanan['catatan_pergeseran']))
                <div class="text-warning-emphasis mt-1">
                    <i class="bi bi-clock-history me-1"></i>{{ $ringkasanLayanan['catatan_pergeseran'] }}
                </div>
            @endif
        </div>

        <a href="{{ route('operator.layanan.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-sliders me-1"></i>Pengaturan Layanan
        </a>
    </div>
</div>
@endif

<div class="card">

    <div class="card-header bg-white fw-semibold">
        Pekerjaan yang Perlu Ditindaklanjuti
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">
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

                        <td class="text-nowrap">
                            @if($item->nomor_antrian)
                                #{{ $item->nomor_antrian }}
                                @if($item->antrian_tanggal)
                                    <small class="text-muted">({{ $item->antrian_tanggal->format('d-m-Y') }})</small>
                                @endif
                            @else
                                {{ $item->kode_tiket }}
                            @endif
                        </td>

                        <td>
                            {{ $item->mahasiswa?->user?->name ?? '-' }}
                        </td>

                        <td>
                            {{ $item->jenisSurat?->nama ?? '-' }}
                        </td>

                        <td>
                            <x-status-badge :status="$item->status" />
                        </td>

                        <td>
                            <a href="{{ $aksi[1] }}"
                               class="btn btn-outline-primary btn-sm">
                                {{ $aksi[0] }}
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5"
                            class="text-muted text-center py-4">
                            Tidak ada pekerjaan yang membutuhkan tindakan saat ini.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>
    </div>

</div>

@endsection
