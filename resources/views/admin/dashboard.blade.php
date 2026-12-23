@extends('layouts.app')

@section('title', 'Dashboard Super Admin')

@section('content')
    <x-page-head title="Dashboard Super Admin" subtitle="Ringkasan pengguna, pengajuan, dan konfigurasi sistem SIGAP." />

    <x-welcome-card />

    {{-- 1. Perlu perhatian --}}
    @if (count($peringatan) > 0)
        <x-attention-panel tone="warning" icon="exclamation-triangle-fill"
            :title="'Perlu perhatian (' . count($peringatan) . ')'" class="mb-4">
            <ul class="sigap-attention-list">
                @foreach ($peringatan as $item)
                    <li>
                        <span>{{ $item['pesan'] }}</span>
                        @if ($item['url'])
                            <a href="{{ $item['url'] }}" class="btn btn-sm btn-outline-secondary flex-shrink-0">
                                {{ $item['tombol'] }}
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-attention-panel>
    @else
        <x-attention-panel tone="success" icon="check-circle" class="mb-4">
            Semua berjalan normal, tidak ada yang perlu ditindaklanjuti.
        </x-attention-panel>
    @endif

    {{-- 2. Kartu ringkasan --}}
    <div class="row row-cols-2 row-cols-xl-4 g-3 mb-4">
        <div class="col">
            <x-stat-card label="Total pengguna" :value="$totalUser" icon="people" tone="sky"
                :hint="$userAktif . ' aktif, ' . ($totalUser - $userAktif) . ' nonaktif'" />
        </div>
        <div class="col">
            <x-stat-card label="Total pengajuan" :value="$totalPengajuan" icon="envelope-paper" tone="sky"
                :hint="$pengajuanBulanIni . ' dibuat bulan ini'" />
        </div>
        <div class="col">
            <x-stat-card label="Pengajuan berjalan" :value="$pengajuanBerjalan" icon="hourglass-split" tone="amber"
                hint="belum selesai atau ditolak" />
        </div>
        <div class="col">
            <x-stat-card label="Template aktif" :value="$templateAktif" icon="file-earmark-text" tone="green"
                :hint="'dari ' . $totalTemplate . ' template'" />
        </div>
    </div>

    <div class="row g-3 mb-4">
        {{-- 3. Pengguna per role --}}
        <div class="col-lg-5">
            <x-panel title="Pengguna per role" icon="people" class="h-100">
                <div class="card-body">
                    @foreach (\App\RoleUser::cases() as $role)
                        @php
                            $jumlah = $perRole[$role->value] ?? 0;
                            $persen = $totalUser > 0 ? round($jumlah / $totalUser * 100) : 0;
                        @endphp
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>{{ $role->label() }}</span>
                                <span class="fw-semibold">{{ $jumlah }} <span class="text-muted fw-normal">({{ $persen }}%)</span></span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar" style="width: {{ $persen }}%"></div>
                            </div>
                        </div>
                    @endforeach
                    <a href="{{ route('admin.users.index') }}" class="small text-decoration-none fw-semibold">
                        Kelola pengguna <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </x-panel>
        </div>

        {{-- 4. Pengajuan per status --}}
        <div class="col-lg-7">
            <x-panel title="Pengajuan per status" icon="clipboard-data" class="h-100">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <tbody>
                            @foreach (\App\StatusPengajuan::cases() as $status)
                                <tr>
                                    <td><x-status-badge :status="$status" /></td>
                                    <td class="text-end fw-semibold">{{ $perStatus[$status->value] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>
    </div>

    <div class="row g-3 mb-4">
        {{-- 5. Tren 6 bulan --}}
        <div class="col-lg-5">
            <x-panel title="Pengajuan 6 bulan terakhir" icon="graph-up" class="h-100">
                <div class="card-body">
                    @foreach ($tren as $bulan)
                        <div class="d-flex align-items-center mb-2 gap-2">
                            <div class="small text-muted" style="width: 80px;">{{ $bulan['label'] }}</div>
                            <div class="progress flex-grow-1" style="height: 12px;">
                                <div class="progress-bar" style="width: {{ $trenMaks > 0 ? $bulan['total'] / $trenMaks * 100 : 0 }}%"></div>
                            </div>
                            <div class="text-end small fw-semibold" style="width: 30px;">{{ $bulan['total'] }}</div>
                        </div>
                    @endforeach
                </div>
            </x-panel>
        </div>

        {{-- 6. Pengajuan terbaru --}}
        <div class="col-lg-7">
            <x-panel title="Pengajuan terbaru" icon="clock-history" class="h-100">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Nomor Antrian</th>
                                <th>Pengaju</th>
                                <th>Template</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($terbaru as $pengajuan)
                                <tr>
                                    <td class="fw-semibold text-nowrap">{{ $pengajuan->labelAntrian() }}</td>
                                    <td>{{ $pengajuan->mahasiswa->user->name }}</td>
                                    <td class="small">{{ $pengajuan->templateSurat->nama }}</td>
                                    <td><x-status-badge :status="$pengajuan->status" /></td>
                                    <td class="small text-muted text-nowrap">{{ $pengajuan->created_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <x-empty-state icon="inbox">Belum ada pengajuan.</x-empty-state>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </div>
    </div>

    <div class="row g-3">
        {{-- 7. Pintasan --}}
        <div class="col-lg-7">
            <x-panel title="Pintasan" icon="lightning-charge" class="h-100">
                <div class="card-body d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.users.create') }}" class="btn btn-outline-primary">
                        <i class="bi bi-person-plus"></i>Tambah pengguna
                    </a>
                    <a href="{{ route('admin.template.index') }}" class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark-text"></i>Kelola template surat
                    </a>
                    <a href="{{ route('admin.jenis-surat.index') }}" class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark"></i>Jenis surat
                    </a>
                    <a href="{{ route('admin.program-studi.index') }}" class="btn btn-outline-primary">
                        <i class="bi bi-mortarboard"></i>Program studi
                    </a>
                    <a href="{{ route('admin.pengaturan.edit') }}" class="btn btn-outline-primary">
                        <i class="bi bi-gear"></i>Pengaturan
                    </a>
                </div>
            </x-panel>
        </div>

        {{-- 8. Info layanan --}}
        <div class="col-lg-5">
            <x-panel title="Pengaturan layanan saat ini" icon="sliders" class="h-100">
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Jam layanan</span>
                        <span class="fw-semibold">{{ $layanan['jam_mulai'] }} sampai {{ $layanan['jam_selesai'] }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Estimasi proses</span>
                        <span class="fw-semibold">{{ $layanan['estimasi'] }} hari kerja</span>
                    </li>
                </ul>
            </x-panel>
        </div>
    </div>
@endsection
