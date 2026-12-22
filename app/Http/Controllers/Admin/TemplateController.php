<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\TemplateSurat;
use App\Services\SuratRenderer;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    // Daftar template
    public function index()
    {
        $templates = TemplateSurat::with('jenisSurat')
            ->withCount(['fields', 'pengajuans'])
            ->orderBy('nama')
            ->paginate(10);

        return view('admin.template.index', compact('templates'));
    }

    // Form tambah
    public function create()
    {
        return view('admin.template.create', [
            'jenisSurats' => JenisSurat::orderBy('nama')->get(),
        ]);
    }

    // Simpan template baru
    // Simpan template baru
    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis_surat_id' => ['required', 'exists:jenis_surats,id'],
            'nama'           => ['required', 'string', 'max:255'],
            'isi_template'   => $this->aturanIsiTemplate(),
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $template = TemplateSurat::create($data);

        return redirect()->route('admin.template.edit', $template)
            ->with('success', 'Template dibuat. Sekarang tambahkan field isian.');
    }

    // Form ubah + kelola field
    public function edit(TemplateSurat $template)
    {
        $template->load('fields');

        return view('admin.template.edit', [
            'template'          => $template,
            'placeholderSistem' => TemplateFieldController::PLACEHOLDER_SISTEM,
            'tipeField'         => TemplateFieldController::TIPE,
        ]);
    }

    // Simpan perubahan template (jenis surat tidak dapat diubah)
    // Simpan perubahan template (jenis surat tidak dapat diubah)
    public function update(Request $request, TemplateSurat $template)
    {
        $data = $request->validate([
            'nama'         => ['required', 'string', 'max:255'],
            'isi_template' => $this->aturanIsiTemplate(),
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $template->update($data);

        return redirect()->route('admin.template.edit', $template)
            ->with('success', 'Template berhasil diperbarui.');
    }

    // Isi template tidak boleh hanya berisi tag HTML kosong dari editor
    private function aturanIsiTemplate(): array
    {
        return [
            'required',
            'string',
            function (string $attribute, mixed $value, \Closure $fail): void {
                $teks = html_entity_decode(strip_tags((string) $value), ENT_QUOTES, 'UTF-8');
                $teks = str_replace("\xc2\xa0", ' ', $teks);

                if (trim($teks) === '') {
                    $fail('Isi template surat wajib diisi.');
                }
            },
        ];
    }

    // Pratinjau dengan data contoh
    public function pratinjau(TemplateSurat $template)
    {
        $template->load('fields', 'jenisSurat');

        $ganti = [];
        foreach ($template->fields as $field) {
            $contoh = match ($field->tipe) {
                'date'   => now()->addDays(7)->translatedFormat('d F Y'),
                'number' => '10',
                default  => '(contoh ' . $field->label . ')',
            };
            $ganti['[[' . $field->key . ']]'] = e($contoh);
        }

        $nomor = '(nomor surat diisi operator, contoh: 001/SPL/XI/2026)';

        $dataMahasiswa = '<table style="border-collapse:collapse;">'
            . '<tr><td style="width:150px;">Nama</td><td>: Mahasiswa Contoh Satu</td></tr>'
            . '<tr><td>NIM</td><td>: 000000001</td></tr>'
            . '<tr><td>Program Studi</td><td>: S1 Contoh Program Studi</td></tr></table>';

        $anggota = '<table style="border-collapse:collapse;margin-left:30px;">'
            . '<tr><td style="width:30px;">1.</td><td style="width:60%;">Mahasiswa Contoh Satu</td><td>NIM. 000000001</td></tr>'
            . '<tr><td>2.</td><td>Mahasiswa Contoh Dua</td><td>NIM. 000000002</td></tr></table>';

        $ganti += [
            '[[kop_surat]]'      => app(SuratRenderer::class)->kopSurat(),
            '[[nomor_surat]]'    => e($nomor),
            '[[tanggal_surat]]'  => now()->translatedFormat('j F Y'),
            '[[data_mahasiswa]]' => $dataMahasiswa,
            '[[daftar_anggota]]' => $anggota,
            '[[program_studi]]'  => 'S1 Contoh Program Studi',
            '[[nama_kajur]]'     => '(Nama Ketua Jurusan)',
            '[[nip_kajur]]'      => '(NIP)',
            '[[ttd_kajur]]'      => '<br><br><br>',
        ];

        $isi = strtr($template->isi_template, $ganti);

        // placeholder yang tidak dikenali (biasanya salah ketik)
        preg_match_all('/\[\[(.*?)\]\]/', $isi, $cocok);
        $tidakDikenal = array_unique($cocok[1]);

        return view('admin.template.pratinjau', compact('template', 'isi', 'tidakDikenal'));
    }
}