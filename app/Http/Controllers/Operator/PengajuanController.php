<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Operator\Concerns\FilterPengajuanOperator;
use App\Models\JenisSurat;
use App\Models\Pengajuan;
use App\Models\ProgramStudi;
use App\Services\LayananHarianOperatorService;
use App\StatusPengajuan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengajuanController extends Controller
{
    use FilterPengajuanOperator;
    public static function ringkasanStatus(): array
    {
        $hitung = Pengajuan::where(
            'status',
            '!=',
            StatusPengajuan::Draft->value
        )
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $ambil = fn (StatusPengajuan $status): int =>
            (int) ($hitung[$status->value] ?? 0);

        $perluTindakan = [
            [
                'status' => StatusPengajuan::SudahDiperbaiki,
                'jumlah' => $ambil(StatusPengajuan::SudahDiperbaiki),
                'keterangan' => 'Periksa ulang hasil revisi mahasiswa',
                'url' => route('operator.pengajuan.index', [
                    'status' => StatusPengajuan::SudahDiperbaiki->value
                ])
            ],
            [
                'status' => StatusPengajuan::Diajukan,
                'jumlah' => $ambil(StatusPengajuan::Diajukan),
                'keterangan' => 'Periksa pengajuan mahasiswa',
                'url' => route('operator.pengajuan.index', [
                    'status' => StatusPengajuan::Diajukan->value
                ])
            ],
            [
                'status' => StatusPengajuan::Diproses,
                'jumlah' => $ambil(StatusPengajuan::Diproses),
                'keterangan' => 'Buat atau perbaiki surat',
                'url' => route('operator.surat.buat')
            ],
            [
                'status' => StatusPengajuan::Ditandatangani,
                'jumlah' => $ambil(StatusPengajuan::Ditandatangani),
                'keterangan' => 'Periksa TTD dan teruskan ke mahasiswa',
                'url' => route('operator.surat.index', [
                    'status' => StatusPengajuan::Ditandatangani->value
                ])
            ],
            [
                'status' => StatusPengajuan::SiapDiambil,
                'jumlah' => $ambil(StatusPengajuan::SiapDiambil),
                'keterangan' => 'Menunggu konfirmasi penerimaan',
                'url' => route('operator.surat.index', [
                    'status' => StatusPengajuan::SiapDiambil->value
                ])
            ]
        ];

        $perkembangan = [
            [
                'status' => StatusPengajuan::PerluRevisi,
                'jumlah' => $ambil(StatusPengajuan::PerluRevisi),
                'keterangan' => 'Menunggu perbaikan mahasiswa',
                'url' => route('operator.pengajuan.index', [
                    'status' => StatusPengajuan::PerluRevisi->value
                ])
            ],
            [
                'status' => StatusPengajuan::MenungguTtd,
                'jumlah' => $ambil(StatusPengajuan::MenungguTtd),
                'keterangan' => 'Menunggu proses Ketua Jurusan',
                'url' => route('operator.pengajuan.index', [
                    'status' => StatusPengajuan::MenungguTtd->value
                ])
            ],
            [
                'status' => StatusPengajuan::Selesai,
                'jumlah' => $ambil(StatusPengajuan::Selesai),
                'keterangan' => 'Surat masuk arsip',
                'url' => route('operator.arsip.index')
            ],
            [
                'status' => StatusPengajuan::Ditolak,
                'jumlah' => $ambil(StatusPengajuan::Ditolak),
                'keterangan' => 'Riwayat pengajuan ditolak',
                'url' => route('operator.pengajuan.index', [
                    'status' => StatusPengajuan::Ditolak->value
                ])
            ]
        ];

        return [
            'perlu_tindakan' => $perluTindakan,
            'perkembangan' => $perkembangan,
            'total_tindakan' => array_sum(
                array_column($perluTindakan, 'jumlah')
            ),
            'per_status' => $hitung->all()
        ];
    }

    public function statusRingkas()
    {
        $ringkasan = self::ringkasanStatus();
        $perStatus = $ringkasan['per_status'] ?? [];

        $perStatusLengkap = [];
        foreach (StatusPengajuan::cases() as $status) {
            if ($status === StatusPengajuan::Draft) {
                continue;
            }
            $perStatusLengkap[$status->value] = (int) ($perStatus[$status->value] ?? 0);
        }

        return response()->json([
            'total_tindakan' => (int) ($ringkasan['total_tindakan'] ?? 0),
            'antrean' => (int) ($perStatus[StatusPengajuan::Diajukan->value] ?? 0)
                + (int) ($perStatus[StatusPengajuan::SudahDiperbaiki->value] ?? 0),
            'diproses' => (int) ($perStatus[StatusPengajuan::Diproses->value] ?? 0),
            'ditandatangani' => (int) ($perStatus[StatusPengajuan::Ditandatangani->value] ?? 0),
            'siap_diambil' => (int) ($perStatus[StatusPengajuan::SiapDiambil->value] ?? 0),
            'per_status' => $perStatusLengkap,
        ]);
    }

    public function index(Request $request, LayananHarianOperatorService $layanan)
    {
        $pilihanStatus = array_values(array_filter(
            StatusPengajuan::cases(),
            fn (StatusPengajuan $status) =>
                $status !== StatusPengajuan::Draft
        ));

        $statusAktif = [
            StatusPengajuan::Diajukan->value,
            StatusPengajuan::Diproses->value,
            StatusPengajuan::PerluRevisi->value
        ];

        if ($sudahDiperbaiki = StatusPengajuan::tryFrom('sudah_diperbaiki')) {
            $statusAktif[] = $sudahDiperbaiki->value;
        }

        $validated = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                Rule::in(array_merge(
                    ['aktif', 'verifikasi', 'semua'],
                    array_map(
                        fn ($status) => $status->value,
                        $pilihanStatus
                    )
                ))
            ],
            'kesiapan' => [
                'nullable',
                Rule::in(['dibuka_hari_ini', 'sisa_kemarin', 'menunggu_kuota'])
            ],
            'program_studi_id' => [
                'nullable',
                'integer',
                Rule::exists('program_studis', 'id')
            ],
            'jenis_surat_id' => [
                'nullable',
                'integer',
                Rule::exists('jenis_surats', 'id')
            ],
            'angkatan' => ['nullable', 'string', 'max:10'],
            'basis_tanggal' => [
                'nullable',
                Rule::in(['diajukan', 'antrian'])
            ],
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_dari'
            ],
            'urut' => [
                'nullable',
                Rule::in(['terbaru', 'terlama', 'antrian_asc', 'nama_az', 'nama_za'])
            ],
            'per_halaman' => [
                'nullable',
                Rule::in(['10', '25', '50', '100'])
            ]
        ]);

        $statusFilter = $validated['status'] ?? 'aktif';
        $kesiapan = $validated['kesiapan'] ?? '';
        $basisTanggal = $validated['basis_tanggal'] ?? 'diajukan';
        $urut = $validated['urut'] ?? 'terbaru';
        $perHalaman = (int) ($validated['per_halaman'] ?? 10);
        $cari = trim((string) ($validated['cari'] ?? ''));

        $ringkasanLayanan = $layanan->ringkasanHariIni();
        $tanggalLayanan = $ringkasanLayanan['tanggal'] ?? CarbonImmutable::now('Asia/Makassar')->startOfDay();
        $awalHariIniUtc = $tanggalLayanan->utc();
        $hariIniStr = $tanggalLayanan->toDateString();

        $query = Pengajuan::query()
            ->with([
                'mahasiswa.user',
                'mahasiswa.programStudi',
                'jenisSurat',
                'surat',
                'data'
            ])
            ->where(
                'status',
                '!=',
                StatusPengajuan::Draft->value
            );

        if ($statusFilter === 'aktif') {
            $query->whereIn('status', $statusAktif);
        } elseif ($statusFilter === 'verifikasi') {
            $query->whereIn('status', array_filter([
                StatusPengajuan::Diajukan->value,
                $sudahDiperbaiki?->value,
            ]));
        } elseif ($statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        if ($kesiapan !== '') {
            $statusAntrean = array_filter([
                StatusPengajuan::Diajukan->value,
                $sudahDiperbaiki?->value,
            ]);

            $query->whereIn('status', $statusAntrean);

            if ($kesiapan === 'dibuka_hari_ini') {
                $query->whereNotNull('dibuka_at')
                    ->where('dibuka_at', '>=', $awalHariIniUtc);
            } elseif ($kesiapan === 'sisa_kemarin') {
                $query->where(function ($q) use ($awalHariIniUtc) {
                    $q->whereNull('dibuka_at')
                        ->orWhere('dibuka_at', '<', $awalHariIniUtc);
                })->where(function ($q) use ($awalHariIniUtc, $hariIniStr) {
                    $q->where('dibuka_at', '<', $awalHariIniUtc)
                        ->orWhere('antrian_tanggal', '<', $hariIniStr);
                });
            } elseif ($kesiapan === 'menunggu_kuota') {
                $query->whereNull('dibuka_at')
                    ->where(function ($q) use ($hariIniStr) {
                        $q->whereNull('antrian_tanggal')
                            ->orWhere('antrian_tanggal', '>=', $hariIniStr);
                    });
            }
        }

        $this->terapkanPencarianOperator($query, $cari);
        $this->terapkanFilterRelasiUmum($query, $validated);

        $query
            ->when(
                $validated['tanggal_dari'] ?? null,
                function ($q, $tanggal) use ($basisTanggal) {
                    if ($basisTanggal === 'antrian') {
                        $q->whereDate('antrian_tanggal', '>=', $tanggal);
                        return;
                    }

                    $q->where(
                        'diajukan_at',
                        '>=',
                        CarbonImmutable::parse($tanggal, 'Asia/Makassar')->startOfDay()->utc()
                    );
                }
            )
            ->when(
                $validated['tanggal_sampai'] ?? null,
                function ($q, $tanggal) use ($basisTanggal) {
                    if ($basisTanggal === 'antrian') {
                        $q->whereDate('antrian_tanggal', '<=', $tanggal);
                        return;
                    }

                    $q->where(
                        'diajukan_at',
                        '<=',
                        CarbonImmutable::parse($tanggal, 'Asia/Makassar')->endOfDay()->utc()
                    );
                }
            );

        if ($urut === 'terlama') {
            $query->orderBy('diajukan_at')
                ->orderBy('id');
        } elseif ($urut === 'antrian_asc') {
            $query->orderByRaw('CASE WHEN nomor_antrian IS NULL THEN 1 ELSE 0 END')
                ->orderBy('antrian_tanggal')
                ->orderBy('nomor_antrian')
                ->orderBy('id');
        } elseif ($urut === 'nama_az') {
            $this->terapkanUrutanNama($query, 'asc');
        } elseif ($urut === 'nama_za') {
            $this->terapkanUrutanNama($query, 'desc');
        } else {
            $query->orderByDesc('diajukan_at')
                ->orderByDesc('id');
        }

        $pengajuans = $query
            ->paginate($perHalaman)
            ->withQueryString();

        $programStudis = ProgramStudi::orderBy('nama')->get();
        $jenisSurats = JenisSurat::orderBy('nama')->get();
        $angkatans = $this->opsiAngkatan();

        $perStatus = self::ringkasanStatus()['per_status'] ?? [];
        $ringkasanTab = [
            'aktif' => collect($statusAktif)->sum(fn ($s) => (int) ($perStatus[$s] ?? 0)),
            'verifikasi' => (int) ($perStatus[StatusPengajuan::Diajukan->value] ?? 0)
                + (int) ($perStatus[StatusPengajuan::SudahDiperbaiki->value] ?? 0),
            'diajukan' => (int) ($perStatus[StatusPengajuan::Diajukan->value] ?? 0),
            'sudah_diperbaiki' => (int) ($perStatus[StatusPengajuan::SudahDiperbaiki->value] ?? 0),
            'diproses' => (int) ($perStatus[StatusPengajuan::Diproses->value] ?? 0),
            'perlu_revisi' => (int) ($perStatus[StatusPengajuan::PerluRevisi->value] ?? 0),
            'semua' => array_sum($perStatus),
        ];

        return view('operator.pengajuan', compact(
            'pengajuans',
            'pilihanStatus',
            'programStudis',
            'jenisSurats',
            'angkatans',
            'statusFilter',
            'kesiapan',
            'basisTanggal',
            'urut',
            'perHalaman',
            'ringkasanLayanan',
            'ringkasanTab'
        ));
    }
}
