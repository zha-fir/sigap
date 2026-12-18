
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h2 class="h6 fw-semibold mb-2">Nomor Surat</h2>
        <p class="small text-muted mb-3">
            Isi atau ubah nomor di sini, bukan langsung pada
            teks yang terkunci di lembar A4.
            Nomor dapat dikosongkan selama surat masih draf.
        </p>

        <form method="POST"
              action="{{ route('operator.pengajuan.surat.nomor', $pengajuan->id) }}"
              class="row g-2 align-items-end">
            @csrf
            @method('PATCH')

            <div class="col-md-8">
                <label for="nomor-surat-manual"
                       class="form-label">
                    Nomor Surat
                </label>

                <input id="nomor-surat-manual"
                       type="text"
                       name="nomor_surat"
                       maxlength="255"
                       value="{{ old('nomor_surat', $pengajuan->surat?->nomor_surat ?? '') }}"
                       class="form-control @error('nomor_surat') is-invalid @enderror"
                       placeholder="Masukkan nomor sesuai ketentuan jurusan">

                @error('nomor_surat')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-primary flex-fill"
                        type="submit"
                        name="aksi"
                        value="simpan">
                    Simpan Nomor
                </button>

                <button class="btn btn-outline-danger"
                        type="submit"
                        name="aksi"
                        value="hapus"
                        onclick="return confirm('Kosongkan nomor surat pada draf ini?')">
                    Hapus Nomor
                </button>
            </div>
        </form>
    </div>
</div>
