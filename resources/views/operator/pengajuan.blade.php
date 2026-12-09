@extends('layouts.app')
@section('title', 'Antrean Pengajuan')
@section('content')

<div class="mb-3">
    <h1 class="h4 mb-1">Antrean Pengajuan</h1>
    <p class="text-muted small mb-0">
        Daftar pengajuan surat dari mahasiswa
    </p>
</div>

<form method="GET"
      action="{{ route('operator.pengajuan.index') }}"
      class="row g-2 mb-3">

    <div class="col-md-5">
        <input type="text"
               name="cari"
               value="{{ request('cari') }}"
               class="form-control"
               placeholder="Cari kode tiket, nama, atau NIM">
    </div>

    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Semua Status</option>

            @foreach($pilihanStatus as $status)
                <option value="{{ $status->value }}"
                    @selected(request('status') === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-auto d-flex align-items-start gap-2">
        <button type="submit"
                class="btn btn-outline-secondary">
            Filter
        </button>

        <a href="{{ route('operator.pengajuan.index') }}"
           class="btn btn-link">
            Reset
        </a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Kode Tiket</th>
                    <th>Mahasiswa</th>
                    <th>Lokasi</th>
                    <th>Tanggal</th>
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

                        <td class="fw-semibold text-nowrap">
                            {{ $item->kode_tiket }}
                        </td>

                        <td>
                            {{ $item->mahasiswa?->user?->name ?? '-' }}
                            <small class="text-muted d-block">
                                {{ $item->mahasiswa?->nim ?? '-' }}
                            </small>
                        </td>

                        <td>
                            {{ $item->data->firstWhere('key', 'nama_lokasi')?->value ?? '-' }}
                        </td>

                        <td class="text-nowrap">
                            {{ $item->diajukan_at?->format('d-m-Y') ?? '-' }}
                        </td>

                        <td>
                            <x-status-badge :status="$item->status" />
                        </td>

                        <td class="text-end">
                            <a href="{{ route('operator.pengajuan.show', $item->id) }}"
                               class="btn btn-sm btn-outline-primary">
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7"
                            class="text-center text-muted py-4">
                            Tidak ada pengajuan.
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

@endsection
