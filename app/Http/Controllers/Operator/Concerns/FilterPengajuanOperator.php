<?php

namespace App\Http\Controllers\Operator\Concerns;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

trait FilterPengajuanOperator
{
    /**
     * Terapkan pencarian bebas lintas tiket, antrean, nomor surat, mahasiswa, anggota, jenis, dan isi formulir.
     */
    protected function terapkanPencarianOperator(Builder $query, string $cari): void
    {
        if ($cari === '') {
            return;
        }

        $adalahNomorAntrian = preg_match('/^(?:antrian\s*)?#?(\d+)$/i', trim($cari), $cocokAntrian) === 1;
        $angkaAntrian = $adalahNomorAntrian ? (int) $cocokAntrian[1] : 0;

        $query->where(function (Builder $sub) use ($cari, $angkaAntrian, $adalahNomorAntrian) {
            $sub->where('kode_tiket', 'like', "%{$cari}%")
                ->when(
                    $adalahNomorAntrian,
                    fn (Builder $q) => $q->orWhere('nomor_antrian', $angkaAntrian)
                )
                ->orWhereHas(
                    'surat',
                    fn (Builder $surat) => $surat->where('nomor_surat', 'like', "%{$cari}%")
                )
                ->orWhereHas('mahasiswa', function (Builder $mahasiswa) use ($cari) {
                    $mahasiswa->where('nim', 'like', "%{$cari}%")
                        ->orWhereHas(
                            'user',
                            fn (Builder $user) => $user->where('name', 'like', "%{$cari}%")
                        );
                })
                ->orWhereHas('jenisSurat', function (Builder $jenis) use ($cari) {
                    $jenis->where('nama', 'like', "%{$cari}%")
                        ->orWhere('kode', 'like', "%{$cari}%");
                })
                ->orWhereHas(
                    'data',
                    fn (Builder $data) => $data->where('value', 'like', "%{$cari}%")
                )
                ->orWhereHas('anggotas', function (Builder $anggota) use ($cari) {
                    $anggota->where('nama', 'like', "%{$cari}%")
                        ->orWhere('nim', 'like', "%{$cari}%");
                });
        });
    }

    /**
     * Terapkan filter prodi, jenis surat, dan angkatan mahasiswa.
     */
    protected function terapkanFilterRelasiUmum(Builder $query, array $validated): void
    {
        $query
            ->when(
                $validated['program_studi_id'] ?? null,
                fn (Builder $q, $id) => $q->whereHas(
                    'mahasiswa',
                    fn (Builder $m) => $m->where('program_studi_id', $id)
                )
            )
            ->when(
                $validated['jenis_surat_id'] ?? null,
                fn (Builder $q, $id) => $q->where('jenis_surat_id', $id)
            )
            ->when(
                $validated['angkatan'] ?? null,
                fn (Builder $q, $angkatan) => $q->whereHas(
                    'mahasiswa',
                    fn (Builder $m) => $m->where('angkatan', $angkatan)
                )
            );
    }

    /**
     * Urutkan hasil query pengajuan berdasarkan nama mahasiswa.
     */
    protected function terapkanUrutanNama(Builder $query, string $arah = 'asc'): void
    {
        $subquery = User::query()
            ->select('users.name')
            ->join('mahasiswas', 'mahasiswas.user_id', '=', 'users.id')
            ->whereColumn('mahasiswas.id', 'pengajuans.mahasiswa_id')
            ->limit(1);

        $query->orderBy($subquery, $arah === 'desc' ? 'desc' : 'asc')
            ->orderByDesc('pengajuans.id');
    }

    protected function opsiAngkatan(): Collection
    {
        return Mahasiswa::query()
            ->whereNotNull('angkatan')
            ->where('angkatan', '!=', '')
            ->distinct()
            ->orderByDesc('angkatan')
            ->pluck('angkatan');
    }

    /**
     * @return array<int, string>
     */
    protected function daftarBulanIndonesia(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }
}
