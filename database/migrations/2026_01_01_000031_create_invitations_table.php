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
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('team_requirement_id')->nullable()->constrained('team_requirements')->nullOnDelete();
            $table->string('role_name', 100)->default('Anggota Umum');
            $table->text('message')->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->timestampTz('expires_at');
            $table->timestampsTz();

            $table->index(['receiver_id', 'status']);
        });

        DB::statement("CREATE INDEX idx_invitations_pending_expires_at ON invitations (expires_at) WHERE status = 'PENDING'");
        DB::statement("CREATE UNIQUE INDEX uq_invitations_pending_team_receiver ON invitations (team_id, receiver_id) WHERE status = 'PENDING'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
