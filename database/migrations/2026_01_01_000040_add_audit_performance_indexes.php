<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan indeks database untuk mengoptimalkan query layout, chat, rekomendasi, dan panel admin.
     */
    public function up(): void
    {
        Schema::table('conversation_members', function (Blueprint $table): void {
            $table->index(['user_id', 'conversation_id'], 'idx_conv_members_user_conv');
        });

        Schema::table('team_members', function (Blueprint $table): void {
            $table->index(['team_requirement_id', 'status'], 'idx_team_members_req_status');
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->index(['conversation_id', 'id'], 'idx_messages_conv_id');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->index(['created_at', 'id'], 'idx_activity_logs_created_id');
        });

        Schema::table('teams', function (Blueprint $table): void {
            $table->index('leader_id', 'idx_teams_leader_id');
            $table->index(['status', 'updated_at'], 'idx_teams_status_updated');
        });

        Schema::table('competitions', function (Blueprint $table): void {
            $table->index('competition_type', 'idx_competitions_type');
            $table->index(['status', 'is_verified', 'registration_end'], 'idx_competitions_status_ver_end');
        });

        Schema::table('user_skills', function (Blueprint $table): void {
            $table->index('skill_id', 'idx_user_skills_skill_id');
        });

        Schema::table('user_interests', function (Blueprint $table): void {
            $table->index('interest_id', 'idx_user_interests_interest_id');
        });

        Schema::table('team_requirement_skills', function (Blueprint $table): void {
            $table->index('skill_id', 'idx_team_req_skills_skill_id');
        });

        Schema::table('team_interests', function (Blueprint $table): void {
            $table->index('interest_id', 'idx_team_interests_interest_id');
        });

        Schema::table('lecturer_profiles', function (Blueprint $table): void {
            $table->index('prodi', 'idx_lecturer_profiles_prodi');
        });

        Schema::table('invitations', function (Blueprint $table): void {
            $table->index(['team_id', 'status', 'created_at'], 'idx_invitations_team_status_created');
        });

        Schema::table('advisor_requests', function (Blueprint $table): void {
            $table->index(['team_id', 'created_at'], 'idx_advisor_requests_team_created');
        });
    }

    public function down(): void
    {
        Schema::table('advisor_requests', function (Blueprint $table): void {
            $table->dropIndex('idx_advisor_requests_team_created');
        });

        Schema::table('invitations', function (Blueprint $table): void {
            $table->dropIndex('idx_invitations_team_status_created');
        });

        Schema::table('lecturer_profiles', function (Blueprint $table): void {
            $table->dropIndex('idx_lecturer_profiles_prodi');
        });

        Schema::table('team_interests', function (Blueprint $table): void {
            $table->dropIndex('idx_team_interests_interest_id');
        });

        Schema::table('team_requirement_skills', function (Blueprint $table): void {
            $table->dropIndex('idx_team_req_skills_skill_id');
        });

        Schema::table('user_interests', function (Blueprint $table): void {
            $table->dropIndex('idx_user_interests_interest_id');
        });

        Schema::table('user_skills', function (Blueprint $table): void {
            $table->dropIndex('idx_user_skills_skill_id');
        });

        Schema::table('competitions', function (Blueprint $table): void {
            $table->dropIndex('idx_competitions_status_ver_end');
            $table->dropIndex('idx_competitions_type');
        });

        Schema::table('teams', function (Blueprint $table): void {
            $table->dropIndex('idx_teams_status_updated');
            $table->dropIndex('idx_teams_leader_id');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropIndex('idx_activity_logs_created_id');
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->dropIndex('idx_messages_conv_id');
        });

        Schema::table('team_members', function (Blueprint $table): void {
            $table->dropIndex('idx_team_members_req_status');
        });

        Schema::table('conversation_members', function (Blueprint $table): void {
            $table->dropIndex('idx_conv_members_user_conv');
        });
    }
};
