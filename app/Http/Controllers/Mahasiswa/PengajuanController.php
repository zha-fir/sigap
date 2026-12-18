<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Mahasiswa\Concerns\MenyediakanInfoLayanan;
use App\Models\HariLibur;
use App\Models\LayananHarian;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\ProgramStudi;
use App\Models\RiwayatStatus;
use App\Models\TemplateSurat;
use App\Services\HariLayananService;
use App\Services\LayananHarianOperatorService;
use App\Services\PengajuanStatusService;
use App\StatusPengajuan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PengajuanController extends Controller
{
    use MenyediakanInfoLayanan;
    private function mahasiswa(): Mahasiswa
    {
        $mahasiswa = auth()->user()->mahasiswa;
        abort_if(! $mahasiswa, 403);

        return $mahasiswa;
    }

    private function mahasiswaId(): int
    {
        return (int) $this->mahasiswa()->id;
    }


    public function index(Request $request)
    {
        $statusAktif = StatusPengajuan::tryFrom((string) $request->query('status'));

        $pengajuans = Pengajuan::with(['jenisSurat', 'data'])
            ->where('mahasiswa_id', $this->mahasiswaId())
            ->when($statusAktif, fn($q) => $q->where('status', $statusAktif->value))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('mahasiswa.pengajuan.index', [
            'pengajuans' => $pengajuans,
            'statuses' => StatusPengajuan::cases(),
            'statusAktif' => $statusAktif,
            'infoLayanan' => $this->ambilInfoLayanan(),
        ]);
    }

    public function show(Pengajuan $pengajuan)
    {
        abort_if((int) $pengajuan->mahasiswa_id !== $this->mahasiswaId(), 403);

        $pengajuan->load([
            'jenisSurat',
            'templateSurat.fields',
            'data',
            'anggotas.programStudi',
            'lampirans',
            'riwayats.user',
        ]);

        $infoLayanan = $this->ambilInfoLayanan();
        $awalHariIniUtc = $infoLayanan['tanggal']->utc();
        $sudahDibukaHariIni = $pengajuan->dibuka_at !== null
            && $pengajuan->dibuka_at->gte($awalHariIniUtc);

        return view('mahasiswa.pengajuan.show', [
            'pengajuan' => $pengajuan,
            'infoLayanan' => $infoLayanan,
            'sudahDibukaHariIni' => $sudahDibukaHariIni,
        ]);
    }


    public function create(Request $request)
    {
        $mahasiswa = $this->mahasiswa();

        $templates = $this->templateAktif()->orderBy('id')->get();
        $template = $templates->firstWhere('id', (int) $request->query('template')) ?? $templates->first();

        return view('mahasiswa.pengajuan.create', [
            'mahasiswa' => $mahasiswa,
            'templates' => $templates,
            'template' => $template,
            'programStudis' => ProgramStudi::orderBy('nama')->get(),
            'infoLayanan' => $this->ambilInfoLayanan(),
        ]);
    }

    public function store(Request $request)
    {
        $mahasiswa = $this->mahasiswa();
        $template = $this->templateAktif()->findOrFail($request->input('template_surat_id'));
        $ajukan = $request->input('aksi') === 'ajukan';

        $request->validate(
            $this->aturan($template, $ajukan),
            $this->pesan(),
            $this->atribut($template)
        );

        if ($ajukan && ! ($this->ambilInfoLayanan()['bisa_ajukan_baru'] ?? false)) {
            throw ValidationException::withMessages([
                'kuota' => 'Sisa kuota layanan Operator saat ini 0. Pengajuan surat baru dikunci hingga kuota tersedia kembali.',
            ]);
        }

        $anggota = $template->perluAnggota()
            ? $this->ambilAnggota($request, $mahasiswa)
            : [];

        $pengajuan = DB::transaction(function () use ($request, $template, $mahasiswa, $anggota, $ajukan) {
            $pengajuan = Pengajuan::create([
                'kode_tiket' => $this->buatKodeTiket(),
                'mahasiswa_id' => $mahasiswa->id,
                'jenis_surat_id' => $template->jenis_surat_id,
                'template_surat_id' => $template->id,
                'status' => StatusPengajuan::Draft,
            ]);

            RiwayatStatus::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => null,
                'status_ke' => StatusPengajuan::Draft->value,
                'user_id' => auth()->id(),
                'catatan' => 'Draft dibuat',
            ]);

            $this->simpanIsi($pengajuan, $template, $request, $mahasiswa, $anggota);

            if ($ajukan) {
                $this->kirim($pengajuan);
            }

            return $pengajuan;
        });

        return redirect()
            ->route('mahasiswa.pengajuan.show', $pengajuan)
            ->with(
                'success',
                $ajukan
                    ? 'Pengajuan berhasil dikirim ke operator. Nomor antrian kamu: ' . $pengajuan->labelAntrian() . '.'
                    : 'Draft berhasil disimpan.'
            );
    }

    public function edit(Pengajuan $pengajuan)
    {
        $this->izinkanEdit($pengajuan);

        $pengajuan->load(['templateSurat.fields', 'templateSurat.jenisSurat', 'data', 'anggotas', 'lampirans']);

        return view('mahasiswa.pengajuan.edit', [
            'pengajuan' => $pengajuan,
            'template' => $pengajuan->templateSurat,
            'programStudis' => ProgramStudi::orderBy('nama')->get(),
            'infoLayanan' => $this->ambilInfoLayanan(),
        ]);
    }

    public function update(Request $request, Pengajuan $pengajuan)
    {
        $this->izinkanEdit($pengajuan);

        $mahasiswa = $this->mahasiswa();
        $template = $pengajuan->templateSurat()->with('fields')->firstOrFail();
        $ajukan = $request->input('aksi') === 'ajukan';
        $dariRevisi = $pengajuan->status === StatusPengajuan::PerluRevisi;

        $request->validate(
            $this->aturan($template, $ajukan),
            $this->pesan(),
            $this->atribut($template)
        );

        if ($ajukan && ! $dariRevisi && ! ($this->ambilInfoLayanan()['bisa_ajukan_baru'] ?? false)) {
            throw ValidationException::withMessages([
                'kuota' => 'Sisa kuota layanan Operator saat ini 0. Pengajuan surat baru dikunci hingga kuota tersedia kembali.',
            ]);
        }

        $anggota = $template->perluAnggota()
            ? $this->ambilAnggota($request, $mahasiswa)
            : [];

        DB::transaction(function () use ($request, $template, $mahasiswa, $anggota, $ajukan, $pengajuan) {
            $this->simpanIsi($pengajuan, $template, $request, $mahasiswa, $anggota);

            if ($ajukan) {
                $this->kirim($pengajuan);
            }
        });

        $pengajuan->refresh();

        $asal = in_array($request->query('dari'), ['dashboard', 'notifikasi'], true)
            ? $request->query('dari')
            : null;

        $pesanSukses = match (true) {
            $ajukan && $dariRevisi => 'Perbaikan berhasil dikirim ulang ke operator. Nomor antrian baru kamu: ' . $pengajuan->labelAntrian() . '.',
            $ajukan => 'Pengajuan berhasil dikirim ke operator. Nomor antrian kamu: ' . $pengajuan->labelAntrian() . '.',
            default => 'Perubahan berhasil disimpan.',
        };

        return redirect()
            ->route('mahasiswa.pengajuan.show', ['pengajuan' => $pengajuan, 'dari' => $asal])
            ->with('success', $pesanSukses);
    }

    private function izinkanEdit(Pengajuan $pengajuan): void
    {
        abort_if((int) $pengajuan->mahasiswa_id !== $this->mahasiswaId(), 403);
        abort_unless(
            in_array($pengajuan->status, [StatusPengajuan::Draft, StatusPengajuan::PerluRevisi], true),
            403
        );
    }

    private function templateAktif()
    {
        return TemplateSurat::where('is_active', true)
            ->whereHas('jenisSurat', fn($q) => $q->where('is_active', true))
            ->with(['fields', 'jenisSurat']);
    }


    private function buatKodeTiket(): string
    {
        $awalan = 'PJ-' . now()->format('Ymd') . '-';

        $terakhir = Pengajuan::where('kode_tiket', 'like', $awalan . '%')
            ->lockForUpdate()
            ->orderByDesc('kode_tiket')
            ->value('kode_tiket');

        $nomor = $terakhir ? ((int) Str::afterLast($terakhir, '-')) + 1 : 1;

        return $awalan . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);
    }

    private function adalahFieldTersembunyiMahasiswa(object $field): bool
    {
        $key = strtolower((string) ($field->key ?? ''));
        $label = strtolower((string) ($field->label ?? ''));

        return in_array($key, ['kepada', 'ditujukan_kepada'], true)
            || str_contains($label, 'ditujukan kepada');
    }

    private function aturan(TemplateSurat $template, bool $ajukan): array
    {
        $aturan = [
            'isian' => ['nullable', 'array'],
            'anggota' => ['nullable', 'array', 'max:20'],
            'anggota.*.nama' => ['nullable', 'string', 'max:255'],
            'anggota.*.nim' => ['nullable', 'string', 'max:20'],
            'anggota.*.program_studi_id' => ['nullable', 'exists:program_studis,id'],
        ];

        foreach ($template->fields as $f) {
            if ($this->adalahFieldTersembunyiMahasiswa($f)) {
                continue;
            }

            $dasar = [($ajukan && $f->is_required) ? 'required' : 'nullable'];

            $jenis = match ($f->tipe) {
                'date' => ['date'],
                'textarea' => ['string', 'max:2000'],
                'select' => $f->opsi ? [Rule::in($f->opsi)] : ['string', 'max:255'],
                default => ['string', 'max:255'],
            };

            if ($f->key === 'tanggal_selesai' && $template->fields->contains('key', 'tanggal_mulai')) {
                $jenis[] = 'after_or_equal:isian.tanggal_mulai';
            }

            $aturan["isian.{$f->key}"] = array_merge($dasar, $jenis);
        }

        return $aturan;
    }

    private function pesan(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'array' => ':attribute tidak valid.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'in' => ':attribute tidak valid.',
            'after_or_equal' => ':attribute tidak boleh sebelum tanggal mulai.',
            'exists' => ':attribute tidak valid.',
            'file' => ':attribute harus berupa file.',
            'uploaded' => ':attribute gagal diunggah (ukuran terlalu besar).',
            'mimes' => ':attribute harus berformat: :values.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.file' => ':attribute maksimal :max KB.',
            'max.array' => ':attribute maksimal :max item.',
        ];
    }

    private function atribut(TemplateSurat $template): array
    {
        $atribut = [
            'anggota.*.nama' => 'Nama anggota',
            'anggota.*.nim' => 'NIM anggota',
            'anggota.*.program_studi_id' => 'Program studi anggota',
        ];

        foreach ($template->fields as $f) {
            if ($this->adalahFieldTersembunyiMahasiswa($f)) {
                continue;
            }

            $atribut["isian.{$f->key}"] = $f->label;
        }

        return $atribut;
    }

    private function ambilAnggota(Request $request, Mahasiswa $mahasiswa): array
    {
        $baris = [];
        $galat = [];
        $nimTerpakai = [$mahasiswa->nim];

        foreach ((array) $request->input('anggota', []) as $i => $a) {
            $nama = trim((string) ($a['nama'] ?? ''));
            $nim = trim((string) ($a['nim'] ?? ''));

            if ($nama === '' && $nim === '') {
                continue;
            }
            if ($nama === '') {
                $galat["anggota.$i.nama"] = 'Nama anggota wajib diisi.';
            }
            if ($nim === '') {
                $galat["anggota.$i.nim"] = 'NIM anggota wajib diisi.';
            } elseif (in_array($nim, $nimTerpakai, true)) {
                $galat["anggota.$i.nim"] = "NIM $nim sudah dipakai di kelompok ini.";
            }

            $nimTerpakai[] = $nim;
            $baris[] = [
                'nama' => $nama,
                'nim' => $nim,
                'program_studi_id' => $a['program_studi_id'] ?? null,
            ];
        }

        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        return $baris;
    }

    private function simpanIsi(Pengajuan $pengajuan, TemplateSurat $template, Request $request, Mahasiswa $mahasiswa, array $anggota): void
    {
        $isian = (array) $request->input('isian', []);
        foreach ($template->fields as $f) {
            if ($this->adalahFieldTersembunyiMahasiswa($f)) {
                $adaNilai = $pengajuan->data()->where('key', $f->key)->value('value');
                if ($adaNilai === null || trim((string) $adaNilai) === '') {
                    $pengajuan->data()->updateOrCreate(
                        ['key' => $f->key],
                        ['value' => 'Koordinator Fakultas Teknik UNG']
                    );
                }
                continue;
            }

            $pengajuan->data()->updateOrCreate(
                ['key' => $f->key],
                ['value' => $isian[$f->key] ?? null]
            );
        }

        $pengajuan->anggotas()->delete();
        $pengajuan->anggotas()->create([
            'nama' => auth()->user()->name,
            'nim' => $mahasiswa->nim,
            'program_studi_id' => $mahasiswa->program_studi_id,
            'is_ketua' => true,
        ]);
        foreach ($anggota as $a) {
            $pengajuan->anggotas()->create($a + ['is_ketua' => false]);
        }
    }

    private function kirim(Pengajuan $pengajuan): void
    {
        $dariRevisi = $pengajuan->status === StatusPengajuan::PerluRevisi;
        $tujuan = $dariRevisi
            ? StatusPengajuan::SudahDiperbaiki
            : StatusPengajuan::Diajukan;

        $waktuWita = Carbon::now(LayananHarianOperatorService::ZONA_WAKTU);
        $hariIni = $waktuWita->copy()->startOfDay();
        $awalUtc = $hariIni->copy()->utc();
        $akhirUtc = $hariIni->copy()->endOfDay()->utc();

        if (! $dariRevisi) {
            $hariLibur = HariLibur::whereDate('tanggal', $hariIni->toDateString())->exists();
            $layanan = LayananHarian::whereDate('tanggal', $hariIni->toDateString())
                ->lockForUpdate()
                ->first();

            $izinAktif = $layanan && $layanan->status_kehadiran === 'izin';
            $kuota = ($hariIni->isWeekend() || $hariLibur || $izinAktif)
                ? 0
                : (int) ($layanan?->kuota ?? 0);

            $terpakai = Pengajuan::whereBetween('dibuka_at', [$awalUtc, $akhirUtc])
                ->lockForUpdate()
                ->count();

            if ($kuota <= 0 || $terpakai >= $kuota) {
                throw ValidationException::withMessages([
                    'kuota' => 'Sisa kuota layanan Operator saat ini 0. Pengajuan surat baru dikunci hingga kuota tersedia kembali.',
                ]);
            }
        }

        $tanggalAntrian = app(HariLayananService::class)->tanggalAntrianUntuk($waktuWita);
        $tanggalAntrianStr = $tanggalAntrian->toDateString();

        $nomorTerakhir = Pengajuan::whereDate('antrian_tanggal', $tanggalAntrianStr)
            ->lockForUpdate()
            ->orderByDesc('nomor_antrian')
            ->value('nomor_antrian');

        $nomorAntrian = ((int) $nomorTerakhir) + 1;

        $pengajuan->update([
            'diajukan_at' => now(),
            'nomor_antrian' => $nomorAntrian,
            'antrian_tanggal' => $tanggalAntrianStr,
            'dibuka_at' => $dariRevisi ? $pengajuan->dibuka_at : now(),
        ]);

        $catatanRiwayat = $dariRevisi
            ? 'Perbaikan dikirim ulang (' . $pengajuan->labelAntrian() . ')'
            : 'Pengajuan dikirim (' . $pengajuan->labelAntrian() . ')';

        app(PengajuanStatusService::class)->ubah(
            $pengajuan,
            $tujuan,
            auth()->user(),
            $catatanRiwayat
        );
    }
}