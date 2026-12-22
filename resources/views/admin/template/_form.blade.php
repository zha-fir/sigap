@csrf

@php $edit = isset($template); @endphp

<div class="mb-3">
    <label for="nama" class="form-label">Nama template</label>
    <input type="text" id="nama" name="nama" value="{{ old('nama', $template->nama ?? '') }}"
        class="form-control @error('nama') is-invalid @enderror" required>
    @error('nama')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="jenis_surat_id" class="form-label">Jenis surat</label>
    @if ($edit)
        <input type="text" class="form-control" value="{{ $template->jenisSurat->nama }}" disabled>
        <div class="form-text">Jenis surat tidak dapat diubah setelah template dibuat.</div>
    @else
        <select id="jenis_surat_id" name="jenis_surat_id"
            class="form-select @error('jenis_surat_id') is-invalid @enderror" required>
            <option value="">Pilih...</option>
            @foreach ($jenisSurats as $jenis)
                <option value="{{ $jenis->id }}" @selected(old('jenis_surat_id') == $jenis->id)>
                    {{ $jenis->nama }} ({{ $jenis->kode }})
                </option>
            @endforeach
        </select>
        @error('jenis_surat_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    @endif
</div>

<div class="mb-3">
    <label for="isi_template" class="form-label">Isi template surat</label>

    <div class="mb-2">
        <div class="small fw-semibold text-muted mb-1">Placeholder sistem</div>
        <div class="d-flex flex-wrap gap-1">
            @foreach (['kop_surat', 'nomor_surat', 'tanggal_surat', 'data_mahasiswa', 'daftar_anggota', 'program_studi', 'nama_kajur', 'nip_kajur', 'ttd_kajur'] as $ph)
                <button type="button" class="btn btn-sm btn-outline-secondary btn-placeholder"
                    data-placeholder="[[{{ $ph }}]]">[[{{ $ph }}]]</button>
            @endforeach
        </div>
    </div>

    @if ($edit && $template->fields->isNotEmpty())
        <div class="mb-2">
            <div class="small fw-semibold text-muted mb-1">Placeholder field isian</div>
            <div class="d-flex flex-wrap gap-1">
                @foreach ($template->fields as $field)
                    <button type="button" class="btn btn-sm btn-outline-primary btn-placeholder"
                        data-placeholder="[[{{ $field->key }}]]"
                        title="{{ $field->label }}">[[{{ $field->key }}]]</button>
                @endforeach
            </div>
        </div>
    @endif

    @unless ($edit)
        <div class="mb-2">
            <button type="button" id="btn-contoh-format" class="btn btn-sm btn-outline-success">
                Muat contoh format surat
            </button>
        </div>
    @endunless

    <textarea id="isi_template" name="isi_template" rows="16"
        class="form-control @error('isi_template') is-invalid @enderror">{{ old('isi_template', $template->isi_template ?? '') }}</textarea>
    @error('isi_template')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    <div class="form-text">
        Letakkan <strong>[[kop_surat]]</strong> di baris paling atas agar kop resmi tampil otomatis.
        Jika menyalin dari dokumen surat asli, salin isinya saja tanpa kop dokumen tersebut,
        lalu tempel sebagai teks biasa dengan <strong>Ctrl+Shift+V</strong> dan ganti data yang
        berubah dengan placeholder. Tombol <strong>&lt;/&gt;</strong> pada toolbar untuk melihat HTML mentah.
    </div>
</div>

<div class="form-check mb-3">
    <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input"
        @checked(old('is_active', $template->is_active ?? true))>
    <label for="is_active" class="form-check-label">Aktif (dapat dipilih mahasiswa)</label>
</div>

<button class="btn btn-primary">Simpan Template</button>
<a href="{{ route('admin.template.index') }}" class="btn btn-link">Batal</a>

@pushOnce('styles')
    <link href="{{ asset('vendor/summernote/summernote-bs5.min.css') }}" rel="stylesheet">
@endPushOnce

@pushOnce('scripts')
    <script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('vendor/summernote/summernote-bs5.min.js') }}"></script>
    <script src="{{ asset('vendor/summernote/lang/summernote-id-ID.min.js') }}"></script>
    <script>
        $(function() {
            const editor = $('#isi_template');

            editor.summernote({
                lang: 'id-ID',
                height: 420,
                placeholder: 'Tulis isi surat di sini...',
                disableDragAndDrop: true,
                fontSizes: ['10', '11', '12', '14', '16', '18'],
                fontSizeUnits: ['pt'],
                toolbar: [
                    ['style', ['style']],
                    ['fontsize', ['fontsize']],
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['insert', ['table', 'hr']],
                    ['view', ['codeview', 'undo', 'redo']],
                ],
                callbacks: {
                    onImageUpload: function() {
                        alert('Gambar tidak dapat dimasukkan ke template surat.');
                    }
                }
            });

            document.querySelectorAll('.note-editor [data-toggle="dropdown"]').forEach(function(tombol) {
                tombol.setAttribute('data-bs-toggle', 'dropdown');
                tombol.removeAttribute('data-toggle');
            });

            document.querySelectorAll('.btn-placeholder').forEach(function(tombol) {
                tombol.addEventListener('click', function() {
                    editor.summernote('insertText', tombol.dataset.placeholder);
                    editor.summernote('focus');
                });
            });

            const tombolContoh = document.getElementById('btn-contoh-format');

            if (tombolContoh) {
                tombolContoh.addEventListener('click', function() {
                    const isiSekarang = editor.summernote('code')
                        .replace(/<[^>]*>/g, '')
                        .trim();

                    if (isiSekarang !== '' && !confirm(
                            'Isi editor akan diganti dengan contoh format surat. Lanjutkan?')) {
                        return;
                    }

                    editor.summernote('code', `
                        <p>[[kop_surat]]</p>
                        <p>Nomor: [[nomor_surat]]</p>
                        <p>Gorontalo, [[tanggal_surat]]</p>
                        <p>Yth. Koordinator Fakultas Teknik<br>Universitas Negeri Gorontalo<br>di tempat</p>
                        <p>Dengan hormat,</p>
                        <p>Yang bertanda tangan di bawah ini menerangkan bahwa mahasiswa berikut:</p>
                        <p>[[data_mahasiswa]]</p>
                        <p>Tulis keperluan surat di sini.</p>
                        <p>Demikian surat ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
                        <p>Ketua Jurusan [[program_studi]]</p>
                        <p>[[ttd_kajur]]</p>
                        <p><strong>[[nama_kajur]]</strong><br>NIP. [[nip_kajur]]</p>
                    `);

                    editor.summernote('focus');
                });
            }
        });
    </script>
@endPushOnce
