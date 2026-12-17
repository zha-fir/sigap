<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\Pengajuan;
use App\Models\ProgramStudi;
use App\Models\User;
use App\StatusPengajuan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengajuanController extends Controller
{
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

    public function index(Request $request)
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
                    ['aktif', 'semua'],
                    array_map(
                        fn ($status) => $status->value,
                        $pilihanStatus
                    )
                ))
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
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_dari'
            ],
            'urut' => [
                'nullable',
                Rule::in(['terbaru', 'terlama', 'nama_az'])
            ],
            'per_halaman' => [
                'nullable',
                Rule::in(['10', '25', '50'])
            ]
        ]);

        $statusFilter = $validated['status'] ?? 'aktif';
        $urut = $validated['urut'] ?? 'terbaru';
        $perHalaman = (int) ($validated['per_halaman'] ?? 10);
        $cari = trim((string) ($validated['cari'] ?? ''));

        $query = Pengajuan::query()
            ->with([
                'mahasiswa.user',
                'mahasiswa.programStudi',
                'jenisSurat',
                'data'
            ])
            ->where(
                'status',
                '!=',
                StatusPengajuan::Draft->value
            );

        if ($statusFilter === 'aktif') {
            $query->whereIn('status', $statusAktif);
        } elseif ($statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        $query
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where(
                        'kode_tiket',
                        'like',
                        "%{$cari}%"
                    )
                    ->orWhereHas(
                        'mahasiswa',
                        function ($mahasiswa) use ($cari) {
                            $mahasiswa
                                ->where(
                                    'nim',
                                    'like',
                                    "%{$cari}%"
                                )
                                ->orWhereHas(
                                    'user',
                                    fn ($user) => $user->where(
                                        'name',
                                        'like',
                                        "%{$cari}%"
                                    )
                                );
                        }
                    )
                    ->orWhereHas(
                        'jenisSurat',
                        fn ($jenis) => $jenis->where(
                            'nama',
                            'like',
                            "%{$cari}%"
                        )
                    );
                });
            })
            ->when(
                $validated['program_studi_id'] ?? null,
                function ($q, $id) {
                    $q->whereHas(
                        'mahasiswa',
                        fn ($m) => $m->where(
                            'program_studi_id',
                            $id
                        )
                    );
                }
            )
            ->when(
                $validated['jenis_surat_id'] ?? null,
                fn ($q, $id) => $q->where(
                    'jenis_surat_id',
                    $id
                )
            )
            ->when(
                $validated['tanggal_dari'] ?? null,
                function ($q, $tanggal) {
                    $q->where(
                        'diajukan_at',
                        '>=',
                        CarbonImmutable::parse(
                            $tanggal,
                            'Asia/Makassar'
                        )->startOfDay()->utc()
                    );
                }
            )
            ->when(
                $validated['tanggal_sampai'] ?? null,
                function ($q, $tanggal) {
                    $q->where(
                        'diajukan_at',
                        '<=',
                        CarbonImmutable::parse(
                            $tanggal,
                            'Asia/Makassar'
                        )->endOfDay()->utc()
                    );
                }
            );

        if ($urut === 'terlama') {
            $query->orderBy('diajukan_at')
                ->orderBy('id');
        } elseif ($urut === 'nama_az') {
            $query->orderBy(
                User::query()
                    ->select('users.name')
                    ->join(
                        'mahasiswas',
                        'mahasiswas.user_id',
                        '=',
                        'users.id'
                    )
                    ->whereColumn(
                        'mahasiswas.id',
                        'pengajuans.mahasiswa_id'
                    )
                    ->limit(1)
            )->orderByDesc('pengajuans.id');
        } else {
            $query->orderByDesc('diajukan_at')
                ->orderByDesc('id');
        }

        $pengajuans = $query
            ->paginate($perHalaman)
            ->withQueryString();

        $programStudis = ProgramStudi::orderBy('nama')->get();
        $jenisSurats = JenisSurat::orderBy('nama')->get();

        return view('operator.pengajuan', compact(
            'pengajuans',
            'pilihanStatus',
            'programStudis',
            'jenisSurats',
            'statusFilter',
            'urut',
            'perHalaman'
        ));
    }
}
