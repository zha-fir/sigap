@extends('layouts.app')

@section('title', 'Buat Surat')

@section('content')

<div class="mb-3">
    <h1 class="h4 mb-1">Buat Surat</h1>
    <p class="text-muted small mb-0">
        Pengajuan yang sudah diterima Operator
    </p>
</div>

@if(isset($pengajuans))

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Nomor Antrian</th>
                        <th>Mahasiswa</th>
                        <th>Jenis Surat</th>
                        <th>Template</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($pengajuans as $item)
                        <tr>
                            <td>
                                {{ $pengajuans->firstItem() + $loop->index }}
                            </td>

                            <td class="fw-semibold text-nowrap">
                                @if($item->nomor_antrian)
                                    #{{ $item->nomor_antrian }}
                                    @if($item->antrian_tanggal)
                                        <small class="text-muted fw-normal">({{ $item->antrian_tanggal->format('d-m-Y') }})</small>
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
                                @if($item->templateSurat?->is_active)
                                    <span class="badge text-bg-success">
                                        Tersedia
                                    </span>
                                @else
                                    <span class="badge text-bg-secondary">
                                        Belum Tersedia
                                    </span>
                                @endif
                            </td>

                            <td class="text-end">
                                @if(Route::has('operator.pengajuan.surat.edit'))
                                    <a href="{{ route('operator.pengajuan.surat.edit', $item->id) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        Buat Surat
                                    </a>
                                @else
                                    <span class="text-muted small">
                                        Belum tersedia
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6"
                                class="text-center text-muted py-4">
                                Belum ada pengajuan yang dapat dibuatkan surat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $pengajuans->links('pagination::bootstrap-5') }}
    </div>

@else

    <div class="alert alert-info">
        Fitur pembuatan surat sedang disiapkan dan menunggu
        integrasi template surat dari Admin.
    </div>

@endif

@endsection
