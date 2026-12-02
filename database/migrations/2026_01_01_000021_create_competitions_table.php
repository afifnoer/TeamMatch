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
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('name', 255);
            $table->string('normalized_name', 255);
            $table->string('organizer', 255);
            $table->text('description');
            $table->string('competition_type', 80);
            $table->timestampTz('registration_end');
            $table->string('location', 255)->nullable();
            $table->string('guide_url', 255)->nullable();
            $table->string('normalized_guide_url', 255)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->string('status', 20)->default('OPEN');
            $table->timestampsTz();

            $table->index(['status', 'registration_end']);
            $table->index(['created_by', 'created_at']);
        });

        DB::statement('CREATE INDEX idx_competitions_normalized_name_trgm ON competitions USING GIN (normalized_name gin_trgm_ops)');
        DB::statement("CREATE UNIQUE INDEX uq_competitions_open_normalized_name ON competitions (normalized_name) WHERE status = 'OPEN'");
        DB::statement("CREATE UNIQUE INDEX uq_competitions_open_normalized_guide_url ON competitions (normalized_guide_url) WHERE status = 'OPEN' AND normalized_guide_url IS NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competitions');
    }
};
