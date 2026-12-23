@php
    $ringkasanStatus = \App\Http\Controllers\Operator\PengajuanController::ringkasanStatus();

    $perStatus = $ringkasanStatus['per_status'] ?? [];

    $jumlahBaru = (int) ($perStatus[\App\StatusPengajuan::Diajukan->value] ?? 0)
        + (int) ($perStatus[\App\StatusPengajuan::SudahDiperbaiki->value] ?? 0);

    $jumlahDiproses = (int) ($perStatus[\App\StatusPengajuan::Diproses->value] ?? 0);

    $jumlahPeriksa = (int) ($perStatus[\App\StatusPengajuan::Ditandatangani->value] ?? 0)
        + (int) ($perStatus[\App\StatusPengajuan::SiapDiambil->value] ?? 0);

    $jumlahTindakan = (int) ($ringkasanStatus['total_tindakan'] ?? 0);

    $dashboardAktif = request()->routeIs('operator.dashboard');
    $antreanAktif = request()->routeIs('operator.pengajuan.index')
        || request()->routeIs('operator.pengajuan.show')
        || request()->routeIs('operator.verifikasi.*');
    $buatAktif = request()->routeIs('operator.surat.buat')
        || request()->routeIs('operator.pengajuan.surat.*');
    $periksaAktif = request()->routeIs('operator.surat.index')
        || request()->routeIs('operator.surat.pratinjau');
    $arsipAktif = request()->routeIs('operator.arsip.*');
    $layananAktif = request()->routeIs('operator.layanan.*');
@endphp

<ul class="sigap-nav">

    <li>
        <a href="{{ route('operator.dashboard') }}"
           class="sigap-nav-link {{ $dashboardAktif ? 'active' : '' }}"
           data-tooltip="Dashboard"
           @if ($dashboardAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-speedometer2"></i></span>
            <span class="sigap-nav-label">Dashboard</span>
        </a>
    </li>

    <li>
        <a href="{{ route('operator.pengajuan.index') }}"
           class="sigap-nav-link {{ $antreanAktif ? 'active' : '' }}"
           data-tooltip="Antrean Pengajuan"
           @if ($antreanAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-inboxes"></i></span>
            <span class="sigap-nav-label">Antrean Pengajuan</span>
            <span id="badge-antrean-operator"
                  class="sigap-nav-badge text-bg-{{ \App\StatusPengajuan::Diajukan->badge() }} {{ $jumlahBaru > 0 ? '' : 'd-none' }}">
                {{ $jumlahBaru > 99 ? '99+' : $jumlahBaru }}
            </span>
        </a>
    </li>

    <li class="sigap-nav-section">Pengelolaan Surat</li>

    <li>
        <a href="{{ route('operator.surat.buat') }}"
           class="sigap-nav-link {{ $buatAktif ? 'active' : '' }}"
           data-tooltip="Buat Surat"
           @if ($buatAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-file-earmark-plus"></i></span>
            <span class="sigap-nav-label">Buat Surat</span>
            <span id="badge-buat-surat-operator"
                  class="sigap-nav-badge text-bg-{{ \App\StatusPengajuan::Diproses->badge() }} {{ $jumlahDiproses > 0 ? '' : 'd-none' }}">
                {{ $jumlahDiproses > 99 ? '99+' : $jumlahDiproses }}
            </span>
        </a>
    </li>

    <li>
        <a href="{{ route('operator.surat.index') }}"
           class="sigap-nav-link {{ $periksaAktif ? 'active' : '' }}"
           data-tooltip="Pemeriksaan Surat"
           @if ($periksaAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-file-earmark-check"></i></span>
            <span class="sigap-nav-label">Pemeriksaan Surat</span>
            <span id="badge-periksa-surat-operator"
                  class="sigap-nav-badge text-bg-{{ \App\StatusPengajuan::Ditandatangani->badge() }} {{ $jumlahPeriksa > 0 ? '' : 'd-none' }}">
                {{ $jumlahPeriksa > 99 ? '99+' : $jumlahPeriksa }}
            </span>
        </a>
    </li>

    <li>
        <a href="{{ route('operator.arsip.index') }}"
           class="sigap-nav-link {{ $arsipAktif ? 'active' : '' }}"
           data-tooltip="Arsip Surat"
           @if ($arsipAktif) aria-current="page" @endif>
            <span class="sigap-nav-icon"><i class="bi bi-archive"></i></span>
            <span class="sigap-nav-label">Arsip Surat</span>
        </a>
    </li>

    <li class="sigap-nav-section">Pelayanan</li>

    <li>
        <a href="{{ route('operator.layanan.index') }}"
           class="sigap-nav-link {{ $layananAktif ? 'active' : '' }}"
           data-tooltip="Pengaturan Layanan"
           @if ($layananAktif) aria-current="page" @endif>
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

    function syncBadge(id, value, max) {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = (max && value > max) ? max + '+' : value;
        el.classList.toggle('d-none', value <= 0);
    }

    function jumlahStatus(perStatus, ...nilai) {
        return nilai.reduce((total, kunci) => total + Number(perStatus[kunci] || 0), 0);
    }

    function perbaruiPusatTindakan(perStatus, total) {
        const kepala = document.getElementById('operatorHeaderTotal');
        if (kepala) kepala.textContent = total;

        const pasang = (id, nilai) => {
            const el = document.getElementById(id);
            if (el) el.textContent = nilai;
        };
        pasang('operatorCountVerifikasi', jumlahStatus(perStatus, 'diajukan', 'sudah_diperbaiki'));
        pasang('operatorCountBuat', jumlahStatus(perStatus, 'diproses'));
        pasang('operatorCountSerahkan', jumlahStatus(perStatus, 'ditandatangani', 'siap_diambil'));

        const daftar = document.getElementById('operatorTaskList');
        if (daftar) {
            let pertama = null;
            daftar.querySelectorAll('[data-status]').forEach((baris) => {
                const jumlah = Number(perStatus[baris.dataset.status] || 0);
                baris.classList.toggle('d-none', jumlah <= 0);
                baris.classList.remove('is-priority');
                const badge = baris.querySelector('.sigap-operator-notif-count');
                if (badge) {
                    badge.textContent = jumlah;
                    badge.classList.toggle('d-none', jumlah <= 0);
                }
                if (jumlah > 0 && !pertama) pertama = baris;
            });
            if (pertama) pertama.classList.add('is-priority');
        }

        const bagian = document.getElementById('operatorTaskSection');
        if (bagian) bagian.classList.toggle('d-none', total <= 0);
        const kosong = document.getElementById('operatorEmptyState');
        if (kosong) kosong.classList.toggle('d-none', total > 0);

        document.querySelectorAll('[data-perkembangan-status]').forEach((chip) => {
            const jumlah = Number(perStatus[chip.dataset.perkembanganStatus] || 0);
            chip.classList.toggle('is-empty', jumlah <= 0);
            const badge = chip.querySelector('.sigap-operator-chip-count');
            if (badge) badge.textContent = jumlah;
        });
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

            syncBadge('badge-total-tindakan', nextCounts.total_tindakan, 99);
            syncBadge('badge-antrean-operator', nextCounts.antrean, 99);
            syncBadge('badge-buat-surat-operator', nextCounts.diproses, 99);
            syncBadge('badge-periksa-surat-operator', nextCounts.periksa, 99);
            perbaruiPusatTindakan(data.per_status || {}, nextCounts.total_tindakan);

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
