<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nim', 50)->unique();
            $table->string('prodi', 120);
            $table->smallInteger('semester')->nullable();
            $table->text('bio')->nullable();
            $table->string('photo', 255)->nullable();
            $table->string('availability_status', 20)->default('AVAILABLE');
            $table->text('availability_description')->nullable();
            $table->text('experience')->nullable();
            $table->string('portfolio_url', 255)->nullable();
            $table->smallInteger('profile_completion')->default(0);
            $table->timestampsTz();

            $table->index(['availability_status', 'profile_completion']);
            $table->index('prodi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_profiles');
    }
};
