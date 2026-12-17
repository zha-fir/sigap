<?php

namespace App\Http\Controllers\Kajur;

use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\Pengajuan;
use App\Models\Surat;
use App\Services\SuratRenderer;
use Illuminate\Http\Request;

class ArsipSuratController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $kodeJenis = $request->query('jenis');
        $tanggalDari = $request->query('dari');
        $tanggalSampai = $request->query('sampai');

        $jenisAktif = $kodeJenis
            ? JenisSurat::where('kode', $kodeJenis)->firstOrFail()
            : null;

        $jenisSurats = JenisSurat::where('is_active', true)
            ->orderBy('id')
            ->get();

        $pengajuans = Pengajuan::query()
            ->with([
                'mahasiswa.user',
                'mahasiswa.programStudi',
                'jenisSurat',
                'surat.pejabat',
            ])
            ->sudahDitandatangani()
            ->when($jenisAktif, function ($query) use ($jenisAktif) {
                $query->where('jenis_surat_id', $jenisAktif->id);
            })
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('kode_tiket', 'like', "%{$cari}%")
                    ->when(is_numeric($cari), function ($q) use ($cari) {
                        $q->orWhere('nomor_antrian', (int) $cari);
                    })
                        ->orWhereHas('surat', function ($s) use ($cari) {
                            $s->where('nomor_surat', 'like', "%{$cari}%");
                        })
                        ->orWhereHas('mahasiswa', function ($m) use ($cari) {
                            $m->where('nim', 'like', "%{$cari}%")
                                ->orWhereHas('user', function ($u) use ($cari) {
                                    $u->where('name', 'like', "%{$cari}%");
                                });
                        })
                        ->orWhereHas('jenisSurat', function ($j) use ($cari) {
                            $j->where('nama', 'like', "%{$cari}%");
                        });
                });
            })
            ->when($tanggalDari, function ($query) use ($tanggalDari) {
                $query->whereHas('surat', function ($s) use ($tanggalDari) {
                    $s->whereDate('ditandatangani_at', '>=', $tanggalDari);
                });
            })
            ->when($tanggalSampai, function ($query) use ($tanggalSampai) {
                $query->whereHas('surat', function ($s) use ($tanggalSampai) {
                    $s->whereDate('ditandatangani_at', '<=', $tanggalSampai);
                });
            })
            ->orderByDesc(
                Surat::select('ditandatangani_at')
                    ->whereColumn('surats.pengajuan_id', 'pengajuans.id')
                    ->limit(1)
            )
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('kajur.arsip.index', compact(
            'pengajuans',
            'cari',
            'jenisAktif',
            'jenisSurats',
            'tanggalDari',
            'tanggalSampai'
        ));
    }

    public function show(Pengajuan $pengajuan, SuratRenderer $renderer)
    {
        $pengajuan->loadMissing('surat');
        abort_unless($pengajuan->isSudahDitandatangani(), 404);

        $pengajuan->load([
            'mahasiswa.user',
            'mahasiswa.programStudi',
            'jenisSurat',
            'templateSurat.fields',
            'anggotas',
            'data',
            'lampirans',
            'surat.pejabat',
        ]);

        $isiSurat = $renderer->render($pengajuan);

        return view('kajur.arsip.show', compact(
            'pengajuan',
            'isiSurat'
        ));
    }
}