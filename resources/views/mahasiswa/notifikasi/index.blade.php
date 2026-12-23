@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    @php
        $daftarStatusNotif = \App\Http\Controllers\Mahasiswa\NotifikasiController::daftarStatus();
    @endphp

    <x-page-head title="Notifikasi" subtitle="30 notifikasi terbaru pengajuan Anda.">
        <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </x-page-head>

    <nav class="sigap-notif-filter mb-3" aria-label="Filter status notifikasi">
        <a href="{{ route('mahasiswa.notifikasi.index') }}"
           class="sigap-notif-chip {{ ! $statusAktif ? 'is-active' : '' }}"
           @if (! $statusAktif) aria-current="page" @endif>Semua</a>
        @foreach ($daftarStatusNotif as $s)
            <a href="{{ route('mahasiswa.notifikasi.index', ['status' => $s->value]) }}"
               class="sigap-notif-chip {{ $statusAktif === $s ? 'is-active' : '' }}"
               @if ($statusAktif === $s) aria-current="page" @endif>{{ $s->label() }}</a>
        @endforeach
    </nav>

    <x-panel title="Daftar Notifikasi" icon="bell">
        <div class="list-group list-group-flush">
            @forelse ($notifikasis as $n)
                @php
                    $status = \App\StatusPengajuan::tryFrom($n->status_ke);
                    $batas = $statusAktif
                        ? ($dilihatSebelum[$statusAktif->value] ?? null)
                        : ($dilihatSebelum[$n->status_ke] ?? null);
                    $baru = ! $batas || $n->created_at->gt($batas);
                    $labelAntrianNotif = ($n->pengajuan->nomor_antrian && $n->pengajuan->antrian_tanggal)
                        ? $n->pengajuan->labelAntrian()
                        : ($n->pengajuan->status === \App\StatusPengajuan::Draft ? 'Belum ada (Draft)' : $n->pengajuan->labelAntrian());
                    $tindakan = $status
                        ? \App\Http\Controllers\Mahasiswa\NotifikasiController::labelTindakan($status)
                        : 'Status diperbarui';
                @endphp
                <a href="{{ route('mahasiswa.pengajuan.show', ['pengajuan' => $n->pengajuan_id, 'dari' => 'notifikasi']) }}"
                   class="list-group-item list-group-item-action sigap-notif-row {{ $baru ? 'is-unread' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div class="min-w-0">
                            <div class="fw-semibold sigap-notif-row-title">
                                {{ $n->pengajuan->jenisSurat->nama ?? '-' }}
                            </div>
                            <div class="small text-muted mt-1">
                                Nomor Antrian: {{ $labelAntrianNotif }}
                            </div>
                            <div class="small mt-1">
                                Status berubah menjadi
                                <span class="badge text-bg-{{ $status?->badge() ?? 'secondary' }}">{{ $status?->label() ?? $n->status_ke }}</span>
                                &middot; {{ $tindakan }}
                            </div>
                            @if ($n->catatan)
                                <div class="small text-muted mt-1 sigap-notif-catatan">{{ $n->catatan }}</div>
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
                <x-empty-state icon="bell-slash" title="Belum ada notifikasi">
                    {{ $statusAktif ? 'Belum ada notifikasi dengan status ini.' : 'Kabar pengajuan Anda akan muncul di sini.' }}
                </x-empty-state>
            @endforelse
        </div>
    </x-panel>
@endsection
