@extends('layouts.app')

@section('title', 'Pemeriksaan Surat')

@section('content')

<div class="mb-3">
    <h1 class="h4 mb-1">Pemeriksaan Surat</h1>
    <p class="text-muted small mb-0">
        Periksa surat hasil tanda tangan Kajur sebelum diteruskan kepada mahasiswa.
    </p>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">

    <a href="{{ route('operator.surat.index') }}"
       class="btn btn-sm {{ request('status') ? 'btn-outline-secondary' : 'btn-primary' }}">
        Semua
    </a>

    <a href="{{ route('operator.surat.index', ['status' => \App\StatusPengajuan::Ditandatangani->value]) }}"
       class="btn btn-sm {{ request('status') === \App\StatusPengajuan::Ditandatangani->value ? 'btn-primary' : 'btn-outline-secondary' }}">
        Perlu Diperiksa
    </a>

    <a href="{{ route('operator.surat.index', ['status' => \App\StatusPengajuan::SiapDiambil->value]) }}"
       class="btn btn-sm {{ request('status') === \App\StatusPengajuan::SiapDiambil->value ? 'btn-primary' : 'btn-outline-secondary' }}">
        Sudah Diteruskan
    </a>

</div>

<div class="card">

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Nomor Surat</th>
                    <th>Mahasiswa</th>
                    <th>Jenis Surat</th>
                    <th>Tanggal TTD</th>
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

                        <td>
                            {{ $item->surat?->nomor_surat ?? '-' }}
                        </td>

                        <td>
                            {{ $item->mahasiswa?->user?->name ?? '-' }}
                        </td>

                        <td>
                            {{ $item->jenisSurat?->nama ?? '-' }}
                        </td>

                        <td class="text-nowrap">
                            {{ $item->surat?->ditandatangani_at?->format('d-m-Y') ?? '-' }}
                        </td>

                        <td>
                            @if($item->status === \App\StatusPengajuan::SiapDiambil)
                                <span class="badge text-bg-success">
                                    Tersedia untuk Mahasiswa
                                </span>
                            @else
                                <x-status-badge :status="$item->status" />
                            @endif
                        </td>

                        <td class="text-end">
                            <a href="{{ route('operator.surat.pratinjau', $item->id) }}"
                               class="btn btn-sm btn-outline-primary">
                                Periksa Surat
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7" class="text-muted text-center py-4">
                            Tidak ada surat pada kategori ini.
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
