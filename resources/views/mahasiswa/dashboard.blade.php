@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
    <x-page-head title="Dashboard Mahasiswa" subtitle="Pantau pengajuan surat dan status layanan Anda.">
        @if (Route::has('mahasiswa.pengajuan.create'))
            @if ($infoLayanan['bisa_ajukan_baru'] ?? false)
                <a href="{{ route('mahasiswa.pengajuan.create', ['dari' => 'dashboard']) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i>Ajukan Surat Baru
                </a>
            @else
                <button type="button"
                        class="btn btn-secondary"
                        disabled
                        title="Sisa kuota layanan hari ini 0. Pengajuan surat baru dikunci sementara.">
                    <i class="bi bi-lock"></i>Ajukan Surat Baru (Kuota Habis)
                </button>
            @endif
        @endif
    </x-page-head>

    <x-welcome-card />

    {{-- Perlu tindakan lebih dulu --}}
    @php
        $statusPerhatian = [
            \App\StatusPengajuan::PerluRevisi,
            \App\StatusPengajuan::SiapDiambil,
        ];
        $daftarPerhatian = collect($ringkasan)->filter(
            fn ($r) => in_array($r['status'], $statusPerhatian, true) && $r['total'] > 0
        );
    @endphp

    @if ($daftarPerhatian->isNotEmpty())
        <x-attention-panel tone="warning" icon="exclamation-triangle-fill" title="Perlu tindakan Anda" class="mb-4">
            <ul class="sigap-attention-list">
                @foreach ($daftarPerhatian as $r)
                    <li>
                        <span>
                            <strong>{{ $r['total'] }}</strong> pengajuan {{ \Illuminate\Support\Str::lower($r['status']->label()) }}.
                        </span>
                        <a href="{{ Route::has('mahasiswa.pengajuan.index') ? route('mahasiswa.pengajuan.index', ['status' => $r['status']->value]) : '#' }}"
                           class="btn btn-sm btn-warning flex-shrink-0">
                            Lihat
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-attention-panel>
    @else
        <x-attention-panel tone="success" icon="check-circle" class="mb-4">
            Tidak ada pengajuan yang perlu ditindaklanjuti saat ini.
        </x-attention-panel>
    @endif

    @if (isset($infoLayanan))
        @include('mahasiswa.partials.info-layanan', ['infoLayanan' => $infoLayanan])
    @endif

    <h2 class="section-title">Ringkasan Aktivitas</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
        <div class="col">
            <x-stat-card label="Total Pengajuan" :value="$totalPengajuan" icon="folder2-open" tone="sky" />
        </div>
        @foreach ($ringkasan as $r)
            @php
                $ikonKartu = match ($r['status']) {
                    \App\StatusPengajuan::Diajukan => ['send', 'sky'],
                    \App\StatusPengajuan::PerluRevisi => ['exclamation-triangle', 'amber'],
                    \App\StatusPengajuan::SudahDiperbaiki => ['arrow-repeat', 'sky'],
                    \App\StatusPengajuan::SiapDiambil => ['check2-circle', 'green'],
                    default => ['file-earmark-text', 'sky'],
                };
            @endphp
            <div class="col">
                <x-stat-card :label="$r['status']->label()" :value="$r['total']"
                    :icon="$ikonKartu[0]" :tone="$ikonKartu[1]"
                    :href="Route::has('mahasiswa.pengajuan.index') ? route('mahasiswa.pengajuan.index', ['status' => $r['status']->value]) : '#'"
                    :title="$r['status']->label()" />
            </div>
        @endforeach
    </div>

    <x-panel title="Pengajuan Terbaru" icon="clock-history">
        <x-slot:actions>
            <a href="{{ route('mahasiswa.pengajuan.index') }}" class="small text-decoration-none fw-semibold">
                Lihat semua <i class="bi bi-arrow-right"></i>
            </a>
        </x-slot:actions>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Nomor Antrian</th>
                        <th>Jenis Surat</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($terbaru as $p)
                        @php
                            $jumlahFieldRevisi = $p->status === \App\StatusPengajuan::PerluRevisi
                                ? $p->data->where('perlu_revisi', true)
                                    ->reject(fn ($d) => in_array(strtolower((string) $d->key), ['kepada', 'ditujukan_kepada'], true))
                                    ->count()
                                : 0;
                        @endphp
                        <tr>
                            <td class="fw-semibold text-nowrap">
                                @if ($p->nomor_antrian && $p->antrian_tanggal)
                                    {{ $p->labelAntrian() }}
                                @elseif ($p->status === \App\StatusPengajuan::Draft)
                                    <span class="text-muted fw-normal">Belum ada (Draft)</span>
                                @else
                                    {{ $p->labelAntrian() }}
                                @endif
                            </td>
                            <td>{{ $p->jenisSurat->nama ?? '-' }}</td>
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
                                    <a href="{{ route('mahasiswa.pengajuan.edit', ['pengajuan' => $p, 'dari' => 'dashboard']) }}"
                                       class="btn btn-sm btn-warning me-1">Perbaiki</a>
                                @endif
                                <a href="{{ route('mahasiswa.pengajuan.show', ['pengajuan' => $p, 'dari' => 'dashboard']) }}"
                                   class="btn btn-sm btn-outline-primary">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <x-empty-state icon="inbox">Belum ada pengajuan.</x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-panel>
@endsection
