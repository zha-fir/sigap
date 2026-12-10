@extends('layouts.app')

@section('title', 'Profil')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h1 class="h4 mb-1">Profil</h1>
            <span class="text-muted">Perbarui nama, nomor HP, atau password akunmu.</span>
        </div>
        <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            Data belum lengkap atau ada yang salah. Periksa kolom yang ditandai merah.
        </div>
    @endif

    <form method="POST" action="{{ route('mahasiswa.profil.update') }}">
        @csrf
        @method('PUT')

        <div class="row g-3">
            {{-- Data yang bisa diubah --}}
            <div class="col-lg-7">
                <div class="card mb-3">
                    <div class="card-header fw-semibold">Data Diri</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Nama <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}"
                                   class="form-control @error('name') is-invalid @enderror">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-0">
                            <label class="form-label">No. HP</label>
                            <input type="text" name="no_hp" value="{{ old('no_hp', $mahasiswa->no_hp) }}"
                                   class="form-control @error('no_hp') is-invalid @enderror">
                            @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header fw-semibold">Ganti Password</div>
                    <div class="card-body">
                        <p class="text-muted small">Kosongkan bagian ini kalau tidak ingin mengganti password.</p>

                        <div class="mb-3">
                            <label class="form-label">Password lama</label>
                            <input type="password" name="password_lama" autocomplete="current-password"
                                   class="form-control @error('password_lama') is-invalid @enderror">
                            @error('password_lama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password baru</label>
                            <input type="password" name="password" autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Minimal 8 karakter.</div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label">Konfirmasi password baru</label>
                            <input type="password" name="password_confirmation" autocomplete="new-password"
                                   class="form-control">
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 mb-4">
                    <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>Simpan Perubahan
                    </button>
                </div>
            </div>

            {{-- Data yang hanya ditampilkan --}}
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header fw-semibold">Data Akademik</div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Email</dt>
                            <dd class="col-sm-8">{{ $user->email }}</dd>

                            <dt class="col-sm-4">NIM</dt>
                            <dd class="col-sm-8">{{ $mahasiswa->nim }}</dd>

                            <dt class="col-sm-4">Program Studi</dt>
                            <dd class="col-sm-8">{{ $mahasiswa->programStudi->nama ?? '-' }}</dd>

                            <dt class="col-sm-4">Angkatan</dt>
                            <dd class="col-sm-8 mb-0">{{ $mahasiswa->angkatan ?? '-' }}</dd>
                        </dl>
                    </div>
                    <div class="card-footer small text-muted">
                        Email, NIM, program studi, dan angkatan tidak dapat diubah dari halaman ini.
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
