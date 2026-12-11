@extends('layouts.public')

@section('title', 'Masuk')

@section('content')

{{-- ================= BERANDA: hero + kartu login ================= --}}
<section class="container py-4 py-lg-5">
    <div class="row align-items-center g-4 g-lg-5">

        {{-- Kartu login: tampil pertama di ponsel, di kanan pada layar lebar --}}
        <div class="col-lg-5 order-1 order-lg-2">
            <div class="card auth-card">
                <div class="card-body p-4">
                    <h2 class="h4 fw-bold text-center mb-1">Masuk</h2>
                    <p class="text-center text-muted small mb-4">Gunakan akun yang terdaftar di sistem.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2 small" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" id="email" name="email" value="{{ old('email') }}"
                                       class="form-control" placeholder="nama@email.com"
                                       autocomplete="username" required autofocus>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" id="password" name="password" class="form-control"
                                       autocomplete="current-password" required>
                                <button type="button" class="btn btn-outline-secondary"
                                        data-toggle-password="#password" aria-label="Tampilkan password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3 small">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label for="remember" class="form-check-label">Ingat saya</label>
                            </div>
                            <a href="#bantuan" class="text-decoration-none">Lupa password?</a>
                        </div>

                        <button class="btn btn-brand w-100 py-2">Masuk</button>
                    </form>

                    <div class="divider my-3">ATAU</div>

                    <a href="{{ route('register') }}" class="btn btn-outline-brand w-100 py-2">Daftar akun mahasiswa</a>
                </div>
            </div>
        </div>

        {{-- Teks sambutan --}}
        <div class="col-lg-7 order-2 order-lg-1">
            <span class="badge rounded-pill text-bg-light border text-brand mb-3">
                Jurusan Teknik Informatika &middot; Universitas Negeri Gorontalo
            </span>

            <h1 class="hero-title text-brand">
                Selamat Datang di <span class="text-accent">Sistem Informasi</span> Pengajuan Surat Jurusan
            </h1>

            <svg class="hero-underline my-3" viewBox="0 0 360 14" preserveAspectRatio="none" aria-hidden="true">
                <path d="M2 10 C 90 2, 200 2, 358 8" fill="none" stroke="#0b4f7c" stroke-width="4" stroke-linecap="round"/>
            </svg>

            <p class="fs-6 text-secondary">
                Ajukan surat pengantar observasi, pengambilan data, dan penelitian secara online.
                Pantau status pengajuan, lalu cetak surat yang sudah ditandatangani ketua jurusan
                tanpa harus bolak-balik ke jurusan.
            </p>

            <a href="#alur" class="btn btn-brand btn-lg px-4">Lihat alur pengajuan</a>
        </div>
    </div>
</section>

{{-- ================= ALUR PENGAJUAN ================= --}}
<section id="alur" class="py-5">
    <div class="container">
        <h2 class="h3 fw-bold text-brand text-center mb-1">Alur Pengajuan</h2>
        <p class="text-center text-muted mb-4">Lima langkah dari pengajuan sampai surat siap dicetak.</p>

        @php
            $langkah = [
                ['ikon' => 'bi-person-plus',     'judul' => 'Daftar dan masuk',        'isi' => 'Buat akun mahasiswa dengan NIM, lalu masuk ke sistem.'],
                ['ikon' => 'bi-pencil-square',   'judul' => 'Isi pengajuan',           'isi' => 'Pilih jenis surat, isi data, dan tambahkan anggota kelompok bila diperlukan.'],
                ['ikon' => 'bi-clipboard-check', 'judul' => 'Diperiksa operator',      'isi' => 'Operator memeriksa data dan dapat meminta revisi.'],
                ['ikon' => 'bi-patch-check',     'judul' => 'Disetujui ketua jurusan', 'isi' => 'Ketua jurusan memverifikasi, tanda tangan otomatis tertempel pada surat.'],
                ['ikon' => 'bi-printer',         'judul' => 'Cetak surat',             'isi' => 'Cetak atau simpan surat sebagai PDF, atau ambil di jurusan.'],
            ];
        @endphp

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-5 g-3">
            @foreach ($langkah as $i => $item)
                <div class="col">
                    <div class="card info-card h-100 text-center p-3">
                        <div class="step-number mx-auto mb-2">{{ $i + 1 }}</div>
                        <i class="bi {{ $item['ikon'] }} fs-3 text-accent"></i>
                        <h3 class="h6 mt-2">{{ $item['judul'] }}</h3>
                        <p class="small text-muted mb-0">{{ $item['isi'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= JENIS SURAT (dari database) ================= --}}
<section id="jenis-surat" class="py-5 bg-white bg-opacity-50">
    <div class="container">
        <h2 class="h3 fw-bold text-brand text-center mb-1">Jenis Surat yang Tersedia</h2>
        <p class="text-center text-muted mb-4">Siapkan data berikut sebelum mengajukan.</p>

        <div class="row g-3">
            @forelse ($templates as $template)
                <div class="col-md-6 col-lg-4">
                    <div class="card info-card h-100">
                        <div class="card-body">
                            <div class="small text-muted">{{ $template->jenisSurat->nama }}</div>
                            <h3 class="h6 mb-3">{{ $template->nama }}</h3>
                            <div class="small text-secondary">
                                <i class="bi bi-list-check text-accent me-1"></i>
                                Data yang diisi: {{ $template->fields->pluck('label')->join(', ') }}
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted">Belum ada jenis surat yang tersedia.</div>
            @endforelse
        </div>
    </div>
</section>

{{-- ================= LAYANAN (dari Pengaturan) ================= --}}
<section id="layanan" class="py-5">
    <div class="container">
        <h2 class="h3 fw-bold text-brand text-center mb-4">Informasi Layanan</h2>

        @php
            $info = [
                ['ikon' => 'bi-clock',           'label' => 'Jam layanan',            'nilai' => $layanan['jam_mulai'] . ' sampai ' . $layanan['jam_selesai']],
                ['ikon' => 'bi-hourglass-split', 'label' => 'Estimasi proses',        'nilai' => $layanan['estimasi'] . ' hari kerja'],
                ['ikon' => 'bi-calendar-check',  'label' => 'Batas pengambilan surat', 'nilai' => $layanan['batas'] . ' hari setelah siap'],
            ];
        @endphp

        <div class="row g-3">
            @foreach ($info as $item)
                <div class="col-md-4">
                    <div class="card info-card h-100 text-center p-4">
                        <i class="bi {{ $item['ikon'] }} fs-1 text-accent"></i>
                        <div class="small text-muted mt-2">{{ $item['label'] }}</div>
                        <div class="fw-semibold fs-5">{{ $item['nilai'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= BANTUAN ================= --}}
<section id="bantuan" class="py-5 bg-white bg-opacity-50">
    <div class="container" style="max-width: 800px;">
        <h2 class="h3 fw-bold text-brand text-center mb-4">Bantuan</h2>

        @php
            $faq = [
                ['t' => 'Siapa yang dapat mendaftar?',
                 'j' => 'Mahasiswa Jurusan Teknik Informatika. Siapkan NIM, program studi, dan email aktif.'],
                ['t' => 'Saya lupa password. Apa yang harus dilakukan?',
                 'j' => 'Hubungi admin atau operator jurusan untuk mengatur ulang password. Setelah itu masuk dengan password baru.'],
                ['t' => 'Bagaimana akun operator dan ketua jurusan dibuat?',
                 'j' => 'Akun tersebut dibuat dan dikelola oleh super admin, tidak melalui pendaftaran mandiri.'],
                ['t' => 'Pengajuan saya diminta direvisi. Bagaimana?',
                 'j' => 'Buka detail pengajuan, baca catatan dari operator, perbaiki data, lalu ajukan kembali.'],
                ['t' => 'Bagaimana mendapatkan suratnya?',
                 'j' => 'Setelah status berubah menjadi ditandatangani, surat dapat dicetak atau disimpan sebagai PDF dari halaman detail pengajuan, atau diambil di jurusan sesuai batas pengambilan.'],
            ];
        @endphp

        <div class="accordion" id="faq">
            @foreach ($faq as $i => $item)
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button {{ $i > 0 ? 'collapsed' : '' }}" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faq{{ $i }}"
                                aria-expanded="{{ $i === 0 ? 'true' : 'false' }}">
                            {{ $item['t'] }}
                        </button>
                    </h3>
                    <div id="faq{{ $i }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" data-bs-parent="#faq">
                        <div class="accordion-body small">{{ $item['j'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

@endsection