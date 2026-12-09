<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\Pengajuan;
use App\StatusPengajuan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArsipController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'jenis_surat_id' => [
                'nullable',
                'integer',
                Rule::exists('jenis_surats', 'id')
            ],
            'cari' => ['nullable', 'string', 'max:100']
        ]);

        $jenisSuratId = $validated['jenis_surat_id'] ?? null;
        $cari = trim((string) ($validated['cari'] ?? ''));

        $jenisSurats = JenisSurat::query()
            ->withCount([
                'pengajuans as jumlah_arsip' => function ($query) {
                    $query
                        ->where(
                            'status',
                            StatusPengajuan::Selesai->value
                        )
                        ->whereHas('surat');
                }
            ])
            ->orderBy('nama')
            ->get();

        $pengajuans = Pengajuan::query()
            ->with([
                'mahasiswa.user',
                'jenisSurat',
                'surat',
                'riwayats' => function ($query) {
                    $query
                        ->where(
                            'status_ke',
                            StatusPengajuan::Selesai->value
                        )
                        ->orderBy('created_at')
                        ->orderBy('id');
                }
            ])
            ->where(
                'status',
                StatusPengajuan::Selesai->value
            )
            ->whereHas('surat')
            ->when(
                $jenisSuratId,
                function ($query) use ($jenisSuratId) {
                    $query->where(
                        'jenis_surat_id',
                        $jenisSuratId
                    );
                }
            )
            ->when(
                $cari !== '',
                function ($query) use ($cari) {
                    $query->where(function ($q) use ($cari) {
                        $q->where(
                            'kode_tiket',
                            'like',
                            "%{$cari}%"
                        )
                        ->orWhereHas('surat', function ($s) use ($cari) {
                            $s->where(
                                'nomor_surat',
                                'like',
                                "%{$cari}%"
                            );
                        })
                        ->orWhereHas('mahasiswa', function ($m) use ($cari) {
                            $m->where(
                                'nim',
                                'like',
                                "%{$cari}%"
                            )
                            ->orWhereHas('user', function ($u) use ($cari) {
                                $u->where(
                                    'name',
                                    'like',
                                    "%{$cari}%"
                                );
                            });
                        })
                        ->orWhereHas('jenisSurat', function ($j) use ($cari) {
                            $j->where(
                                'nama',
                                'like',
                                "%{$cari}%"
                            )
                            ->orWhere(
                                'kode',
                                'like',
                                "%{$cari}%"
                            );
                        });
                    });
                }
            )
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('operator.arsip.index', compact(
            'pengajuans',
            'jenisSurats',
            'jenisSuratId',
            'cari'
        ));
    }
}
