@php
    $ringkasanStatus = \App\Http\Controllers\Operator\PengajuanController::ringkasanStatus();

    $perStatus = $ringkasanStatus['per_status'] ?? [];

    $jumlahBaru = (int) ($perStatus[\App\StatusPengajuan::Diajukan->value] ?? 0)
        + (int) ($perStatus[\App\StatusPengajuan::SudahDiperbaiki->value] ?? 0);

    $jumlahDiproses = (int) ($perStatus[\App\StatusPengajuan::Diproses->value] ?? 0);

    $jumlahPeriksa = (int) ($perStatus[\App\StatusPengajuan::Ditandatangani->value] ?? 0)
        + (int) ($perStatus[\App\StatusPengajuan::SiapDiambil->value] ?? 0);

    $jumlahTindakan = (int) ($ringkasanStatus['total_tindakan'] ?? 0);

    $perluTindakan = $ringkasanStatus['perlu_tindakan'] ?? [];
    $perkembangan = $ringkasanStatus['perkembangan'] ?? [];
@endphp

<ul class="sigap-nav">

    <li>
        <a href="{{ route('operator.dashboard') }}"
           class="sigap-nav-link {{ request()->routeIs('operator.dashboard') ? 'active' : '' }}"
           data-tooltip="Dashboard">
            <span class="sigap-nav-icon"><i class="bi bi-speedometer2"></i></span>
            <span class="sigap-nav-label">Dashboard</span>
        </a>
    </li>

    <li>
        <a href="#statusOperator"
           class="sigap-nav-link"
           data-bs-toggle="collapse" role="button"
           aria-expanded="false" aria-controls="statusOperator"
           data-tooltip="Notifikasi Status">
            <span class="sigap-nav-icon"><i class="bi bi-bell"></i></span>
            <span class="sigap-nav-label">Notifikasi Status</span>
            <span id="badge-total-tindakan"
                  class="sigap-nav-badge text-bg-danger {{ $jumlahTindakan > 0 ? '' : 'd-none' }}">
                {{ $jumlahTindakan }}
            </span>
            <i class="bi bi-chevron-down sigap-nav-chevron"></i>
        </a>

        <div class="collapse" id="statusOperator">
            <div class="px-2 py-2">
                <div class="sigap-nav-section" style="margin: 6px 4px;">Perlu Tindakan Operator</div>
                @foreach($perluTindakan as $item)
                    <a href="{{ $item['url'] }}"
                       class="sigap-nav-link d-flex justify-content-between align-items-center gap-2"
                       style="min-height:34px;padding:5px 10px;font-size:.8rem;">
                        <span class="d-inline-flex align-items-center gap-2 min-w-0">
                            <span class="sigap-nav-dot text-{{ $item['status']->badge() }}"></span>
                            <span class="sigap-nav-label">{{ $item['status']->label() }}</span>
                        </span>
                        @if($item['jumlah'] > 0)
                            <span class="sigap-nav-badge text-bg-{{ $item['status']->badge() }}">{{ $item['jumlah'] }}</span>
                        @endif
                    </a>
                @endforeach

                <hr class="border-light opacity-25 my-2">

                <div class="sigap-nav-section" style="margin: 6px 4px;">Perkembangan Status</div>
                @foreach($perkembangan as $item)
                    <a href="{{ $item['url'] }}"
                       class="sigap-nav-link d-flex justify-content-between align-items-center gap-2"
                       style="min-height:34px;padding:5px 10px;font-size:.8rem;">
                        <span class="d-inline-flex align-items-center gap-2 min-w-0">
                            <span class="sigap-nav-dot text-{{ $item['status']->badge() }}"></span>
                            <span class="sigap-nav-label">{{ $item['status']->label() }}</span>
                        </span>
                        @if($item['jumlah'] > 0)
                            <span class="sigap-nav-badge text-bg-{{ $item['status']->badge() }}">{{ $item['jumlah'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </li>

    <li>
        <a href="{{ route('operator.pengajuan.index') }}"
           class="sigap-nav-link {{ request()->routeIs('operator.pengajuan.*') || request()->routeIs('operator.verifikasi.*') ? 'active' : '' }}"
           data-tooltip="Antrean Pengajuan">
            <span class="sigap-nav-icon"><i class="bi bi-inboxes"></i></span>
            <span class="sigap-nav-label">Antrean Pengajuan</span>
            <span id="badge-antrean-operator"
                  class="sigap-nav-badge text-bg-{{ \App\StatusPengajuan::Diajukan->badge() }} {{ $jumlahBaru > 0 ? '' : 'd-none' }}">
                {{ $jumlahBaru }}
            </span>
        </a>
    </li>

    <li class="sigap-nav-section">Pengelolaan Surat</li>

    <li>
        <a href="{{ route('operator.surat.buat') }}"
           class="sigap-nav-link {{ request()->routeIs('operator.surat.buat') || request()->routeIs('operator.pengajuan.surat.*') ? 'active' : '' }}"
           data-tooltip="Buat Surat">
            <span class="sigap-nav-icon"><i class="bi bi-file-earmark-plus"></i></span>
            <span class="sigap-nav-label">Buat Surat</span>
            <span id="badge-buat-surat-operator"
                  class="sigap-nav-badge text-bg-{{ \App\StatusPengajuan::Diproses->badge() }} {{ $jumlahDiproses > 0 ? '' : 'd-none' }}">
                {{ $jumlahDiproses }}
            </span>
        </a>
    </li>

    <li>
        <a href="{{ route('operator.surat.index') }}"
           class="sigap-nav-link {{ request()->routeIs('operator.surat.index') || request()->routeIs('operator.surat.pratinjau') ? 'active' : '' }}"
           data-tooltip="Pemeriksaan Surat">
            <span class="sigap-nav-icon"><i class="bi bi-file-earmark-check"></i></span>
            <span class="sigap-nav-label">Pemeriksaan Surat</span>
            <span id="badge-periksa-surat-operator"
                  class="sigap-nav-badge text-bg-{{ \App\StatusPengajuan::Ditandatangani->badge() }} {{ $jumlahPeriksa > 0 ? '' : 'd-none' }}">
                {{ $jumlahPeriksa }}
            </span>
        </a>
    </li>

    <li>
        <a href="{{ route('operator.arsip.index') }}"
           class="sigap-nav-link {{ request()->routeIs('operator.arsip.*') ? 'active' : '' }}"
           data-tooltip="Arsip Surat">
            <span class="sigap-nav-icon"><i class="bi bi-archive"></i></span>
            <span class="sigap-nav-label">Arsip Surat</span>
        </a>
    </li>

    <li class="sigap-nav-section">Pelayanan</li>

    <li>
        <a href="{{ route('operator.layanan.index') }}"
           class="sigap-nav-link {{ request()->routeIs('operator.layanan.*') ? 'active' : '' }}"
           data-tooltip="Pengaturan Layanan">
            <span class="sigap-nav-icon"><i class="bi bi-sliders"></i></span>
            <span class="sigap-nav-label">Pengaturan Layanan</span>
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
