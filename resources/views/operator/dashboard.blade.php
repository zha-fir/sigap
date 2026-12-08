@extends('layouts.app')

@section('title', 'Dashboard Operator')

@section('content')

<div class="mb-3">
    <h1 class="h4 mb-1">Dashboard Operator</h1>
    <p class="text-muted small mb-0">
        Ringkasan pekerjaan layanan surat jurusan
    </p>
</div>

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

<div class="card">

    <div class="card-header bg-white fw-semibold">
        Pekerjaan yang Perlu Ditindaklanjuti
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">
                <tr>
                    <th>Kode Tiket</th>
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
                            \App\StatusPengajuan::Diajukan =>
                                ['Periksa Pengajuan', route('operator.pengajuan.show', $item->id)],

                            \App\StatusPengajuan::Diproses =>
                                ['Buat Surat', route('operator.pengajuan.surat.edit', $item->id)],

                            \App\StatusPengajuan::Ditandatangani =>
                                ['Periksa TTD', route('operator.surat.pratinjau', $item->id)],

                            \App\StatusPengajuan::SiapDiambil =>
                                ['Konfirmasi Penerimaan', route('operator.surat.pratinjau', $item->id)],

                            default =>
                                ['Detail', route('operator.pengajuan.show', $item->id)]
                        };
                    @endphp

                    <tr>

                        <td class="text-nowrap">
                            {{ $item->kode_tiket }}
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
