<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('team_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('day', 15);
            $table->time('start_time');
            $table->time('end_time');
            $table->timestampsTz();

            $table->index(['team_id', 'day']);
        });

        DB::statement('ALTER TABLE team_availabilities ADD CONSTRAINT chk_team_availabilities_time_range CHECK (end_time > start_time)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_availabilities');
    }
};
