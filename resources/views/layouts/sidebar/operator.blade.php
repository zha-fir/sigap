@php
    $ringkasanStatus = \App\Http\Controllers\Operator\PengajuanController::ringkasanStatus();

    $perStatus = $ringkasanStatus['per_status'] ?? [];

    $jumlahBaru = (int) ($perStatus[\App\StatusPengajuan::Diajukan->value] ?? 0)
        + (int) ($perStatus[\App\StatusPengajuan::SudahDiperbaiki->value] ?? 0);

    $jumlahDiproses = (int) ($perStatus[\App\StatusPengajuan::Diproses->value] ?? 0);

    $jumlahPeriksa = (int) ($perStatus[\App\StatusPengajuan::Ditandatangani->value] ?? 0)
        + (int) ($perStatus[\App\StatusPengajuan::SiapDiambil->value] ?? 0);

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

                <span id="badge-total-tindakan"
                      class="badge rounded-pill text-bg-danger {{ $jumlahTindakan > 0 ? '' : 'd-none' }}"
                      style="font-size:0.7rem;">
                    {{ $jumlahTindakan }}
                </span>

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

            <span id="badge-antrean-operator"
                  class="badge rounded-pill text-bg-{{ \App\StatusPengajuan::Diajukan->badge() }} {{ $jumlahBaru > 0 ? '' : 'd-none' }}">
                {{ $jumlahBaru }}
            </span>

        </a>
    </li>

    <li class="text-uppercase small text-white-50 mt-3 px-3">
        Pengelolaan Surat
    </li>

    <li class="nav-item">
        <a href="{{ route('operator.surat.buat') }}"
           class="nav-link text-white d-flex justify-content-between align-items-center gap-2 {{ request()->routeIs('operator.surat.buat') || request()->routeIs('operator.pengajuan.surat.*') ? 'active' : '' }}">
            <span class="d-inline-flex align-items-center text-nowrap">
                <i class="bi bi-file-earmark-plus me-2"></i>
                Buat Surat
            </span>
            <span id="badge-buat-surat-operator"
                  class="badge rounded-pill text-bg-{{ \App\StatusPengajuan::Diproses->badge() }} {{ $jumlahDiproses > 0 ? '' : 'd-none' }}">
                {{ $jumlahDiproses }}
            </span>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('operator.surat.index') }}"
           class="nav-link text-white d-flex justify-content-between align-items-center gap-2 {{ request()->routeIs('operator.surat.index') || request()->routeIs('operator.surat.pratinjau') ? 'active' : '' }}">
            <span class="d-inline-flex align-items-center text-nowrap">
                <i class="bi bi-file-earmark-check me-2"></i>
                Pemeriksaan Surat
            </span>
            <span id="badge-periksa-surat-operator"
                  class="badge rounded-pill text-bg-{{ \App\StatusPengajuan::Ditandatangani->badge() }} {{ $jumlahPeriksa > 0 ? '' : 'd-none' }}">
                {{ $jumlahPeriksa }}
            </span>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('operator.arsip.index') }}"
           class="nav-link text-white d-flex align-items-center {{ request()->routeIs('operator.arsip.*') ? 'active' : '' }}">
            <i class="bi bi-archive me-2"></i>
            Arsip Surat
        </a>
    </li>

    <li class="text-uppercase small text-white-50 mt-3 px-3">
        Pelayanan
    </li>

    <li class="nav-item">
        <a href="{{ route('operator.layanan.index') }}"
           class="nav-link text-white d-flex align-items-center {{ request()->routeIs('operator.layanan.*') ? 'active' : '' }}">
            <i class="bi bi-sliders me-2"></i>
            Pengaturan Layanan
        </a>
    </li>

</ul>

<script>
(() => {
    const endpoint = @json(route('operator.status-ringkas'));
    const routeTarget = @json(
        request()->routeIs('operator.dashboard') ? 'dashboard'
        : (request()->routeIs('operator.pengajuan.index') ? 'antrean'
        : (request()->routeIs('operator.surat.buat') ? 'buat'
        : (request()->routeIs('operator.surat.index') ? 'periksa' : null)))
    );

    let lastCounts = {
        total_tindakan: {{ $jumlahTindakan }},
        antrean: {{ $jumlahBaru }},
        diproses: {{ $jumlahDiproses }},
        periksa: {{ $jumlahPeriksa }},
    };

    function syncBadge(id, value) {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = value;
        el.classList.toggle('d-none', value <= 0);
    }

    function isInteracting() {
        if (document.querySelector('.modal.show')) return true;
        const active = document.activeElement;
        if (!active) return false;
        if (active.isContentEditable) return true;
        return ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName);
    }

    function shouldReload(nextCounts) {
        if (!routeTarget || isInteracting()) return false;
        if (routeTarget === 'dashboard') {
            return nextCounts.antrean !== lastCounts.antrean
                || nextCounts.diproses !== lastCounts.diproses;
        }
        if (routeTarget === 'antrean') {
            return nextCounts.antrean !== lastCounts.antrean;
        }
        if (routeTarget === 'buat') {
            return nextCounts.diproses !== lastCounts.diproses;
        }
        if (routeTarget === 'periksa') {
            return nextCounts.periksa !== lastCounts.periksa;
        }
        return false;
    }

    setInterval(async () => {
        if (document.hidden) return;
        try {
            const response = await fetch(endpoint, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) return;

            const data = await response.json();
            const nextCounts = {
                total_tindakan: Number(data.total_tindakan || 0),
                antrean: Number(data.antrean || 0),
                diproses: Number(data.diproses || 0),
                periksa: Number(data.ditandatangani || 0) + Number(data.siap_diambil || 0),
            };

            syncBadge('badge-total-tindakan', nextCounts.total_tindakan);
            syncBadge('badge-antrean-operator', nextCounts.antrean);
            syncBadge('badge-buat-surat-operator', nextCounts.diproses);
            syncBadge('badge-periksa-surat-operator', nextCounts.periksa);

            if (shouldReload(nextCounts)) {
                window.location.reload();
                return;
            }

            lastCounts = nextCounts;
        } catch (_) {
        }
    }, 15000);
})();
</script>
