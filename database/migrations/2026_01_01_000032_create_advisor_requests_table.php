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
        Schema::create('advisor_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('users')->cascadeOnDelete();
            $table->text('message');
            $table->string('rejection_reason', 300)->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->timestampTz('expires_at');
            $table->timestampsTz();

            $table->index(['lecturer_id', 'status']);
        });

        DB::statement("CREATE INDEX idx_advisor_requests_pending_expires_at ON advisor_requests (expires_at) WHERE status = 'PENDING'");
        DB::statement("CREATE UNIQUE INDEX uq_advisor_requests_pending_team ON advisor_requests (team_id) WHERE status = 'PENDING'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('advisor_requests');
    }
};
