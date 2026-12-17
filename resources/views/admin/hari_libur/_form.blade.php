@csrf

<div class="mb-3">
    <label for="tanggal" class="form-label">Tanggal</label>
    <input type="date" id="tanggal" name="tanggal"
           value="{{ old('tanggal', isset($hariLibur) ? $hariLibur->tanggal->format('Y-m-d') : '') }}"
           class="form-control @error('tanggal') is-invalid @enderror" required>
    @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
    <div class="form-text">Satu tanggal hanya bisa diisi satu kali.</div>
</div>

<div class="mb-3">
    <label for="keterangan" class="form-label">Keterangan</label>
    <input type="text" id="keterangan" name="keterangan"
           value="{{ old('keterangan', $hariLibur->keterangan ?? '') }}"
           class="form-control @error('keterangan') is-invalid @enderror" required>
    @error('keterangan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    <div class="form-text">Contoh: Libur nasional, Cuti bersama, Libur semester.</div>
</div>

<button class="btn btn-primary">Simpan</button>
<a href="{{ route('admin.hari-libur.index') }}" class="btn btn-link">Batal</a>