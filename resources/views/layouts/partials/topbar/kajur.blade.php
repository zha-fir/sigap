@php
    $ttdSiap = (bool) ($kajurHeader['ttd_siap'] ?? false);
    $tanggalTampil = now()->locale('id')->translatedFormat('l, d F Y');
@endphp

<div class="sigap-operator-head">
    <div class="sigap-operator-head-main">
        <span class="sigap-operator-head-title">Pusat Tanda Tangan</span>
        <span class="sigap-operator-head-date">{{ $tanggalTampil }}</span>
    </div>
    <span class="sigap-operator-head-total">
        <strong>{{ (int) $notifTotal }}</strong>
        <span>surat baru</span>
    </span>
</div>

<div class="sigap-dropdown-body">
    @if (! ($kajurHeader['pejabat'] ?? null))
        <div class="sigap-warning-item">
            <i class="bi bi-exclamation-triangle"></i>
            <span class="flex-grow-1 min-w-0">
                <strong>Tanda tangan belum siap</strong>
                Data pejabat belum tersedia. Hubungi Super Admin.
            </span>
        </div>
    @elseif (! $ttdSiap)
        <a href="{{ route('kajur.ttd.edit') }}" class="sigap-warning-item">
            <i class="bi bi-exclamation-triangle"></i>
            <span class="flex-grow-1 min-w-0">
                <strong>Tanda tangan belum siap</strong>
                Akun pejabat belum aktif atau gambar tanda tangan belum diunggah.
            </span>
            <i class="bi bi-chevron-right sigap-operator-task-chevron"></i>
        </a>
    @endif

    <div class="sigap-operator-cards">
        <a href="{{ route('kajur.surat.index') }}" class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-pen"></i></span>
            <span class="sigap-operator-card-value">{{ (int) $kajurHeader['menunggu_ttd'] }}</span>
            <span class="sigap-operator-card-label">Menunggu TTD</span>
        </a>
        <a href="{{ route('kajur.surat.index') }}" class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-envelope-open"></i></span>
            <span class="sigap-operator-card-value">{{ (int) $notifTotal }}</span>
            <span class="sigap-operator-card-label">Belum dibaca</span>
        </a>
        <a href="{{ route('kajur.arsip.index') }}" class="sigap-operator-card">
            <span class="sigap-operator-card-icon"><i class="bi bi-archive"></i></span>
            <span class="sigap-operator-card-value">{{ (int) $kajurHeader['arsip'] }}</span>
            <span class="sigap-operator-card-label">Arsip</span>
        </a>
    </div>

    <div class="sigap-notif-group-title">Surat baru &amp; notifikasi</div>

    @forelse ($notifKajur as $n)
        <a href="{{ route('kajur.surat.index') }}"
           class="sigap-notif-item {{ $n->read_at ? '' : 'is-unread' }}">
            <span class="sigap-notif-dot {{ $n->read_at ? 'is-read' : '' }}"></span>
            <span class="flex-grow-1 min-w-0">
                <span class="sigap-notif-title d-block">{{ $n->judul }}</span>
                <span class="sigap-notif-meta d-block">
                    {{ $n->pesan }} &middot; {{ $n->created_at->diffForHumans() }}
                </span>
            </span>
        </a>
    @empty
        <div class="sigap-operator-empty">
            <i class="bi bi-inbox"></i>
            <span>Belum ada surat baru.</span>
        </div>
    @endforelse
</div>

<div class="sigap-dropdown-foot sigap-operator-foot">
    <a href="{{ route('kajur.surat.index') }}"><i class="bi bi-file-earmark-text"></i>Daftar Surat</a>
    <a href="{{ route('kajur.ttd.edit') }}"><i class="bi bi-pen"></i>Tanda Tangan</a>
    <a href="{{ route('kajur.arsip.index') }}"><i class="bi bi-archive"></i>Arsip</a>
</div>
