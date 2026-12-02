<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Biarkan ekstensi pg_trgm tetap terpasang agar tidak mengganggu
        // prasyarat database PostgreSQL yang dikonfigurasi pada Fase 0.
    }
};
