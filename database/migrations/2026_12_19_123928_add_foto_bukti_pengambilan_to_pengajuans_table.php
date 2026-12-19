<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuans', function (Blueprint $table) {
            // Foto bukti surat sudah diambil mahasiswa (opsional,
            // diunggah operator saat menyelesaikan penyerahan).
            // Isinya path di disk public, misalnya
            // bukti-pengambilan/xxxx.jpg — bukan file-nya sendiri.
            $table->string('foto_bukti_pengambilan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuans', function (Blueprint $table) {
            $table->dropColumn('foto_bukti_pengambilan');
        });
    }
};