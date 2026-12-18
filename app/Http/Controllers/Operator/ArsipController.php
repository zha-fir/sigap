<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Operator\Concerns\FilterPengajuanOperator;
use App\Models\JenisSurat;
use App\Models\Pejabat;
use App\Models\Pengajuan;
use App\Models\ProgramStudi;
use App\Models\Surat;
use App\StatusPengajuan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArsipController extends Controller
{
    use FilterPengajuanOperator;

    public function index(Request $request)
    {
        $validated = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'program_studi_id' => [
                'nullable',
                'integer',
                Rule::exists('program_studis', 'id'),
            ],
            'jenis_surat_id' => [
                'nullable',
                'integer',
                Rule::exists('jenis_surats', 'id'),
            ],
            'angkatan' => ['nullable', 'string', 'max:10'],
            'pejabat_id' => [
                'nullable',
                'integer',
                Rule::exists('pejabats', 'id'),
            ],
            'basis_tanggal' => [
                'nullable',
                Rule::in(['selesai', 'surat']),
            ],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_dari',
            ],
            'urut' => [
                'nullable',
                Rule::in([
                    'terbaru',
                    'terlama',
                    'nomor_surat',
                    'tanggal_surat_desc',
                    'nama_az',
                    'nama_za',
                ]),
            ],
            'per_halaman' => [
                'nullable',
                Rule::in(['10', '25', '50', '100']),
            ],
        ]);

        $cari = trim((string) ($validated['cari'] ?? ''));
        $basisTanggal = $validated['basis_tanggal'] ?? 'selesai';
        $urut = $validated['urut'] ?? 'terbaru';
        $perHalaman = (int) ($validated['per_halaman'] ?? 10);
        $tahun = isset($validated['tahun']) ? (int) $validated['tahun'] : null;
        $bulan = isset($validated['bulan']) ? (int) $validated['bulan'] : null;

        $periodeDari = null;
        $periodeSampai = null;
        if ($tahun !== null || $bulan !== null) {
            $tahunEfektif = $tahun ?? (int) CarbonImmutable::now('Asia/Makassar')->year;
            if ($bulan !== null) {
                $awal = CarbonImmutable::create($tahunEfektif, $bulan, 1, 0, 0, 0, 'Asia/Makassar');
                $periodeDari = $awal->startOfMonth();
                $periodeSampai = $awal->endOfMonth();
            } else {
                $awal = CarbonImmutable::create($tahunEfektif, 1, 1, 0, 0, 0, 'Asia/Makassar');
                $periodeDari = $awal->startOfYear();
                $periodeSampai = $awal->endOfYear();
            }
        }

        $tanggalDari = isset($validated['tanggal_dari'])
            ? CarbonImmutable::parse($validated['tanggal_dari'], 'Asia/Makassar')->startOfDay()
            : null;

        $tanggalSampai = isset($validated['tanggal_sampai'])
            ? CarbonImmutable::parse($validated['tanggal_sampai'], 'Asia/Makassar')->endOfDay()
            : null;

        $query = Pengajuan::query()
            ->where('status', StatusPengajuan::Selesai->value)
            ->whereHas('surat')
            ->with([
                'mahasiswa.user',
                'mahasiswa.programStudi',
                'jenisSurat',
                'surat.pejabat',
            ])
            ->withMax([
                'riwayats as selesai_pada' => function ($riwayat) {
                    $riwayat->where('status_ke', StatusPengajuan::Selesai->value);
                },
            ], 'created_at');

        $this->terapkanPencarianOperator($query, $cari);
        $this->terapkanFilterRelasiUmum($query, $validated);

        $query->when(
            $validated['pejabat_id'] ?? null,
            fn (Builder $q, $id) => $q->whereHas(
                'surat',
                fn (Builder $surat) => $surat->where('pejabat_id', $id)
            )
        );

        foreach ([[$periodeDari, $periodeSampai], [$tanggalDari, $tanggalSampai]] as [$dari, $sampai]) {
            if (! $dari && ! $sampai) {
                continue;
            }

            if ($basisTanggal === 'surat') {
                $query->whereHas('surat', function (Builder $surat) use ($dari, $sampai) {
                    $surat
                        ->when($dari, fn (Builder $s) => $s->whereDate('tanggal_surat', '>=', $dari->toDateString()))
                        ->when($sampai, fn (Builder $s) => $s->whereDate('tanggal_surat', '<=', $sampai->toDateString()));
                });
            } else {
                $query->whereHas('riwayats', function (Builder $riwayat) use ($dari, $sampai) {
                    $riwayat->where('status_ke', StatusPengajuan::Selesai->value)
                        ->when($dari, fn (Builder $r) => $r->where('created_at', '>=', $dari->utc()))
                        ->when($sampai, fn (Builder $r) => $r->where('created_at', '<=', $sampai->utc()));
                });
            }
        }

        if ($urut === 'terlama') {
            $query->orderBy('selesai_pada')
                ->orderBy('pengajuans.id');
        } elseif ($urut === 'nomor_surat') {
            $query->orderBy(
                Surat::query()
                    ->select('nomor_surat')
                    ->whereColumn('pengajuan_id', 'pengajuans.id')
                    ->limit(1)
            )->orderByDesc('pengajuans.id');
        } elseif ($urut === 'tanggal_surat_desc') {
            $query->orderByDesc(
                Surat::query()
                    ->select('tanggal_surat')
                    ->whereColumn('pengajuan_id', 'pengajuans.id')
                    ->limit(1)
            )->orderByDesc('pengajuans.id');
        } elseif ($urut === 'nama_az') {
            $this->terapkanUrutanNama($query, 'asc');
        } elseif ($urut === 'nama_za') {
            $this->terapkanUrutanNama($query, 'desc');
        } else {
            $query->orderByDesc('selesai_pada')
                ->orderByDesc('pengajuans.id');
        }

        $pengajuans = $query
            ->paginate($perHalaman)
            ->withQueryString();

        $jumlahArsipProdi = Pengajuan::query()
            ->where('pengajuans.status', StatusPengajuan::Selesai->value)
            ->whereHas('surat')
            ->join('mahasiswas', 'mahasiswas.id', '=', 'pengajuans.mahasiswa_id')
            ->selectRaw('mahasiswas.program_studi_id as prodi_id, COUNT(*) as total')
            ->groupBy('mahasiswas.program_studi_id')
            ->pluck('total', 'prodi_id');

        $programStudis = ProgramStudi::orderBy('nama')->get()
            ->each(function (ProgramStudi $prodi) use ($jumlahArsipProdi) {
                $prodi->setAttribute('jumlah_arsip', (int) ($jumlahArsipProdi[$prodi->id] ?? 0));
            });

        $jenisSurats = JenisSurat::query()
            ->withCount([
                'pengajuans as jumlah_arsip' => function ($query) {
                    $query->where('status', StatusPengajuan::Selesai->value)
                        ->whereHas('surat');
                },
            ])
            ->orderBy('nama')
            ->get();

        $angkatans = $this->opsiAngkatan();
        $pejabats = Pejabat::orderBy('nama')->get();
        $daftarBulan = $this->daftarBulanIndonesia();

        $daftarTahun = Surat::query()
            ->whereHas('pengajuan', fn (Builder $p) => $p->where('status', StatusPengajuan::Selesai->value))
            ->whereNotNull('tanggal_surat')
            ->pluck('tanggal_surat')
            ->map(fn ($tgl) => CarbonImmutable::parse($tgl)->year)
            ->push(CarbonImmutable::now('Asia/Makassar')->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('operator.arsip.index', compact(
            'pengajuans',
            'programStudis',
            'jenisSurats',
            'angkatans',
            'pejabats',
            'daftarBulan',
            'daftarTahun',
            'basisTanggal',
            'urut',
            'perHalaman'
        ));
    }
}
