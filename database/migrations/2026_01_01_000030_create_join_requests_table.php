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
        Schema::create('join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('team_requirement_id')->nullable()->constrained('team_requirements')->nullOnDelete();
            $table->string('role_name', 100)->default('Anggota Umum');
            $table->text('message')->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->string('cancel_reason', 255)->nullable();
            $table->timestampsTz();

            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        DB::statement("CREATE UNIQUE INDEX uq_join_requests_pending_team_user ON join_requests (team_id, user_id) WHERE status = 'PENDING'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('join_requests');
    }
};
