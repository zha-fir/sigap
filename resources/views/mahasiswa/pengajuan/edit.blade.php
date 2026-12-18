@extends('layouts.app')

@section('title', 'Edit Pengajuan')

@section('content')
    @php
        $asal = in_array(request('dari'), ['dashboard', 'notifikasi'], true) ? request('dari') : null;
        $modeRevisi = $pengajuan->status === \App\StatusPengajuan::PerluRevisi;
        $labelAntrian = ($pengajuan->nomor_antrian && $pengajuan->antrian_tanggal)
            ? $pengajuan->labelAntrian()
            : ($pengajuan->status === \App\StatusPengajuan::Draft ? 'Belum ada (Draft)' : $pengajuan->labelAntrian());

        $fieldRevisi = $modeRevisi
            ? $pengajuan->data
                ->where('perlu_revisi', true)
                ->reject(function ($d) use ($template) {
                    $key = strtolower((string) ($d->key ?? ''));
                    $label = strtolower((string) ($template->fields->firstWhere('key', $d->key)?->label ?? ''));

                    return in_array($key, ['kepada', 'ditujukan_kepada'], true)
                        || str_contains($label, 'ditujukan kepada');
                })
                ->map(fn ($d) => $template->fields->firstWhere('key', $d->key)?->label ?? ucwords(str_replace('_', ' ', $d->key)))
                ->values()
            : collect();
    @endphp

    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h1 class="h4 mb-1">{{ $modeRevisi ? 'Perbaiki Pengajuan' : 'Edit Pengajuan' }}</h1>
            <div class="text-muted">
                Nomor Antrian: <strong>{{ $labelAntrian }}</strong> &middot; {{ $template->jenisSurat->nama ?? $template->nama }}
            </div>
        </div>
        <a href="{{ route('mahasiswa.pengajuan.show', ['pengajuan' => $pengajuan, 'dari' => $asal]) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    @if ($modeRevisi && ($pengajuan->catatan_revisi || $fieldRevisi->isNotEmpty()))
        <div class="alert alert-warning border-warning">
            @if ($pengajuan->catatan_revisi)
                <div class="mb-2">
                    <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Catatan revisi dari operator:</strong><br>
                    {{ $pengajuan->catatan_revisi }}
                </div>
            @endif
            @if ($fieldRevisi->isNotEmpty())
                <div class="small">
                    <strong>Bagian yang ditandai perlu diperbaiki:</strong>
                    @foreach ($fieldRevisi as $namaField)
                        <span class="badge text-bg-warning border border-warning-subtle ms-1">{{ $namaField }}</span>
                    @endforeach
                    <div class="text-warning-emphasis mt-1">
                        Perbaiki kolom yang diberi warna kuning di bawah ini, lalu tekan <strong>Kirim Ulang Revisi</strong>.
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if (isset($infoLayanan))
        @include('mahasiswa.partials.info-layanan', [
            'infoLayanan' => $infoLayanan,
            'compact' => true,
            'tampilkanEstimasi' => true,
            'modeRevisi' => $modeRevisi,
        ])
    @endif

    @include('mahasiswa.partials.form-pengajuan', [
        'action' => route('mahasiswa.pengajuan.update', ['pengajuan' => $pengajuan, 'dari' => $asal]),
        'method' => 'PUT',
    ])
@endsection