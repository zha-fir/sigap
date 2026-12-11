@extends('layouts.public')

@section('title', 'Masuk')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="row g-4">

        {{-- Kartu masuk: di ponsel tampil lebih dulu --}}
        <div class="col-lg-5 order-1 order-lg-2">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Masuk</h2>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}"
                                   class="form-control" autocomplete="username" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <input type="password" id="password" name="password" class="form-control"
                                       autocomplete="current-password" required>
                                <button type="button" class="btn btn-outline-secondary"
                                        data-toggle-password="#password" aria-label="Tampilkan password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label for="remember" class="form-check-label">Ingat saya</label>
                        </div>

                        <button class="btn btn-brand w-100">Masuk</button>
                    </form>

                    <p class="small text-muted mt-3 mb-0">
                        Mahasiswa baru? <a href="{{ route('register') }}">Daftar akun</a>.
                        Lupa password? Hubungi admin atau operator jurusan untuk mengatur ulang.
                    </p>
                </div>
            </div>
        </div>

        {{-- Informasi singkat --}}
        <div class="col-lg-7 order-2 order-lg-1">
            <h1 class="h3 fw-bold text-brand">Pengajuan Surat Jurusan Teknik Informatika</h1>
            <p class="text-secondary">
                Ajukan surat pengantar observasi, pengambilan data, dan penelitian secara online,
                pantau statusnya, lalu cetak setelah ditandatangani ketua jurusan.
            </p>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold">Alur pengajuan</h2>
                    <ol class="small text-secondary ps-3">
                        <li>Daftar akun mahasiswa, lalu masuk.</li>
                        <li>Pilih jenis surat dan isi datanya.</li>
                        <li>Operator memeriksa, ketua jurusan menandatangani.</li>
                        <li>Cetak surat setelah statusnya ditandatangani.</li>
                    </ol>

                    <h2 class="h6 fw-bold mt-3">Jenis surat tersedia</h2>
                    <ul class="small text-secondary ps-3">
                        @forelse ($templates as $template)
                            <li>{{ $template->nama }}</li>
                        @empty
                            <li>Belum ada jenis surat yang tersedia.</li>
                        @endforelse
                    </ul>

                    <h2 class="h6 fw-bold mt-3">Layanan</h2>
                    <ul class="list-unstyled small text-secondary mb-0">
                        <li><i class="bi bi-clock me-2"></i>Jam layanan {{ $layanan['jam_mulai'] }} sampai {{ $layanan['jam_selesai'] }}</li>
                        <li><i class="bi bi-hourglass-split me-2"></i>Estimasi proses {{ $layanan['estimasi'] }} hari kerja</li>
                        <li><i class="bi bi-calendar-check me-2"></i>Batas pengambilan surat {{ $layanan['batas'] }} hari</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection