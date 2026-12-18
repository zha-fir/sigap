@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <h1 class="h4 mb-0">Notifikasi @if ($statusAktif)<span class="text-muted fw-normal">&middot; {{ $statusAktif->label() }}</span>@endif</h1>
        <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    <div class="card">
        <div class="list-group list-group-flush">
            @forelse ($notifikasis as $n)
                @php
                    $status = \App\StatusPengajuan::tryFrom($n->status_ke);
                    $baru = ! $semuaDilihat && (! $dilihat || $n->created_at->gt($dilihat));
                @endphp
                <a href="{{ route('mahasiswa.pengajuan.show', ['pengajuan' => $n->pengajuan_id, 'dari' => 'notifikasi']) }}"
                   class="list-group-item list-group-item-action {{ $baru ? 'bg-light' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <div class="fw-semibold">
                                @php
                                    $labelAntrianNotif = ($n->pengajuan->nomor_antrian && $n->pengajuan->antrian_tanggal)
                                        ? $n->pengajuan->labelAntrian()
                                        : ($n->pengajuan->status === \App\StatusPengajuan::Draft ? 'Belum ada (Draft)' : $n->pengajuan->labelAntrian());
                                @endphp
                                Nomor Antrian: {{ $labelAntrianNotif }}
                                <span class="text-muted fw-normal">&middot; {{ $n->pengajuan->jenisSurat->nama ?? '-' }}</span>
                            </div>
                            <div class="small">
                                Status berubah menjadi
                                <span class="badge text-bg-{{ $status?->badge() ?? 'secondary' }}">{{ $status?->label() ?? $n->status_ke }}</span>
                            </div>
                            @if ($n->catatan)
                                <div class="small text-muted mt-1">{{ $n->catatan }}</div>
                            @endif
                        </div>
                        <div class="text-end small text-muted flex-shrink-0">
                            {{ $n->created_at->translatedFormat('d M Y, H:i') }}
                            @if ($baru)
                                <div><span class="badge text-bg-danger">Baru</span></div>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <div class="list-group-item text-center text-muted py-4">Belum ada notifikasi.</div>
            @endforelse
        </div>
    </div>
@endsection