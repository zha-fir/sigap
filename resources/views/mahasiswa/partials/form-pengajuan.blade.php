@php
    $mhs = auth()->user()->mahasiswa;
    $isian = isset($pengajuan) ? $pengajuan->dataArray() : [];
    $dataPerKey = isset($pengajuan) ? $pengajuan->data->keyBy('key') : collect();
    $modeRevisi = isset($pengajuan) && $pengajuan->status === \App\StatusPengajuan::PerluRevisi;
    $fieldsTampil = $template->fields->reject(function ($f) {
        $key = strtolower((string) ($f->key ?? ''));
        $label = strtolower((string) ($f->label ?? ''));

        return in_array($key, ['kepada', 'ditujukan_kepada'], true)
            || str_contains($label, 'ditujukan kepada');
    });
    $jumlahFieldRevisi = $modeRevisi
        ? $pengajuan->data
            ->where('perlu_revisi', true)
            ->whereIn('key', $fieldsTampil->pluck('key'))
            ->count()
        : 0;
    $barisAnggota = old('anggota', isset($pengajuan)
        ? $pengajuan->anggotas->where('is_ketua', false)->map(fn ($a) => [
            'nama' => $a->nama, 'nim' => $a->nim, 'program_studi_id' => $a->program_studi_id,
        ])->values()->all()
        : []);
    $indexBerikut = $barisAnggota ? max(array_keys($barisAnggota)) + 1 : 0;
    $bisaAjukanBaru = (bool) ($infoLayanan['bisa_ajukan_baru'] ?? false);
    $terkunciKuota = ! $modeRevisi && ! $bisaAjukanBaru;
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @isset($method) @method($method) @endisset
    <input type="hidden" name="template_surat_id" value="{{ $template->id }}">

    @error('kuota')
        <div class="alert alert-danger">
            <i class="bi bi-lock-fill me-1"></i>{{ $message }}
        </div>
    @enderror

    @if ($errors->any() && ! $errors->has('kuota'))
        <div class="alert alert-danger">
            Data belum lengkap atau ada yang salah. Periksa kolom yang ditandai merah.
        </div>
    @endif

    @if ($terkunciKuota)
        <div class="alert alert-warning">
            <i class="bi bi-lock-fill me-1"></i>
            <strong>Pengajuan surat baru dikunci sementara</strong> karena sisa kuota Operator saat ini <strong>0</strong>.
            Kamu tetap dapat menyimpan sebagai draft dan mengirimkannya setelah kuota dibuka kembali.
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-semibold">Data Isian</span>
            @if ($modeRevisi && $jumlahFieldRevisi > 0)
                <span class="badge text-bg-warning">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    {{ $jumlahFieldRevisi }} bagian ditandai perlu direvisi
                </span>
            @endif
        </div>
        <div class="card-body">
            @foreach ($fieldsTampil as $f)
                @php
                    $name = "isian[{$f->key}]";
                    $err = "isian.{$f->key}";
                    $nilai = old($err, $isian[$f->key] ?? '');
                    $dataField = $dataPerKey->get($f->key);
                    $perluRevisi = $modeRevisi && (bool) ($dataField?->perlu_revisi ?? false);
                    $catatanField = $perluRevisi ? $dataField?->catatan_revisi : null;
                    $kelasInputRevisi = $perluRevisi && ! $errors->has($err)
                        ? 'border-warning bg-white'
                        : '';
                @endphp
                <div class="mb-3 {{ $perluRevisi ? 'p-3 rounded-3 border border-2 border-warning bg-warning-subtle' : '' }}">
                    <label class="form-label d-flex align-items-center flex-wrap gap-2 {{ $perluRevisi ? 'fw-semibold text-warning-emphasis' : '' }}">
                        <span>
                            {{ $f->label }}
                            @if ($f->is_required)<span class="text-danger">*</span>@endif
                        </span>
                        @if ($perluRevisi)
                            <span class="badge text-bg-warning">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>Perlu Direvisi
                            </span>
                        @endif
                    </label>

                    @if ($f->tipe === 'textarea')
                        <textarea name="{{ $name }}" rows="3"
                                  class="form-control {{ $kelasInputRevisi }} @error($err) is-invalid @enderror">{{ $nilai }}</textarea>
                    @elseif ($f->tipe === 'date')
                        <input type="date" name="{{ $name }}" value="{{ $nilai }}"
                               class="form-control {{ $kelasInputRevisi }} @error($err) is-invalid @enderror">
                    @elseif ($f->tipe === 'select' && $f->opsi)
                        <select name="{{ $name }}" class="form-select {{ $kelasInputRevisi }} @error($err) is-invalid @enderror">
                            <option value="">-- Pilih --</option>
                            @foreach ($f->opsi as $o)
                                <option value="{{ $o }}" @selected((string) $nilai === (string) $o)>{{ $o }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" name="{{ $name }}" value="{{ $nilai }}"
                               class="form-control {{ $kelasInputRevisi }} @error($err) is-invalid @enderror">
                    @endif

                    @error($err)<div class="invalid-feedback">{{ $message }}</div>@enderror

                    @if ($perluRevisi)
                        <div class="small text-warning-emphasis mt-2">
                            <i class="bi bi-chat-left-text-fill me-1"></i>
                            @if ($catatanField)
                                <strong>Catatan Operator:</strong> {{ $catatanField }}
                            @else
                                Bagian ini ditandai oleh Operator untuk diperbaiki.
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @if ($template->perluAnggota())
    <div class="card mb-3">
        <div class="card-header fw-semibold">Anggota Kelompok</div>
        <div class="card-body">
            <p class="text-muted small mb-2">Kamu otomatis menjadi ketua kelompok. Tambahkan anggota lain jika ada.</p>

            <div class="row g-2 mb-2">
                <div class="col-md-4"><input class="form-control" value="{{ auth()->user()->name }}" disabled></div>
                <div class="col-md-3"><input class="form-control" value="{{ $mhs->nim }}" disabled></div>
                <div class="col-md-4"><input class="form-control" value="{{ $mhs->programStudi->nama ?? '-' }}" disabled></div>
                <div class="col-md-1 d-flex align-items-center"><span class="badge text-bg-primary">Ketua</span></div>
            </div>

            <div id="anggota-wrapper">
                @foreach ($barisAnggota as $i => $a)
                    @include('mahasiswa.partials.baris-anggota', ['i' => $i, 'a' => $a])
                @endforeach
            </div>

            <button type="button" id="btn-tambah-anggota" class="btn btn-sm btn-outline-primary mt-2">
                <i class="bi bi-plus-lg me-1"></i>Tambah Anggota
            </button>
        </div>
    </div>
    @endif

    <div class="d-flex flex-wrap gap-2 mb-4">
        {{-- BARU: Batal kembali ke dashboard kalau dibuka dari dashboard --}}
        <a href="{{ request('dari') === 'dashboard' ? route('mahasiswa.dashboard') : route('mahasiswa.pengajuan.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" name="aksi" value="draft" class="btn btn-secondary">
            {{ $modeRevisi ? 'Simpan Perubahan' : 'Simpan Draft' }}
        </button>
        @if ($terkunciKuota)
            <button type="button"
                    class="btn btn-secondary"
                    disabled
                    title="Sisa kuota layanan saat ini 0. Pengajuan surat baru dikunci sementara.">
                <i class="bi bi-lock me-1"></i>Ajukan (Kuota Habis)
            </button>
        @else
            <button type="submit" name="aksi" value="ajukan" class="btn btn-primary"
                    onclick="return confirm('{{ $modeRevisi ? 'Kirim ulang perbaikan ke operator? Pengajuan akan mendapatkan nomor antrian baru dan berstatus Sudah Diperbaiki.' : 'Kirim pengajuan ke operator? Setelah dikirim, pengajuan akan mendapatkan nomor antrian dan tidak bisa diubah kecuali diminta revisi.' }}')">
                <i class="bi bi-send me-1"></i>{{ $modeRevisi ? 'Kirim Ulang Revisi' : 'Ajukan' }}
            </button>
        @endif
    </div>
</form>

@if ($template->perluAnggota())
<template id="anggota-template">
    @include('mahasiswa.partials.baris-anggota', ['i' => '__INDEX__', 'a' => []])
</template>

<script>
    (function () {
        const wrapper = document.getElementById('anggota-wrapper');
        const cetakan = document.getElementById('anggota-template').innerHTML;
        let index = {{ $indexBerikut }};

        document.getElementById('btn-tambah-anggota').addEventListener('click', function () {
            wrapper.insertAdjacentHTML('beforeend', cetakan.replaceAll('__INDEX__', index++));
        });

        wrapper.addEventListener('click', function (e) {
            const tombol = e.target.closest('.btn-hapus-anggota');
            if (tombol) {
                tombol.closest('.baris-anggota').remove();
            }
        });
    })();
</script>
@endif