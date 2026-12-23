@extends('layouts.app')

@section('title', 'Dashboard Operator')

@section('content')

<x-page-head title="Dashboard Operator" subtitle="Ringkasan pekerjaan layanan surat jurusan." />

<x-welcome-card />

@if($errors->any())
    <div class="alert alert-danger">
        {{ $errors->first() }}
    </div>
@endif

{{-- Pekerjaan yang perlu ditindaklanjuti lebih dulu --}}
<x-panel title="Pekerjaan yang Perlu Ditindaklanjuti" icon="list-task" class="mb-4">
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
                            <x-empty-state icon="check2-circle">
                                Tidak ada pekerjaan yang membutuhkan tindakan saat ini.
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-panel>

@if(isset($ringkasanLayanan))
<x-panel title="Layanan Hari Ini" icon="calendar-check" class="mb-4">
    <x-slot:actions>
        <a href="{{ route('operator.layanan.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-sliders"></i>Pengaturan Layanan
        </a>
    </x-slot:actions>

    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="sigap-service-summary">
            @if($ringkasanLayanan['status_kehadiran'] === 'izin')
                <span class="badge text-bg-warning">Izin</span>
            @elseif($ringkasanLayanan['akhir_pekan'] || $ringkasanLayanan['hari_libur'])
                <span class="badge text-bg-secondary">Libur</span>
            @else
                <span class="badge text-bg-success">Hadir</span>
            @endif
            <span>Kuota: <strong>{{ $ringkasanLayanan['kuota'] }}</strong></span>
            <span class="text-muted">&middot;</span>
            <span>Terpakai: <strong>{{ $ringkasanLayanan['sudah_dibuka'] }}</strong></span>
            <span class="text-muted">&middot;</span>
            <span>Sisa Kuota: <strong>{{ $ringkasanLayanan['sisa_kuota'] }}</strong></span>
        </div>

        @if(!empty($ringkasanLayanan['catatan_pergeseran']))
            <div class="small text-warning-emphasis w-100">
                <i class="bi bi-clock-history me-1"></i>{{ $ringkasanLayanan['catatan_pergeseran'] }}
            </div>
        @endif
    </div>
</x-panel>
@endif

<div class="row row-cols-2 row-cols-xl-4 g-3 mb-4">
    @foreach($statistik as $item)
        @php
            $tone = match ($item['warna']) {
                'warning' => 'amber',
                'success' => 'green',
                'danger' => 'red',
                default => 'sky',
            };
        @endphp
        <div class="col">
            <x-stat-card :label="$item['nama']" :value="$item['jumlah']" :icon="$item['ikon']"
                :tone="$tone" :href="$item['url']" />
        </div>
    @endforeach
</div>

@endsection
