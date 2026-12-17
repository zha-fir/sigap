<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Layanan harian operator: satu baris per tanggal
        Schema::create('layanan_harians', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->unsignedInteger('kuota')->default(0);
            $table->string('status_kehadiran', 20)->default('hadir');
            $table->text('catatan_izin')->nullable();
            $table->date('izin_sampai')->nullable();
            $table->timestamp('dibuka_at')->nullable();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Kolom antrian pada pengajuan
        Schema::table('pengajuans', function (Blueprint $table) {
            $table->unsignedInteger('nomor_antrian')->nullable();
            $table->date('antrian_tanggal')->nullable();
            $table->timestamp('dibuka_at')->nullable();
            $table->unique(['antrian_tanggal', 'nomor_antrian']);
        });

        // Penanda revisi per field isian
        Schema::table('pengajuan_data', function (Blueprint $table) {
            $table->boolean('perlu_revisi')->default(false);
            $table->text('catatan_revisi')->nullable();
        });

        // Format nomor otomatis tidak lagi wajib (nomor surat diinput manual operator)
        Schema::table('template_surats', function (Blueprint $table) {
            $table->string('format_nomor')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('template_surats', function (Blueprint $table) {
            $table->string('format_nomor')->default('{urutan}/{kode}/{bulan_romawi}/{tahun}')->change();
        });

        Schema::table('pengajuan_data', function (Blueprint $table) {
            $table->dropColumn(['perlu_revisi', 'catatan_revisi']);
        });

        Schema::table('pengajuans', function (Blueprint $table) {
            $table->dropUnique(['antrian_tanggal', 'nomor_antrian']);
            $table->dropColumn(['nomor_antrian', 'antrian_tanggal', 'dibuka_at']);
        });

        Schema::dropIfExists('layanan_harians');
    }
};