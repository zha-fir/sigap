<?php

use Database\Seeders\JenisSuratSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ARCHIVE_TEMPLATES = [
        ['kode' => 'PO', 'nama' => 'Template Permohonan Observasi'],
        ['kode' => 'PPD', 'nama' => 'Template Permohonan Pengambilan Data'],
        ['kode' => 'STP', 'nama' => 'Template Surat Tugas Penelitian'],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::ARCHIVE_TEMPLATES as $item) {
                $jenisSuratId = DB::table('jenis_surats')
                    ->where('kode', $item['kode'])
                    ->value('id');

                if ($jenisSuratId === null) {
                    continue;
                }

                $templateIds = DB::table('template_surats')
                    ->where('jenis_surat_id', $jenisSuratId)
                    ->where('nama', $item['nama'])
                    ->pluck('id');

                if ($templateIds->isEmpty()) {
                    continue;
                }

                if (DB::table('pengajuans')->whereIn('template_surat_id', $templateIds)->exists()) {
                    throw new RuntimeException(
                        'Cannot remove archive template "'.$item['nama'].'" because existing submissions use it.'
                    );
                }

                DB::table('template_surats')->whereIn('id', $templateIds)->delete();
            }
        });
    }

    public function down(): void
    {
        (new JenisSuratSeeder)->seedJenisSuratArsip();
    }
};
