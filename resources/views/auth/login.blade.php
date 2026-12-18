@extends('layouts.public')

@section('title', 'Masuk')

{{-- Gaya khusus halaman login --}}
@push('styles')
    <style>
        :root {
            --accent: #1aa5e0;
        }

        body {
            background: linear-gradient(135deg, #e6f3fd 0%, #f7fbff 50%, #dcefff 100%);
            background-attachment: fixed;
        }

        .aksen {
            color: var(--accent);
        }

        .kartu-login {
            border: 0;
            border-top: 4px solid var(--brand);
            border-radius: 1rem;
            box-shadow: 0 12px 32px rgba(11, 79, 124, .15);
        }

        /* lingkaran berisi ikon: dipakai di kartu login, alur, dan layanan */
        .ikon-bulat {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #e1f1fb;
            color: var(--brand);
            font-size: 1.25rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .kartu-hover {
            transition: transform .2s, box-shadow .2s;
        }

        .kartu-hover:hover {
            transform: translateY(-3px);
            box-shadow: 0 .5rem 1rem rgba(11, 79, 124, .12) !important;
        }

        .animasi {
            animation: naik .6s ease both;
        }

        @keyframes naik {
            from {
                opacity: 0;
                transform: translateY(14px);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .animasi {
                animation: none;
            }
        }

        .btn-outline-brand {
            color: var(--brand);
            border-color: var(--brand);
        }

        .btn-outline-brand:hover {
            background: var(--brand);
            color: #fff;
        }
    </style>
@endpush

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

    <div class="container py-4 py-lg-5">
        <div class="row g-4 g-lg-5 align-items-center">

            {{-- ============ KARTU LOGIN (di ponsel tampil lebih dulu) ============ --}}
            <div class="col-lg-5 order-1 order-lg-2">
                <div class="card kartu-login animasi" style="animation-delay: .1s;">
                    <div class="card-body p-4 p-md-5">

                        <div class="text-center mb-4">
                            <span class="ikon-bulat mb-3"><i class="bi bi-person-circle"></i></span>
                            <h2 class="h4 fw-bold mb-1">Selamat datang kembali</h2>
                            <p class="text-muted small mb-0">Masuk untuk mengajukan dan memantau surat Anda.</p>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger d-flex align-items-center gap-2 py-2 small">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                <div>{{ $errors->first() }}</div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="bi bi-envelope text-muted"></i></span>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                                        class="form-control" placeholder="nama@email.com" autocomplete="username" required
                                        autofocus>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label small fw-semibold">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="bi bi-lock text-muted"></i></span>
                                    <input type="password" id="password" name="password" class="form-control"
                                        placeholder="Masukkan password" autocomplete="current-password" required>
                                    <button type="button" class="btn btn-outline-secondary"
                                        data-toggle-password="#password" aria-label="Tampilkan password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="form-check mb-4">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label for="remember" class="form-check-label small">Ingat saya</label>
                            </div>

                            <button class="btn btn-brand w-100 py-2 fw-semibold">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                            </button>
                        </form>

                        <div class="d-flex align-items-center gap-3 text-muted small my-3">
                            <hr class="flex-grow-1 m-0">
                            <span>atau</span>
                            <hr class="flex-grow-1 m-0">
                        </div>

                        <a href="{{ route('register') }}" class="btn btn-outline-brand w-100 py-2">
                            Daftar sebagai mahasiswa
                        </a>

                        <p class="text-center text-muted small mt-3 mb-0">
                            <i class="bi bi-info-circle me-1"></i>Lupa password? Hubungi admin atau operator jurusan.
                        </p>
                    </div>
                </div>
            </div>

            {{-- ============ KOLOM INFORMASI ============ --}}
            <div class="col-lg-7 order-2 order-lg-1 animasi">

                <span class="badge rounded-pill text-bg-light border text-brand mb-3 px-3 py-2">
                    <i class="bi bi-stars me-1"></i>Layanan surat online
                </span>

                <h1 class="display-6 fw-bold text-brand">
                    Pengajuan <span class="aksen">Surat Jurusan</span> Teknik Informatika
                </h1>
                <p class="text-secondary mb-4">
                    Ajukan surat pengantar observasi, pengambilan data, dan penelitian secara online,
                    pantau statusnya, lalu ambil di operator jurusan setelah ditandatangani ketua jurusan.
                </p>

                {{-- Alur pengajuan --}}
                <h2 class="h6 fw-bold text-uppercase text-muted mb-2">Alur pengajuan</h2>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row row-cols-2 row-cols-md-4 g-3 text-center">
                            @foreach ($langkah as $i => $item)
                                <div class="col">
                                    <span class="ikon-bulat"><i class="bi {{ $item['ikon'] }}"></i></span>
                                    <div class="small fw-semibold mt-2">
                                        <span class="text-brand">{{ $i + 1 }}.</span> {{ $item['teks'] }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Jenis surat --}}
                <h2 class="h6 fw-bold text-uppercase text-muted mb-2">Jenis surat tersedia</h2>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    @forelse ($templates as $template)
                        <span class="badge rounded-pill text-bg-light border fw-normal py-2 px-3">
                            <i class="bi bi-file-earmark-text text-brand me-1"></i>{{ $template->nama }}
                        </span>
                    @empty
                        <span class="text-muted small">Belum ada jenis surat yang tersedia.</span>
                    @endforelse
                </div>

                {{-- Informasi layanan --}}
                <h2 class="h6 fw-bold text-uppercase text-muted mb-2">Informasi layanan</h2>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge text-bg-{{ $infoLayanan['status']['warna'] }}">
                                {{ $infoLayanan['status']['judul'] }}
                            </span>
                            <span class="small text-secondary">{{ $infoLayanan['status']['keterangan'] }}</span>
                        </div>
                        <ul class="small text-secondary mb-0 ps-3">
                            @if ($infoLayanan['kuota'] > 0)
                                <li>
                                    Kuota hari ini: {{ $infoLayanan['kuota'] }} pengajuan,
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
                </div>
                <div class="row row-cols-1 row-cols-sm-3 g-3">
                    @foreach ($info as $item)
                        <div class="col">
                            <div class="card border-0 shadow-sm h-100 kartu-hover">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <span class="ikon-bulat"><i class="bi {{ $item['ikon'] }}"></i></span>
                                    <div>
                                        <div class="small text-muted">{{ $item['label'] }}</div>
                                        <div class="fw-semibold">{{ $item['nilai'] }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
