<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\StatusPengajuan;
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
        $pilihanStatus = [
            StatusPengajuan::Diajukan,
            StatusPengajuan::Diproses,
            StatusPengajuan::PerluRevisi,
            StatusPengajuan::MenungguTtd,
            StatusPengajuan::Ditolak
        ];

        $validated = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                Rule::in(array_map(
                    fn ($status) => $status->value,
                    $pilihanStatus
                ))
            ]
        ]);

        $statusAktif = [
            StatusPengajuan::Diajukan->value,
            StatusPengajuan::Diproses->value,
            StatusPengajuan::PerluRevisi->value
        ];

        $pengajuans = Pengajuan::with([
            'mahasiswa.user',
            'jenisSurat',
            'data'
        ])
            ->when(
                !empty($validated['status']),
                fn ($query) => $query->where(
                    'status',
                    $validated['status']
                ),
                fn ($query) => $query->whereIn(
                    'status',
                    $statusAktif
                )
            )
            ->when(
                !empty($validated['cari']),
                function ($query) use ($validated) {
                    $cari = trim($validated['cari']);

                    $query->where(function ($q) use ($cari) {
                        $q->where(
                            'kode_tiket',
                            'like',
                            "%{$cari}%"
                        )->orWhereHas(
                            'mahasiswa',
                            function ($m) use ($cari) {
                                $m->where(
                                    'nim',
                                    'like',
                                    "%{$cari}%"
                                )->orWhereHas(
                                    'user',
                                    fn ($u) => $u->where(
                                        'name',
                                        'like',
                                        "%{$cari}%"
                                    )
                                );
                            }
                        );
                    });
                }
            )
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('operator.pengajuan', compact(
            'pengajuans',
            'pilihanStatus'
        ));
    }
}
