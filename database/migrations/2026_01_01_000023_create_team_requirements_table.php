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
        Schema::create('team_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('role_name', 100);
            $table->text('description')->nullable();
            $table->smallInteger('quota');
            $table->timestampsTz();

            $table->index('team_id');
        });

        DB::statement('ALTER TABLE team_requirements ADD CONSTRAINT chk_team_requirements_quota CHECK (quota >= 1)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_requirements');
    }
};
