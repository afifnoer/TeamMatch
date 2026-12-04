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
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('candidate_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('competition_id')->constrained('competitions')->cascadeOnDelete();
            $table->decimal('score', 5, 2);
            $table->string('mode', 20)->default('rule_based');
            $table->jsonb('breakdown');
            $table->jsonb('explanation');
            $table->string('algorithm_version', 30);
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement('CREATE INDEX idx_recommendations_request_comp_created ON recommendations (request_user_id, competition_id, created_at DESC)');
        DB::statement('CREATE INDEX idx_recommendations_team_score ON recommendations (team_id, score DESC)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};
