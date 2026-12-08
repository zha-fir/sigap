@php
    $ringkasanStatus = \App\Http\Controllers\Operator\PengajuanController::ringkasanStatus();

    $perStatus = $ringkasanStatus['per_status'] ?? [];

    $jumlahBaru = (int) (
        $perStatus[\App\StatusPengajuan::Diajukan->value] ?? 0
    );

    $jumlahTindakan = (int) (
        $ringkasanStatus['total_tindakan'] ?? 0
    );

    $perluTindakan = $ringkasanStatus['perlu_tindakan'] ?? [];
    $perkembangan = $ringkasanStatus['perkembangan'] ?? [];
@endphp

<ul class="nav nav-pills flex-column gap-1">

    <li class="nav-item">
        <a href="{{ route('operator.dashboard') }}"
           class="nav-link text-white d-flex align-items-center {{ request()->routeIs('operator.dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2 me-2"></i>
            Dashboard
        </a>
    </li>

    <li class="nav-item">

        <a href="#statusOperator"
           class="nav-link text-white d-flex align-items-center justify-content-between gap-1"
           data-bs-toggle="collapse"
           role="button"
           aria-expanded="false"
           aria-controls="statusOperator">

            <span class="d-inline-flex align-items-center text-nowrap"
                  style="font-size:0.85rem;min-width:0;">
                <i class="bi bi-bell me-2 flex-shrink-0"></i>
                Notifikasi Status
            </span>

            <span class="d-inline-flex align-items-center gap-2 flex-shrink-0">

                @if($jumlahTindakan > 0)
                    <span class="badge rounded-pill text-bg-danger"
                          style="font-size:0.7rem;">
                        {{ $jumlahTindakan }}
                    </span>
                @endif

                <i class="bi bi-chevron-down small"></i>

            </span>
        </a>

        <div class="collapse" id="statusOperator">
            <div class="px-2 py-2">

                <div class="text-white-50 text-uppercase px-2 mb-2"
                     style="font-size:0.65rem;">
                    Perlu Tindakan Operator
                </div>

                @foreach($perluTindakan as $item)
                    <a href="{{ $item['url'] }}"
                       class="nav-link text-white d-flex justify-content-between align-items-center gap-2 px-2 py-2"
                       style="font-size:0.78rem;">

                        <span class="d-inline-flex align-items-center gap-2 text-truncate">

                            <span class="rounded-circle bg-{{ $item['status']->badge() }} flex-shrink-0"
                                  style="width:7px;height:7px;"></span>

                            <span class="text-truncate">
                                {{ $item['status']->label() }}
                            </span>

                        </span>

                        @if($item['jumlah'] > 0)
                            <span class="badge rounded-pill text-bg-{{ $item['status']->badge() }}">
                                {{ $item['jumlah'] }}
                            </span>
                        @endif

                    </a>
                @endforeach

                <hr class="border-secondary opacity-25 my-2">

                <div class="text-white-50 text-uppercase px-2 mb-2"
                     style="font-size:0.65rem;">
                    Perkembangan Status
                </div>

                @foreach($perkembangan as $item)
                    <a href="{{ $item['url'] }}"
                       class="nav-link text-white d-flex justify-content-between align-items-center gap-2 px-2 py-2"
                       style="font-size:0.78rem;">

                        <span class="d-inline-flex align-items-center gap-2 text-truncate">

                            <span class="rounded-circle bg-{{ $item['status']->badge() }} flex-shrink-0"
                                  style="width:7px;height:7px;"></span>

                            <span class="text-truncate">
                                {{ $item['status']->label() }}
                            </span>

                        </span>

                        @if($item['jumlah'] > 0)
                            <span class="badge rounded-pill text-bg-{{ $item['status']->badge() }}">
                                {{ $item['jumlah'] }}
                            </span>
                        @endif

                    </a>
                @endforeach

            </div>
        </div>

    </li>

    <li class="nav-item">

        <a href="{{ route('operator.pengajuan.index') }}"
           class="nav-link text-white d-flex justify-content-between align-items-center gap-2 {{ request()->routeIs('operator.pengajuan.*') || request()->routeIs('operator.verifikasi.*') ? 'active' : '' }}">

            <span class="d-inline-flex align-items-center text-nowrap">
                <i class="bi bi-inboxes me-2"></i>
                Antrean Pengajuan
            </span>

            @if($jumlahBaru > 0)
                <span class="badge rounded-pill text-bg-{{ \App\StatusPengajuan::Diajukan->badge() }}">
                    {{ $jumlahBaru }}
                </span>
            @endif

        </a>
    </li>

    <li class="text-uppercase small text-white-50 mt-3 px-3">
        Pengelolaan Surat
    </li>

    <li class="nav-item">
        <a href="{{ route('operator.surat.buat') }}"
           class="nav-link text-white d-flex align-items-center {{ request()->routeIs('operator.surat.buat') || request()->routeIs('operator.pengajuan.surat.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-plus me-2"></i>
            Buat Surat
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('operator.surat.index') }}"
           class="nav-link text-white d-flex align-items-center {{ request()->routeIs('operator.surat.index') || request()->routeIs('operator.surat.pratinjau') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-check me-2"></i>
            Pemeriksaan Surat
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('operator.arsip.index') }}"
           class="nav-link text-white d-flex align-items-center {{ request()->routeIs('operator.arsip.*') ? 'active' : '' }}">
            <i class="bi bi-archive me-2"></i>
            Arsip Surat
        </a>
    </li>

</ul>
