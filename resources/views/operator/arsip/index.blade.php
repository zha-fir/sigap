@extends('layouts.app')

@section('title', 'Arsip Surat')

@section('content')

<div class="mb-3">
    <h1 class="h4 mb-1">Arsip Surat</h1>
    <p class="text-muted small mb-0">
        Arsip surat resmi yang telah selesai dan diterima mahasiswa.
        Kategori surat mengikuti data Jenis Surat dari Admin.
    </p>
</div>

<form method="GET"
      action="{{ route('operator.arsip.index') }}"
      class="row g-2 align-items-end mb-3">

    <div class="col-md-4">
        <label for="jenis_surat_id"
               class="form-label small fw-semibold">
            Jenis Surat
        </label>

        <select name="jenis_surat_id"
                id="jenis_surat_id"
                class="form-select">

            <option value="">
                Semua Jenis Surat
            </option>

            @foreach($jenisSurats as $jenis)
                <option value="{{ $jenis->id }}"
                    @selected((string)$jenisSuratId === (string)$jenis->id)>

                    {{ $jenis->kode }} - {{ $jenis->nama }}
                    ({{ $jenis->jumlah_arsip }})

                    @if(!$jenis->is_active)
                        - Nonaktif
                    @endif

                </option>
            @endforeach

        </select>
    </div>

    <div class="col-md-5">
        <label for="cari"
               class="form-label small fw-semibold">
            Pencarian
        </label>

        <input type="text"
               name="cari"
               id="cari"
               value="{{ $cari }}"
               class="form-control"
               placeholder="Nomor surat, nama, NIM, atau jenis surat">
    </div>

    <div class="col-md-3">
        <div class="d-flex gap-2">

            <button type="submit"
                    class="btn btn-primary">
                <i class="bi bi-search me-1"></i>
                Cari
            </button>

            <a href="{{ route('operator.arsip.index') }}"
               class="btn btn-outline-secondary">
                Reset
            </a>

        </div>
    </div>

</form>

<div class="card border-0 shadow-sm">

    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">

        <span class="fw-semibold">
            Daftar Arsip Surat
        </span>

        <span class="badge text-bg-secondary">
            {{ $pengajuans->total() }} Surat
        </span>

    </div>

    <div class="table-responsive">

        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Nomor Surat</th>
                    <th>Kategori / Jenis Surat</th>
                    <th>Mahasiswa</th>
                    <th>Tanggal Selesai</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>

            <tbody>

                @forelse($pengajuans as $item)

                    <tr>

                        <td>
                            {{ $pengajuans->firstItem() + $loop->index }}
                        </td>

                        <td class="text-nowrap fw-semibold">
                            {{ $item->surat?->nomor_surat ?? '-' }}
                        </td>

                        <td>

                            <div class="d-flex align-items-start gap-2">

                                @if($item->jenisSurat)
                                    <span class="badge text-bg-light border text-dark">
                                        {{ $item->jenisSurat->kode }}
                                    </span>
                                @endif

                                <div>
                                    <div class="fw-semibold">
                                        {{ $item->jenisSurat?->nama ?? '-' }}
                                    </div>

                                    @if($item->jenisSurat?->deskripsi)
                                        <small class="text-muted">
                                            {{ $item->jenisSurat->deskripsi }}
                                        </small>
                                    @endif
                                </div>

                            </div>

                        </td>

                        <td>
                            {{ $item->mahasiswa?->user?->name ?? '-' }}

                            <small class="d-block text-muted">
                                {{ $item->mahasiswa?->nim ?? '-' }}
                            </small>
                        </td>

                        <td class="text-nowrap">
                            {{ $item->riwayats->last()?->created_at?->format('d-m-Y') ?? '-' }}
                        </td>

                        <td>
                            <span class="badge text-bg-dark">
                                Selesai
                            </span>
                        </td>

                        <td class="text-end">

                            @if(\Illuminate\Support\Facades\Route::has('operator.surat.pratinjau'))

                                <a href="{{ route('operator.surat.pratinjau', $item->id) }}"
                                   class="btn btn-sm btn-outline-primary text-nowrap">

                                    <i class="bi bi-file-earmark-text me-1"></i>
                                    Lihat Surat

                                </a>

                            @else

                                <a href="{{ route('operator.pengajuan.show', $item->id) }}"
                                   class="btn btn-sm btn-outline-primary text-nowrap">

                                    <i class="bi bi-eye me-1"></i>
                                    Detail

                                </a>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7"
                            class="text-center text-muted py-5">

                            <i class="bi bi-archive fs-3 d-block mb-2"></i>

                            Belum ada surat selesai
                            pada jenis surat yang dipilih.

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

@if($pengajuans->hasPages())
    <div class="mt-3">
        {{ $pengajuans->links('pagination::bootstrap-5') }}
    </div>
@endif

@endsection
