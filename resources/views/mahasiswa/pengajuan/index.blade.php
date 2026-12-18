@extends('layouts.app')

@section('title', 'Daftar Pengajuan')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Daftar Pengajuan</h1>
        @if (Route::has('mahasiswa.pengajuan.create'))
            @if ($infoLayanan['bisa_ajukan_baru'] ?? false)
                <a href="{{ route('mahasiswa.pengajuan.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Ajukan Surat Baru
                </a>
            @else
                <button type="button"
                        class="btn btn-secondary"
                        disabled
                        title="Sisa kuota layanan hari ini 0. Pengajuan surat baru dikunci sementara.">
                    <i class="bi bi-lock me-1"></i>Ajukan Surat Baru (Kuota Habis)
                </button>
            @endif
        @endif
    </div>

    @if (isset($infoLayanan))
        @include('mahasiswa.partials.info-layanan', [
            'infoLayanan' => $infoLayanan,
            'compact' => true,
        ])
    @endif

    <form method="GET" action="{{ route('mahasiswa.pengajuan.index') }}" class="row g-2 mb-3">
        <div class="col-auto">
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="">Semua status</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected($statusAktif === $s)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        @if ($statusAktif)
            <div class="col-auto">
                <a href="{{ route('mahasiswa.pengajuan.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        @endif
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Antrian</th>
                        <th>Jenis Surat</th>
                        <th>Nama Lokasi</th>
                        <th>Tanggal Diajukan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengajuans as $p)
                        @php
                            $jumlahFieldRevisi = $p->status === \App\StatusPengajuan::PerluRevisi
                                ? $p->data->where('perlu_revisi', true)
                                    ->reject(fn ($d) => in_array(strtolower((string) $d->key), ['kepada', 'ditujukan_kepada'], true))
                                    ->count()
                                : 0;
                        @endphp
                        <tr>
                            <td class="fw-semibold">
                                @if ($p->nomor_antrian && $p->antrian_tanggal)
                                    {{ $p->labelAntrian() }}
                                @elseif ($p->status === \App\StatusPengajuan::Draft)
                                    <span class="text-muted fw-normal">Belum ada (Draft)</span>
                                @else
                                    {{ $p->labelAntrian() }}
                                @endif
                            </td>
                            <td>{{ $p->jenisSurat->nama ?? '-' }}</td>
                            <td>{{ $p->dataArray()['nama_lokasi'] ?? '-' }}</td>
                            <td>{{ $p->diajukan_at?->translatedFormat('d F Y') ?? '-' }}</td>
                            <td>
                                <x-status-badge :status="$p->status" />
                                @if ($jumlahFieldRevisi > 0)
                                    <div class="small text-warning-emphasis mt-1">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $jumlahFieldRevisi }} bagian perlu direvisi
                                    </div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if ($p->status === \App\StatusPengajuan::PerluRevisi && Route::has('mahasiswa.pengajuan.edit'))
                                    <a href="{{ route('mahasiswa.pengajuan.edit', $p) }}"
                                       class="btn btn-sm btn-warning py-0 px-2 me-1">Perbaiki</a>
                                @endif
                                <a href="{{ route('mahasiswa.pengajuan.show', $p) }}"
                                   class="btn btn-sm btn-outline-primary py-0 px-2">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $pengajuans->links('pagination::bootstrap-5') }}
    </div>
@endsection