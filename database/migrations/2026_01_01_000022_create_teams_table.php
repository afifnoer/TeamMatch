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
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained('competitions')->cascadeOnDelete();
            $table->foreignId('leader_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('advisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->text('description');
            $table->smallInteger('min_members');
            $table->smallInteger('max_members');
            $table->string('status', 20)->default('OPEN');
            $table->timestampsTz();

            $table->index(['competition_id', 'status']);
            $table->index(['advisor_id', 'status']);
        });

        DB::statement('ALTER TABLE teams ADD CONSTRAINT chk_teams_member_limits CHECK (min_members >= 2 AND max_members >= min_members)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
