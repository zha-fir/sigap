@extends('layouts.public')

@section('title', 'Masuk')

@section('content')
    @php
        $langkah = [
            ['ikon' => 'bi-person-plus', 'teks' => 'Daftar dan masuk'],
            ['ikon' => 'bi-pencil-square', 'teks' => 'Isi pengajuan'],
            ['ikon' => 'bi-patch-check', 'teks' => 'Diperiksa dan disetujui'],
            ['ikon' => 'bi-printer', 'teks' => 'Ambil surat di jurusan'],
        ];

        $info = [
            [
                'ikon' => 'bi-clock',
                'label' => 'Jam layanan',
                'nilai' => $layanan['jam_mulai'] . ' - ' . $layanan['jam_selesai'],
            ],
            [
                'ikon' => 'bi-hourglass-split',
                'label' => 'Estimasi proses',
                'nilai' => $layanan['estimasi'] . ' hari kerja',
            ],
            ['ikon' => 'bi-printer', 'label' => 'Cetak surat', 'nilai' => 'Oleh operator jurusan'],
        ];
    @endphp

    <div class="container auth-hero">

        <div class="row g-4 g-lg-5 align-items-center">

            {{-- ============ KARTU LOGIN ============ --}}
            <div class="col-lg-5 order-1 order-lg-2">
                <div class="auth-card">
                    <div class="auth-card-top"></div>
                    <div class="p-4 p-md-5">

                        <div class="text-center mb-4">
                            <img src="/images/logo-ung.png" alt="Logo Universitas Negeri Gorontalo" class="auth-logo">
                            <div class="fw-bold text-uppercase small" style="letter-spacing:.08em;color:#075985;">SIGAP
                            </div>
                            <h1 class="auth-title mt-2">Selamat datang kembali</h1>
                            <p class="auth-sub mb-0">Masuk untuk mengajukan dan memantau surat Anda.</p>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger d-flex align-items-center gap-2 py-2 small" role="alert">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                <div>{{ $errors->first() }}</div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}" data-loading>
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                                        class="form-control @error('email') is-invalid @enderror"
                                        placeholder="nama@email.com" autocomplete="username" required autofocus>
                                </div>
                                @error('email')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" id="password" name="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        placeholder="Masukkan password" autocomplete="current-password" required>
                                    <button type="button" class="btn btn-outline-secondary"
                                        data-toggle-password="#password" aria-label="Tampilkan password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-check mb-4">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label for="remember" class="form-check-label small">Ingat saya</label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                <span class="spinner-border spinner-border-sm btn-spinner" aria-hidden="true"></span>
                                <i class="bi bi-box-arrow-in-right btn-icon-default"></i>Masuk
                            </button>
                        </form>

                        <div class="d-flex align-items-center gap-3 text-muted small my-3">
                            <hr class="flex-grow-1 m-0">
                            <span>atau</span>
                            <hr class="flex-grow-1 m-0">
                        </div>

                        <a href="{{ route('register') }}" class="btn btn-outline-primary w-100 py-2">
                            <i class="bi bi-person-plus"></i>Daftar sebagai mahasiswa
                        </a>

                        <p class="text-center text-muted small mt-3 mb-0">
                            <i class="bi bi-info-circle me-1"></i>Lupa password? Hubungi admin atau operator jurusan.
                        </p>
                    </div>
                </div>
            </div>

            {{-- ============ KOLOM INFORMASI ============ --}}
            <div class="col-lg-7 order-2 order-lg-1">

                <span class="auth-side-badge">
                    <i class="bi bi-stars"></i>Layanan surat online
                </span>

                <h2 class="auth-heading">
                    Pengajuan <span>Surat Jurusan</span> Teknik Informatika
                </h2>
                <p class="auth-lead">
                    Ajukan surat pengantar observasi, pengambilan data, dan penelitian secara online,
                    pantau statusnya, lalu ambil di operator jurusan setelah ditandatangani ketua jurusan.
                </p>

                {{-- Alur pengajuan --}}
                <div class="auth-section-label">Alur pengajuan</div>
                <div class="auth-panel mb-4">
                    <div class="row row-cols-2 row-cols-md-4 g-3">
                        @foreach ($langkah as $i => $item)
                            <div class="col">
                                <div class="auth-step">
                                    <span class="auth-step-icon"><i class="bi {{ $item['ikon'] }}"></i></span>
                                    <div class="auth-step-text">
                                        <span class="auth-step-num">{{ $i + 1 }}.</span> {{ $item['teks'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Informasi layanan: paling atas dan mencolok (revisi dosen) --}}
                <div class="layanan-banner layanan-banner-{{ $infoLayanan['status']['warna'] }}" role="status">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <i class="bi bi-megaphone-fill"></i>
                        <span class="layanan-banner-judul">{{ $infoLayanan['status']['judul'] }}</span>
                        <span class="badge text-bg-{{ $infoLayanan['status']['warna'] }}">Info layanan hari ini</span>
                    </div>
                    <p class="mb-2">{{ $infoLayanan['status']['keterangan'] }}</p>
                    <ul class="small text-secondary mb-0 ps-3">
                        @if ($infoLayanan['kuota'] > 0)
                            <li>
                                Batas pengajuan hari ini: {{ $infoLayanan['kuota'] }} pengajuan,
                                sudah dibuka {{ $infoLayanan['jumlah_dibuka'] }},
                                sisa {{ $infoLayanan['sisa_kuota'] }}.
                            </li>
                        @endif
                        @if ($infoLayanan['libur_terdekat'])
                            <li>
                                Hari libur terdekat:
                                {{ $infoLayanan['libur_terdekat']->tanggal->locale('id')->translatedFormat('l, j F Y') }}
                                ({{ $infoLayanan['libur_terdekat']->keterangan }}).
                            </li>
                        @endif
                        <li>
                            Pengajuan yang dikirim sekarang masuk antrian
                            {{ $infoLayanan['tanggal_antrian']->locale('id')->translatedFormat('l, j F Y') }}.
                        </li>
                    </ul>
                </div>

                {{-- Jenis surat --}}
                <div class="auth-section-label">Jenis surat tersedia</div>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    @forelse ($templates as $template)
                        <span class="auth-pill">
                            <i class="bi bi-file-earmark-text"></i>{{ $template->nama }}
                        </span>
                    @empty
                        <span class="text-muted small">Belum ada jenis surat yang tersedia.</span>
                    @endforelse
                </div>



                <div class="row row-cols-1 row-cols-sm-3 g-3">
                    @foreach ($info as $item)
                        <div class="col">
                            <div class="auth-info-card">
                                <span class="auth-step-icon"><i class="bi {{ $item['ikon'] }}"></i></span>
                                <div>
                                    <div class="small text-muted">{{ $item['label'] }}</div>
                                    <div class="fw-semibold small">{{ $item['nilai'] }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
