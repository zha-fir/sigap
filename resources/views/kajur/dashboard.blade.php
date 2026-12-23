@extends('layouts.app')

@section('title', 'Dashboard Kajur')

@section('content')
    <x-page-head title="Dashboard Kajur" subtitle="Halaman administrasi Ketua Jurusan.">
        <span class="badge text-bg-info d-inline-flex align-items-center gap-1 px-3 py-2">
            <i class="bi bi-mortarboard"></i> Panel Ketua Jurusan
        </span>
    </x-page-head>

    <x-welcome-card />

    {{-- Peringatan Surat Harus Segera Ditandatangani --}}
    @if ($jumlahMenungguTtd > 0)
        <x-attention-panel tone="warning" icon="exclamation-triangle-fill"
            :title="'Terdapat ' . $jumlahMenungguTtd . ' surat yang harus segera ditandatangani!'" class="mb-4">
            <div class="sigap-attention-text">
                @if ($jumlahSuratBaru > 0)
                    <strong>{{ $jumlahSuratBaru }} surat baru</strong> belum Anda lihat. Segera periksa dan lakukan pengesahan tanda tangan.
                @else
                    Segera periksa daftar surat untuk menyelesaikan proses pengesahan tanda tangan.
                @endif
            </div>
            <x-slot:actions>
                <a href="{{ route('kajur.surat.index') }}" class="btn btn-warning btn-sm fw-semibold">
                    <i class="bi bi-pen"></i> Tanda Tangani Sekarang
                </a>
            </x-slot:actions>
        </x-attention-panel>
    @endif

    {{-- Ringkasan --}}
    <h2 class="section-title">Ringkasan Aktivitas</h2>
    <div class="row row-cols-2 row-cols-xl-4 g-3 mb-4">
        <div class="col">
            <x-stat-card label="Total Pengajuan" :value="$totalPengajuan" icon="envelope-paper" tone="sky"
                hint="Seluruh pengajuan tercatat" hint-icon="info-circle" />
        </div>
        <div class="col">
            <x-stat-card label="Menunggu TTD" :value="$jumlahMenungguTtd" icon="clock-history" tone="amber"
                :hint="$jumlahSuratBaru > 0 ? $jumlahSuratBaru . ' surat baru belum dilihat' : 'Perlu segera ditandatangani'"
                hint-icon="exclamation-circle" />
        </div>
        <div class="col">
            <x-stat-card label="Surat Disahkan" :value="$jumlahDisahkan" icon="check-circle" tone="green"
                hint="Tersimpan di arsip surat" hint-icon="archive" />
        </div>
        <div class="col">
            <x-stat-card label="Surat Dikembalikan" :value="$jumlahDikembalikan" icon="arrow-return-left" tone="red"
                hint="Dikembalikan ke Operator" hint-icon="info-circle" />
        </div>
    </div>

    {{-- Aktivitas dan Informasi --}}
    <div class="row g-3">
        <div class="col-lg-8">
            <x-panel title="Aktivitas Terbaru" icon="clock-history" icon-tone="muted" class="h-100">
                <div class="card-body">
                    <x-empty-state icon="inbox" title="Belum Ada Aktivitas">
                        Aktivitas terbaru akan ditampilkan di sini.
                    </x-empty-state>
                </div>
            </x-panel>
        </div>

        <div class="col-lg-4">
            <x-panel title="Informasi Akun" icon="person-badge" class="h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 pb-3 border-bottom">
                        <span class="stat-icon stat-icon-sky"><i class="bi bi-person-badge"></i></span>
                        <div>
                            <div class="stat-label">Hak Akses</div>
                            <div class="fw-semibold">Ketua Jurusan</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 pt-3">
                        <span class="stat-icon stat-icon-green"><i class="bi bi-shield-check"></i></span>
                        <div>
                            <div class="stat-label">Status Sistem</div>
                            <div class="fw-semibold">Terhubung</div>
                        </div>
                    </div>
                </div>
            </x-panel>
        </div>
    </div>
@endsection
