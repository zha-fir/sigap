@extends('layouts.public')

@section('title', 'Daftar')

@section('content')
<section class="container py-4 py-lg-5">
    <div class="row g-4 g-lg-5 align-items-start">

        {{-- Formulir: di ponsel tampil lebih dulu --}}
        <div class="col-lg-7 order-1 order-lg-2">
            <div class="card auth-card">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h4 fw-bold mb-1">Daftar Akun Mahasiswa</h1>
                    <p class="text-muted small mb-4">Data ini dipakai pada surat yang kamu ajukan, jadi isi dengan benar.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2 small" role="alert">
                            Periksa kembali isian yang bertanda merah.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register.store') }}">
                        @csrf

                        <h2 class="h6 text-brand text-uppercase mb-3">Data diri</h2>

                        <div class="mb-3">
                            <label for="name" class="form-label">Nama lengkap</label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}"
                                   class="form-control @error('name') is-invalid @enderror"
                                   autocomplete="name" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nim" class="form-label">NIM</label>
                                <input type="text" id="nim" name="nim" value="{{ old('nim') }}"
                                       class="form-control @error('nim') is-invalid @enderror"
                                       inputmode="numeric" required>
                                @error('nim') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="angkatan" class="form-label">Angkatan <small class="text-muted">(opsional)</small></label>
                                <input type="text" id="angkatan" name="angkatan" value="{{ old('angkatan') }}"
                                       class="form-control @error('angkatan') is-invalid @enderror"
                                       inputmode="numeric" maxlength="4" placeholder="contoh: 2022">
                                @error('angkatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="program_studi_id" class="form-label">Program studi</label>
                            <select id="program_studi_id" name="program_studi_id"
                                    class="form-select @error('program_studi_id') is-invalid @enderror" required>
                                <option value="">Pilih program studi...</option>
                                @foreach ($programStudis as $prodi)
                                    <option value="{{ $prodi->id }}" @selected(old('program_studi_id') == $prodi->id)>
                                        {{ $prodi->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('program_studi_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-4">
                            <label for="no_hp" class="form-label">No. HP <small class="text-muted">(opsional)</small></label>
                            <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp') }}"
                                   class="form-control @error('no_hp') is-invalid @enderror"
                                   inputmode="tel" autocomplete="tel">
                            @error('no_hp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <h2 class="h6 text-brand text-uppercase mb-3">Akun</h2>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}"
                                   class="form-control @error('email') is-invalid @enderror"
                                   autocomplete="email" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group has-validation">
                                <input type="password" id="password" name="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary"
                                        data-toggle-password="#password" aria-label="Tampilkan password">
                                    <i class="bi bi-eye"></i>
                                </button>
                                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-text">Minimal 8 karakter.</div>
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label">Konfirmasi password</label>
                            <div class="input-group">
                                <input type="password" id="password_confirmation" name="password_confirmation"
                                       class="form-control" autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary"
                                        data-toggle-password="#password_confirmation" aria-label="Tampilkan konfirmasi password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button class="btn btn-brand w-100 py-2">Daftar</button>
                    </form>

                    <p class="text-center mt-3 mb-0 small">
                        Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
                    </p>
                </div>
            </div>
        </div>

        {{-- Panel informasi --}}
        <div class="col-lg-5 order-2 order-lg-1">
            <span class="badge rounded-pill text-bg-light border text-brand mb-3">Khusus mahasiswa jurusan</span>

            <h2 class="hero-title hero-title-sm text-brand">
                Buat akun, <span class="text-accent">ajukan surat</span> tanpa antre
            </h2>

            <svg class="hero-underline my-3" viewBox="0 0 360 14" preserveAspectRatio="none" aria-hidden="true">
                <path d="M2 10 C 90 2, 200 2, 358 8" fill="none" stroke="#0b4f7c" stroke-width="4" stroke-linecap="round"/>
            </svg>

            <h3 class="h6 mt-4">Yang perlu disiapkan</h3>
            <ul class="list-unstyled small">
                @foreach (['NIM dan program studi', 'Email aktif untuk masuk ke sistem', 'Nomor HP yang dapat dihubungi'] as $butir)
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-accent me-2"></i>{{ $butir }}</li>
                @endforeach
            </ul>

            <h3 class="h6 mt-4">Setelah mendaftar</h3>
            <ol class="small text-secondary ps-3">
                <li>Kamu langsung masuk ke dashboard mahasiswa.</li>
                <li>Pilih jenis surat dan isi datanya.</li>
                <li>Pantau status pengajuan sampai surat siap dicetak.</li>
            </ol>

            <div class="alert alert-light border small mb-0">
                Akun operator, ketua jurusan, dan admin dibuat oleh admin jurusan, bukan lewat halaman ini.
            </div>
        </div>
    </div>
</section>
@endsection