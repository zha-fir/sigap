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

class ArsipController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'cari' => [
                'nullable',
                'string',
                'max:100'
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
            'tanggal_dari' => [
                'nullable',
                'date'
            ],
            'tanggal_sampai' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_dari'
            ],
            'urut' => [
                'nullable',
                Rule::in([
                    'terbaru',
                    'terlama',
                    'nama_az'
                ])
            ],
            'per_halaman' => [
                'nullable',
                Rule::in(['10', '25', '50'])
            ]
        ]);

        $cari = trim((string) ($validated['cari'] ?? ''));
        $urut = $validated['urut'] ?? 'terbaru';
        $perHalaman = (int) ($validated['per_halaman'] ?? 10);

        $tanggalDari = isset($validated['tanggal_dari'])
            ? CarbonImmutable::parse(
                $validated['tanggal_dari'],
                'Asia/Makassar'
            )->startOfDay()->utc()
            : null;

        $tanggalSampai = isset($validated['tanggal_sampai'])
            ? CarbonImmutable::parse(
                $validated['tanggal_sampai'],
                'Asia/Makassar'
            )->endOfDay()->utc()
            : null;

        $query = Pengajuan::query()
            ->where(
                'status',
                StatusPengajuan::Selesai->value
            )
            ->whereHas('surat')
            ->with([
                'mahasiswa.user',
                'mahasiswa.programStudi',
                'jenisSurat',
                'surat'
            ])
            ->withMax([
                'riwayats as selesai_pada' => function ($riwayat) {
                    $riwayat->where(
                        'status_ke',
                        StatusPengajuan::Selesai->value
                    );
                }
            ], 'created_at')
            ->when(
                $cari !== '',
                function ($query) use ($cari) {
                    $query->where(function ($q) use ($cari) {
                        $q->where(
                            'kode_tiket',
                            'like',
                            "%{$cari}%"
                        )
                        ->orWhereHas(
                            'surat',
                            fn ($surat) => $surat->where(
                                'nomor_surat',
                                'like',
                                "%{$cari}%"
                            )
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
                            function ($jenis) use ($cari) {
                                $jenis
                                    ->where(
                                        'nama',
                                        'like',
                                        "%{$cari}%"
                                    )
                                    ->orWhere(
                                        'kode',
                                        'like',
                                        "%{$cari}%"
                                    );
                            }
                        );
                    });
                }
            )
            ->when(
                $validated['program_studi_id'] ?? null,
                function ($query, $id) {
                    $query->whereHas(
                        'mahasiswa',
                        fn ($mahasiswa) => $mahasiswa->where(
                            'program_studi_id',
                            $id
                        )
                    );
                }
            )
            ->when(
                $validated['jenis_surat_id'] ?? null,
                fn ($query, $id) => $query->where(
                    'jenis_surat_id',
                    $id
                )
            )
            ->when(
                $tanggalDari || $tanggalSampai,
                function ($query) use (
                    $tanggalDari,
                    $tanggalSampai
                ) {
                    $query->whereHas(
                        'riwayats',
                        function ($riwayat) use (
                            $tanggalDari,
                            $tanggalSampai
                        ) {
                            $riwayat->where(
                                'status_ke',
                                StatusPengajuan::Selesai->value
                            )
                            ->when(
                                $tanggalDari,
                                fn ($r) => $r->where(
                                    'created_at',
                                    '>=',
                                    $tanggalDari
                                )
                            )
                            ->when(
                                $tanggalSampai,
                                fn ($r) => $r->where(
                                    'created_at',
                                    '<=',
                                    $tanggalSampai
                                )
                            );
                        }
                    );
                }
            );

        if ($urut === 'terlama') {
            $query->orderBy('selesai_pada')
                ->orderBy('pengajuans.id');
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
            $query->orderByDesc('selesai_pada')
                ->orderByDesc('pengajuans.id');
        }

        $pengajuans = $query
            ->paginate($perHalaman)
            ->withQueryString();

        $programStudis = ProgramStudi::orderBy('nama')->get();

        $jenisSurats = JenisSurat::query()
            ->withCount([
                'pengajuans as jumlah_arsip' => function ($query) {
                    $query->where(
                        'status',
                        StatusPengajuan::Selesai->value
                    )->whereHas('surat');
                }
            ])
            ->orderBy('nama')
            ->get();

        return view('operator.arsip.index', compact(
            'pengajuans',
            'programStudis',
            'jenisSurats',
            'urut',
            'perHalaman'
        ));
    }
}
