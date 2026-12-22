<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->rapikanTabel('template_surats', 'isi_template');
        $this->rapikanTabel('surats', 'isi_surat');
    }

    public function down(): void
    {
        // Normalisasi data ini tidak dibalikkan.
        // Placeholder [[kop_surat]] tetap dirender menjadi kop resmi.
    }

    private function rapikanTabel(string $tabel, string $kolom): void
    {
        DB::table($tabel)
            ->select('id', $kolom)
            ->whereNotNull($kolom)
            ->chunkById(100, function ($baris) use ($tabel, $kolom) {
                foreach ($baris as $item) {
                    $isiLama = (string) $item->{$kolom};
                    $isiBaru = $this->gantiKopLama($isiLama);

                    if ($isiBaru !== $isiLama) {
                        DB::table($tabel)
                            ->where('id', $item->id)
                            ->update([$kolom => $isiBaru]);
                    }
                }
            });
    }

    private function gantiKopLama(string $isi): string
    {
        $blokKop = '(?:<p[^>]*>\s*)?'
            . '<table\b[^>]*>(?:(?!</table>).)*?'
            . '(?:logo-ung|UNIVERSITAS NEGERI GORONTALO)'
            . '(?:(?!</table>).)*?</table>'
            . '\s*(?:</p>\s*)?(?:<hr\b[^>]*>\s*)?';

        // Jika placeholder sudah ada tetapi kop lama masih ikut tersimpan,
        // hapus kop lamanya agar tidak tampil dobel.
        if (str_contains($isi, '[[kop_surat]]')) {
            $hasil = preg_replace(
                '#\A\s*(?:<p[^>]*>\s*\[\[kop_surat\]\]\s*</p>|\[\[kop_surat\]\])\s*'
                    . $blokKop . '#is',
                "[[kop_surat]]\n",
                $isi,
                1
            );

            return $hasil ?? $isi;
        }

        // Template dan surat lama: ganti kop HTML di paling atas
        // menjadi placeholder sistem.
        $hasil = preg_replace(
            '#\A\s*' . $blokKop . '#is',
            "[[kop_surat]]\n",
            $isi,
            1
        );

        return $hasil ?? $isi;
    }
};
