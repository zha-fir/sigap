<?php

use Database\Seeders\JenisSuratSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        (new JenisSuratSeeder())->seedJenisSuratArsip();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Biarkan data master jenis surat tetap aman saat rollback
    }
};
