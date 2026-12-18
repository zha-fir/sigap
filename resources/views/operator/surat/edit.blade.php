@extends('layouts.app')

@section('title', 'Buat Surat')

@section('content')

<style>
    .a4-viewport {
        background-color: #e9ecef;
        border-radius: 0.5rem;
        padding: 1.5rem;
        overflow-x: auto;
    }

    .a4-sheet {
        width: 210mm;
        min-height: 297mm;
        margin: 0 auto;
        padding: 20mm 25mm;
        background-color: #ffffff;
        box-shadow: 0 0.5rem 1.5rem rgba(15, 23, 42, 0.12);
        box-sizing: border-box;
        font-family: "Times New Roman", Times, serif;
        font-size: 12pt;
        line-height: 1.5;
        color: #000000;
    }

    .a4-sheet img {
        max-width: 100%;
        height: auto;
    }

    .a4-sheet-editing {
        box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.35), 0 0.5rem 1.5rem rgba(15, 23, 42, 0.12);
    }

    .a4-sheet-editing .sigap-locked-section {
        user-select: none;
        cursor: default;
        position: relative;
    }

    .a4-sheet-editing .sigap-editable-region,
    .a4-sheet-editing .sigap-editable-cell {
        outline: 1px dashed rgba(13, 110, 253, 0.3);
        outline-offset: 2px;
        border-radius: 2px;
        transition: outline-color 0.15s ease, background-color 0.15s ease;
    }

    .a4-sheet-editing .sigap-editable-region:hover,
    .a4-sheet-editing .sigap-editable-cell:hover {
        outline-color: rgba(13, 110, 253, 0.65);
    }

    .a4-sheet-editing .sigap-editable-region:focus,
    .a4-sheet-editing .sigap-editable-cell:focus {
        outline: 1.5px solid #0d6efd;
        background-color: rgba(13, 110, 253, 0.02);
    }

    .a4-sheet-editing .sigap-locked-placeholder {
        border-bottom: 1px dashed #0d6efd;
        background-color: rgba(13, 110, 253, 0.06);
        border-radius: 2px;
        padding: 0 2px;
        cursor: default;
        user-select: none;
    }

    .a4-sheet-editing .sigap-editable-nomor {
        display: inline-block;
        min-width: 140px;
        border-bottom: 1.5px solid #0d6efd;
        background-color: rgba(13, 110, 253, 0.08);
        border-radius: 2px;
        padding: 0 4px;
        cursor: text;
        outline: none;
    }

    .a4-sheet-editing .sigap-editable-nomor:empty::before {
        content: "(kosong)";
        color: #94a3b8;
    }

    .a4-sheet-editing .sigap-locked-block {
        outline: 1px dashed rgba(100, 116, 139, 0.45);
        outline-offset: 2px;
        background-color: rgba(248, 250, 252, 0.7);
        border-radius: 2px;
        cursor: default;
        user-select: none;
    }
</style>

<div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-3">
    <div>
        <h1 class="h4 mb-1">Buat Surat</h1>
        <p class="text-muted small mb-0">
            {{ $pengajuan->nomor_antrian ? 'Antrian #' . $pengajuan->nomor_antrian . ($pengajuan->antrian_tanggal ? ' (' . $pengajuan->antrian_tanggal->format('d-m-Y') . ')' : '') : $pengajuan->kode_tiket }} —
            {{ $pengajuan->mahasiswa?->user?->name ?? '-' }}
            ({{ $pengajuan->jenisSurat?->nama ?? '-' }})
        </p>
    </div>

    <a href="{{ route('operator.surat.buat') }}"
       class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        {{ $errors->first() }}
    </div>
@endif

@if(!($templateSiap ?? false))

    <div class="alert alert-info">
        Template surat belum tersedia atau belum aktif.
        Hubungi Admin untuk menyiapkan template.
    </div>

@else

    @php
        $tanggalDefault = old('tanggal_surat', $pengajuan->surat?->tanggal_surat?->format('Y-m-d') ?? now()->format('Y-m-d'));
        $nomorDefault = old('nomor_surat', $pengajuan->surat?->nomor_surat ?? '');
        $nomorTerisi = trim((string) ($pengajuan->surat?->nomor_surat ?? '')) !== '';
    @endphp

    <div class="card border-0 shadow-sm">
        {{-- Header Mode Pratinjau --}}
        <div id="preview-header"
             class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 px-3">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-semibold">Pratinjau Surat (A4)</span>
                @if($pengajuan->surat?->isi_surat)
                    <span class="badge text-bg-info">Draf Tersimpan</span>
                @else
                    <span class="badge text-bg-secondary">Dari Template</span>
                @endif
            </div>

            <small class="text-muted">
                Tanggal Surat:
                {{ ($pengajuan->surat?->tanggal_surat ?? now())->copy()->locale('id')->translatedFormat('d F Y') }}
            </small>
        </div>

        {{-- Header + Toolbar Mode Edit Visual --}}
        <div id="edit-header" class="card-header bg-white py-2 px-3 d-none">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-semibold">Edit Isi Surat</span>
                    <span class="badge text-bg-primary">Mode Visual Dokumen</span>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-2">
                    <label for="toolbar-nomor-surat" class="small text-muted mb-0 text-nowrap">
                        Nomor Surat:
                    </label>
                    <input type="text"
                           id="toolbar-nomor-surat"
                           class="form-control form-control-sm"
                           style="width: 220px;"
                           maxlength="255"
                           value="{{ $nomorDefault }}"
                           placeholder="Ketik nomor surat...">

                    <label for="toolbar-tanggal-surat" class="small text-muted mb-0 text-nowrap ms-2">
                        Tanggal Surat:
                    </label>
                    <input type="date"
                           id="toolbar-tanggal-surat"
                           class="form-control form-control-sm"
                           style="width: auto;"
                           value="{{ $tanggalDefault }}"
                           required>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 pt-2 border-top">
                <div class="btn-group btn-group-sm" role="group" aria-label="Format Teks">
                    <button type="button" class="btn btn-outline-secondary" data-cmd="bold" title="Tebal">
                        <i class="bi bi-type-bold"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-cmd="italic" title="Miring">
                        <i class="bi bi-type-italic"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-cmd="underline" title="Garis Bawah">
                        <i class="bi bi-type-underline"></i>
                    </button>
                </div>

                <div class="btn-group btn-group-sm" role="group" aria-label="Perataan Teks">
                    <button type="button" class="btn btn-outline-secondary" data-cmd="justifyLeft" title="Rata Kiri">
                        <i class="bi bi-text-left"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-cmd="justifyCenter" title="Rata Tengah">
                        <i class="bi bi-text-center"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-cmd="justifyRight" title="Rata Kanan">
                        <i class="bi bi-text-right"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-cmd="justifyFull" title="Rata Kiri-Kanan">
                        <i class="bi bi-justify"></i>
                    </button>
                </div>

                <div class="btn-group btn-group-sm" role="group" aria-label="Riwayat Edit">
                    <button type="button" class="btn btn-outline-secondary" data-cmd="undo" title="Urungkan">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-cmd="redo" title="Ulangi">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                </div>

                <small class="text-muted ms-auto">
                    Klik teks surat untuk mengedit. Kop, tanda tangan, dan data otomatis dikunci.
                </small>
            </div>
        </div>

        {{-- Area Lembar A4 --}}
        <div class="card-body p-3">
            <div class="a4-viewport">
                <div id="preview-a4-sheet" class="a4-sheet">
                    {!! $isiSurat ?? '' !!}
                </div>

                <div id="editor-a4-sheet" class="a4-sheet a4-sheet-editing d-none">
                    {!! $isiEditor ?? '' !!}
                </div>
            </div>
        </div>

        {{-- Footer Mode Pratinjau --}}
        <div id="preview-footer"
             class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 px-3">
            <small class="text-muted">
                @if($nomorTerisi)
                    Periksa isi surat dan nomor surat sebelum mengirim ke Ketua Jurusan.
                @else
                    Simpan nomor surat manual terlebih dahulu sebelum mengirim ke Ketua Jurusan.
                @endif
            </small>

            <div class="d-flex align-items-center gap-2 ms-auto">
                <button type="button"
                        id="btn-masuk-edit"
                        class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil-square me-1"></i>Edit
                </button>

                @if(!($pejabatAktif ?? false))
                    <button type="button"
                            class="btn btn-sm btn-secondary"
                            disabled
                            title="Belum ada Kajur aktif untuk menerima surat.">
                        <i class="bi bi-send me-1"></i>Kirim ke Kajur
                    </button>
                @elseif(!$nomorTerisi)
                    <button type="button"
                            class="btn btn-sm btn-secondary"
                            disabled
                            title="Isi dan simpan nomor surat manual terlebih dahulu.">
                        <i class="bi bi-send me-1"></i>Kirim ke Kajur
                    </button>
                @else
                    <form method="POST"
                          action="{{ route('operator.pengajuan.surat.kirim', $pengajuan->id) }}"
                          class="m-0"
                          onsubmit="return confirm('Kirim surat ini ke Kajur?')">
                        @csrf

                        <button type="submit"
                                class="btn btn-sm btn-success">
                            <i class="bi bi-send me-1"></i>Kirim ke Kajur
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Footer Mode Edit Visual --}}
        <div id="edit-footer"
             class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 px-3 d-none">
            <small class="text-muted">
                Perubahan akan disimpan sebagai draf sebelum dikirim ke Ketua Jurusan.
            </small>

            <form id="form-simpan-surat"
                  method="POST"
                  action="{{ route('operator.pengajuan.surat.simpan', $pengajuan->id) }}"
                  class="d-flex align-items-center gap-2 ms-auto m-0">
                @csrf
                <input type="hidden" name="tanggal_surat" id="input-tanggal-surat" value="{{ $tanggalDefault }}">
                <input type="hidden" name="nomor_surat" id="input-nomor-surat" value="{{ $nomorDefault }}">
                <input type="hidden" name="isi_surat" id="input-isi-surat">

                <button type="button"
                        id="btn-batal-edit"
                        class="btn btn-sm btn-outline-secondary">
                    Batal
                </button>

                <button type="submit"
                        class="btn btn-sm btn-primary">
                    <i class="bi bi-save me-1"></i>Simpan Perubahan
                </button>
            </form>
        </div>
    </div>

    @if(!($pejabatAktif ?? false))
        <div class="alert alert-warning small mt-3 mb-0">
            Belum ada Kajur aktif untuk menerima surat. Hubungi Admin untuk mengaktifkan data pejabat Kajur.
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var previewHeader = document.getElementById('preview-header');
            var editHeader    = document.getElementById('edit-header');
            var previewSheet  = document.getElementById('preview-a4-sheet');
            var editorSheet   = document.getElementById('editor-a4-sheet');
            var previewFooter = document.getElementById('preview-footer');
            var editFooter    = document.getElementById('edit-footer');

            var btnMasukEdit  = document.getElementById('btn-masuk-edit');
            var btnBatalEdit  = document.getElementById('btn-batal-edit');
            var formSimpan    = document.getElementById('form-simpan-surat');

            var toolbarTanggal = document.getElementById('toolbar-tanggal-surat');
            var toolbarNomor   = document.getElementById('toolbar-nomor-surat');
            var inputTanggal   = document.getElementById('input-tanggal-surat');
            var inputNomor     = document.getElementById('input-nomor-surat');
            var inputIsiSurat  = document.getElementById('input-isi-surat');

            if (!editorSheet || !previewSheet || !formSimpan) {
                return;
            }

            var htmlEditorAwal = editorSheet.innerHTML;
            var tanggalAwal    = toolbarTanggal ? toolbarTanggal.value : '';
            var nomorAwal      = toolbarNomor ? toolbarNomor.value : '';
            var placeholderKosongNomor = '(ketik nomor surat)';
            var bulanIndonesia = [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];

            function apakahKop(el) {
                if (!el || el.nodeType !== 1) return false;
                if (el.querySelector('img[src*="logo-ung"]')) return true;
                var teks = (el.textContent || '').toUpperCase();
                return el.tagName === 'TABLE' && (
                    teks.indexOf('UNIVERSITAS NEGERI GORONTALO') !== -1 ||
                    teks.indexOf('KEMENTERIAN PENDIDIKAN') !== -1
                );
            }

            function apakahBlokTtd(el) {
                if (!el || el.nodeType !== 1) return false;
                return Boolean(
                    el.querySelector('[data-placeholder="[[ttd_kajur]]"]') ||
                    el.querySelector('[data-placeholder="[[nip_kajur]]"]')
                );
            }

            function hanyaPlaceholder(el) {
                var clone = el.cloneNode(true);
                clone.querySelectorAll('[data-placeholder]').forEach(function (ph) {
                    ph.remove();
                });
                return clone.textContent.replace(/\s+/g, '') === '';
            }

            function apakahDiDalamNomorEditable(node) {
                if (!node) return false;
                var el = node.nodeType === 1 ? node : node.parentElement;
                return Boolean(el && el.closest('[data-nomor-input]'));
            }

            function teksNomorBersih(teks) {
                var nilai = (teks || '').replace(/\u00a0/g, ' ').trim();
                if (nilai === placeholderKosongNomor || nilai === '(nomor surat belum diisi)' || nilai === '(nomor dibuat otomatis)') {
                    return '';
                }
                return nilai;
            }

            function sinkronNomorKeToolbar() {
                var elNomor = editorSheet.querySelector('[data-nomor-input]');
                if (!elNomor || !toolbarNomor) return;
                toolbarNomor.value = teksNomorBersih(elNomor.textContent);
            }

            function sinkronNomorKeLembar(nilai) {
                var bersih = (nilai || '').trim();
                editorSheet.querySelectorAll('[data-nomor-input]').forEach(function (el) {
                    el.textContent = bersih !== '' ? bersih : placeholderKosongNomor;
                });
            }

            function siapkanStrukturEditor() {
                var nodes = Array.prototype.slice.call(editorSheet.childNodes);
                var fragmen = document.createDocumentFragment();
                var grupEditable = null;
                var kunciBerikutnyaHr = false;

                function tutupGrup() {
                    if (grupEditable) {
                        fragmen.appendChild(grupEditable);
                        grupEditable = null;
                    }
                }

                nodes.forEach(function (node) {
                    if (node.nodeType === 3) {
                        if (!node.textContent.trim()) {
                            return;
                        }
                        var p = document.createElement('p');
                        p.textContent = node.textContent;
                        node = p;
                    }

                    if (node.nodeType !== 1) {
                        return;
                    }

                    if (apakahKop(node)) {
                        tutupGrup();
                        node.setAttribute('contenteditable', 'false');
                        node.setAttribute('data-sigap-locked', 'kop');
                        node.classList.add('sigap-locked-section');
                        fragmen.appendChild(node);
                        kunciBerikutnyaHr = true;
                        return;
                    }

                    if (kunciBerikutnyaHr && node.tagName === 'HR') {
                        tutupGrup();
                        node.setAttribute('contenteditable', 'false');
                        node.setAttribute('data-sigap-locked', 'kop');
                        node.classList.add('sigap-locked-section');
                        fragmen.appendChild(node);
                        kunciBerikutnyaHr = false;
                        return;
                    }
                    kunciBerikutnyaHr = false;

                    if (apakahBlokTtd(node)) {
                        tutupGrup();
                        node.setAttribute('contenteditable', 'false');
                        node.setAttribute('data-sigap-locked', 'ttd');
                        node.classList.add('sigap-locked-section');
                        fragmen.appendChild(node);
                        return;
                    }

                    if (node.hasAttribute('data-placeholder')) {
                        tutupGrup();
                        node.setAttribute('contenteditable', 'false');
                        node.setAttribute('data-sigap-locked', 'data');
                        fragmen.appendChild(node);
                        return;
                    }

                    if (node.tagName === 'TABLE') {
                        tutupGrup();
                        node.setAttribute('data-sigap-table', '1');
                        node.querySelectorAll('td, th').forEach(function (cell) {
                            if (hanyaPlaceholder(cell) && cell.querySelector('[data-placeholder]')) {
                                cell.setAttribute('contenteditable', 'false');
                                cell.classList.add('sigap-locked-cell');
                            } else {
                                cell.setAttribute('contenteditable', 'true');
                                cell.classList.add('sigap-editable-cell');
                            }
                        });
                        fragmen.appendChild(node);
                        return;
                    }

                    if (!grupEditable) {
                        grupEditable = document.createElement('div');
                        grupEditable.className = 'sigap-editable-region';
                        grupEditable.setAttribute('contenteditable', 'true');
                    }
                    grupEditable.appendChild(node);
                });

                tutupGrup();
                editorSheet.innerHTML = '';
                editorSheet.appendChild(fragmen);

                try {
                    document.execCommand('defaultParagraphSeparator', false, 'p');
                } catch (err) {}
            }

            function perbaruiTanggalVisual(nilaiIso) {
                if (!nilaiIso) return;
                var bagian = nilaiIso.split('-');
                if (bagian.length !== 3) return;
                var tahun = bagian[0];
                var bulan = parseInt(bagian[1], 10) - 1;
                var hari  = parseInt(bagian[2], 10);
                if (isNaN(bulan) || isNaN(hari) || !bulanIndonesia[bulan]) return;

                var teksTanggal = hari + ' ' + bulanIndonesia[bulan] + ' ' + tahun;
                editorSheet.querySelectorAll('[data-placeholder="[[tanggal_surat]]"]').forEach(function (el) {
                    el.textContent = teksTanggal;
                });
            }

            function seleksiMenyentuhPlaceholder(range) {
                if (!range) return false;
                if (!range.collapsed) {
                    var frag = range.cloneContents();
                    return Boolean(frag.querySelector && frag.querySelector('[data-placeholder]'));
                }
                return false;
            }

            function nodePlaceholderTerdekat(node) {
                if (!node) return null;
                var el = node.nodeType === 1 ? node : node.parentElement;
                return el ? el.closest('[data-placeholder]') : null;
            }

            function cekHapusPlaceholder(e) {
                var sel = window.getSelection();
                if (!sel || sel.rangeCount === 0) return false;
                var range = sel.getRangeAt(0);

                if (apakahDiDalamNomorEditable(range.startContainer) && apakahDiDalamNomorEditable(range.endContainer)) {
                    if (range.collapsed && e.key === 'Backspace') {
                        var elNomor = nodePlaceholderTerdekat(range.startContainer);
                        if (elNomor && range.startOffset === 0 && (range.startContainer === elNomor || range.startContainer === elNomor.firstChild)) {
                            return true;
                        }
                    }
                    return false;
                }

                if (!range.collapsed) {
                    if (seleksiMenyentuhPlaceholder(range)) {
                        return true;
                    }
                    return Boolean(
                        nodePlaceholderTerdekat(range.startContainer) ||
                        nodePlaceholderTerdekat(range.endContainer)
                    );
                }

                var kontainer = range.startContainer;
                var offset    = range.startOffset;

                if (e.key === 'Backspace') {
                    if (kontainer.nodeType === 3 && offset === 0) {
                        var prev = kontainer.previousSibling;
                        if (prev && prev.nodeType === 1 && prev.hasAttribute('data-placeholder')) {
                            return true;
                        }
                    } else if (kontainer.nodeType === 1 && offset > 0) {
                        var prevChild = kontainer.childNodes[offset - 1];
                        if (prevChild && prevChild.nodeType === 1 && prevChild.hasAttribute('data-placeholder')) {
                            return true;
                        }
                    }
                }

                if (e.key === 'Delete') {
                    if (kontainer.nodeType === 3 && offset === kontainer.textContent.length) {
                        var next = kontainer.nextSibling;
                        if (next && next.nodeType === 1 && next.hasAttribute('data-placeholder')) {
                            return true;
                        }
                    } else if (kontainer.nodeType === 1 && offset < kontainer.childNodes.length) {
                        var nextChild = kontainer.childNodes[offset];
                        if (nextChild && nextChild.nodeType === 1 && nextChild.hasAttribute('data-placeholder')) {
                            return true;
                        }
                    }
                }

                return false;
            }

            editorSheet.addEventListener('keydown', function (e) {
                var sel = window.getSelection();
                var fokus = sel && sel.anchorNode ? sel.anchorNode : null;

                if (e.key === 'Enter' && apakahDiDalamNomorEditable(fokus)) {
                    e.preventDefault();
                    return;
                }

                if (e.key === 'Enter') {
                    var cell = fokus ? (fokus.nodeType === 1 ? fokus : fokus.parentElement)?.closest('.sigap-editable-cell') : null;
                    if (cell) {
                        e.preventDefault();
                        document.execCommand('insertLineBreak');
                        return;
                    }
                }

                if (e.key === 'Backspace' || e.key === 'Delete') {
                    if (cekHapusPlaceholder(e)) {
                        e.preventDefault();
                    }
                }
            });

            editorSheet.addEventListener('input', function (e) {
                var target = e.target;
                if (target && target.nodeType === 1 && target.closest && target.closest('[data-nomor-input]')) {
                    sinkronNomorKeToolbar();
                } else {
                    var sel = window.getSelection();
                    if (sel && sel.anchorNode && apakahDiDalamNomorEditable(sel.anchorNode)) {
                        sinkronNomorKeToolbar();
                    }
                }
            });

            editorSheet.addEventListener('focusin', function (e) {
                var elNomor = e.target && e.target.closest ? e.target.closest('[data-nomor-input]') : null;
                if (elNomor && teksNomorBersih(elNomor.textContent) === '') {
                    elNomor.textContent = '';
                }
            });

            editorSheet.addEventListener('focusout', function (e) {
                var elNomor = e.target && e.target.closest ? e.target.closest('[data-nomor-input]') : null;
                if (elNomor && teksNomorBersih(elNomor.textContent) === '') {
                    elNomor.textContent = placeholderKosongNomor;
                }
            });

            editorSheet.addEventListener('beforeinput', function (e) {
                var sel = window.getSelection();
                if (!sel || sel.rangeCount === 0) return;
                var range = sel.getRangeAt(0);
                if (!range.collapsed && seleksiMenyentuhPlaceholder(range)) {
                    e.preventDefault();
                }
            });

            editorSheet.addEventListener('paste', function (e) {
                e.preventDefault();
                var teks = (e.clipboardData || window.clipboardData).getData('text/plain');
                document.execCommand('insertText', false, teks);
            });

            document.querySelectorAll('#edit-header [data-cmd]').forEach(function (btn) {
                btn.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                });
                btn.addEventListener('click', function () {
                    document.execCommand(btn.getAttribute('data-cmd'), false, null);
                });
            });

            if (toolbarTanggal) {
                toolbarTanggal.addEventListener('change', function () {
                    if (inputTanggal) {
                        inputTanggal.value = toolbarTanggal.value;
                    }
                    perbaruiTanggalVisual(toolbarTanggal.value);
                });
            }

            if (toolbarNomor) {
                toolbarNomor.addEventListener('input', function () {
                    if (inputNomor) {
                        inputNomor.value = toolbarNomor.value;
                    }
                    sinkronNomorKeLembar(toolbarNomor.value);
                });
            }

            function bukaModeEdit() {
                siapkanStrukturEditor();
                if (toolbarTanggal) {
                    perbaruiTanggalVisual(toolbarTanggal.value);
                }
                if (toolbarNomor) {
                    sinkronNomorKeLembar(toolbarNomor.value);
                }
                previewHeader.classList.add('d-none');
                previewSheet.classList.add('d-none');
                previewFooter.classList.add('d-none');

                editHeader.classList.remove('d-none');
                editorSheet.classList.remove('d-none');
                editFooter.classList.remove('d-none');
            }

            function tutupModeEdit() {
                editorSheet.innerHTML = htmlEditorAwal;
                if (toolbarTanggal) {
                    toolbarTanggal.value = tanggalAwal;
                }
                if (inputTanggal) {
                    inputTanggal.value = tanggalAwal;
                }
                if (toolbarNomor) {
                    toolbarNomor.value = nomorAwal;
                }
                if (inputNomor) {
                    inputNomor.value = nomorAwal;
                }

                editHeader.classList.add('d-none');
                editorSheet.classList.add('d-none');
                editFooter.classList.add('d-none');

                previewHeader.classList.remove('d-none');
                previewSheet.classList.remove('d-none');
                previewFooter.classList.remove('d-none');
            }

            function serialisasiHtmlEditor() {
                var clone = editorSheet.cloneNode(true);

                clone.querySelectorAll('.sigap-editable-region').forEach(function (region) {
                    var parent = region.parentNode;
                    while (region.firstChild) {
                        parent.insertBefore(region.firstChild, region);
                    }
                    parent.removeChild(region);
                });

                clone.querySelectorAll('[data-placeholder]').forEach(function (ph) {
                    var token = ph.getAttribute('data-placeholder') || '';
                    ph.replaceWith(document.createTextNode(token));
                });

                var kelasEditor = [
                    'sigap-locked-section',
                    'sigap-locked-block',
                    'sigap-locked-placeholder',
                    'sigap-editable-nomor',
                    'sigap-locked-cell',
                    'sigap-editable-cell'
                ];

                clone.querySelectorAll('*').forEach(function (el) {
                    el.removeAttribute('contenteditable');
                    el.removeAttribute('data-sigap-locked');
                    el.removeAttribute('data-sigap-table');
                    el.removeAttribute('data-nomor-input');
                    if (
                        el.getAttribute('title') === 'Data otomatis dari sistem/mahasiswa' ||
                        el.getAttribute('title') === 'Klik untuk mengetik atau menghapus nomor surat'
                    ) {
                        el.removeAttribute('title');
                    }
                    kelasEditor.forEach(function (cls) {
                        el.classList.remove(cls);
                    });
                    if (el.hasAttribute('class') && el.getAttribute('class').trim() === '') {
                        el.removeAttribute('class');
                    }
                });

                return clone.innerHTML.trim();
            }

            if (btnMasukEdit) {
                btnMasukEdit.addEventListener('click', bukaModeEdit);
            }

            if (btnBatalEdit) {
                btnBatalEdit.addEventListener('click', tutupModeEdit);
            }

            formSimpan.addEventListener('submit', function () {
                if (toolbarTanggal && inputTanggal) {
                    inputTanggal.value = toolbarTanggal.value;
                }
                if (inputNomor) {
                    var elNomor = editorSheet.querySelector('[data-nomor-input]');
                    var nilaiNomor = toolbarNomor
                        ? toolbarNomor.value.trim()
                        : (elNomor ? teksNomorBersih(elNomor.textContent) : '');
                    inputNomor.value = nilaiNomor;
                }
                inputIsiSurat.value = serialisasiHtmlEditor();
            });

            @if($errors->has('tanggal_surat') || $errors->has('isi_surat') || $errors->has('nomor_surat'))
                bukaModeEdit();
            @endif
        });
    </script>

@endif

@endsection
