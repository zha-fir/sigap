@extends('layouts.app')

@section('title', 'Pemeriksaan Surat')

@section('content')

<div class="mb-3">
    <h1 class="h4 mb-1">Pemeriksaan &amp; Penyerahan Surat</h1>
    <p class="text-muted small mb-0">
        Surat yang sudah ditandatangani Kajur dan siap diserahkan.
    </p>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">

    <a href="{{ route('operator.surat.index') }}"
       class="btn btn-sm {{ request('status') ? 'btn-outline-secondary' : 'btn-primary' }}">
        Semua
    </a>

    <a href="{{ route('operator.surat.index', ['status' => \App\StatusPengajuan::Ditandatangani->value]) }}"
       class="btn btn-sm {{ request('status') === \App\StatusPengajuan::Ditandatangani->value ? 'btn-primary' : 'btn-outline-secondary' }}">
        Perlu Diperiksa &amp; Dicetak
    </a>

    <a href="{{ route('operator.surat.index', ['status' => \App\StatusPengajuan::SiapDiambil->value]) }}"
       class="btn btn-sm {{ request('status') === \App\StatusPengajuan::SiapDiambil->value ? 'btn-primary' : 'btn-outline-secondary' }}">
        Siap Diambil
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

                        <td class="fw-semibold text-nowrap">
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
                            <x-status-badge :status="$item->status" />
                        </td>

                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                <a href="{{ route('operator.surat.pratinjau', $item->id) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Periksa Surat
                                </a>

                                @if(in_array($item->surat?->status_ttd, ['sudah', 'ditandatangani'], true))
                                    <a href="{{ route('operator.surat.cetak', $item->id) }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-printer me-1"></i>Cetak
                                    </a>
                                @endif

                                @if($item->status === \App\StatusPengajuan::Ditandatangani)
                                    <form method="POST"
                                          action="{{ route('operator.surat.siap-diambil', $item->id) }}"
                                          class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            Siap Diambil
                                        </button>
                                    </form>
                                @elseif($item->status === \App\StatusPengajuan::SiapDiambil)
                                    <form method="POST"
                                          action="{{ route('operator.surat.selesai', $item->id) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Konfirmasi bahwa surat fisik sudah diambil oleh mahasiswa?')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">
                                            Tandai Selesai
                                        </button>
                                    </form>
                                @endif
                            </div>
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
