<?php

namespace Tests\Feature\Database;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DomainMigrationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_sixteen_domain_tables_and_pg_trgm_gin_index_exist(): void
    {
        $expectedTables = [
            'competitions',
            'teams',
            'team_requirements',
            'team_members',
            'team_requirement_skills',
            'team_interests',
            'team_availabilities',
            'join_requests',
            'invitations',
            'advisor_requests',
            'recommendations',
            'notifications',
            'conversations',
            'conversation_members',
            'messages',
            'activity_logs',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }

        // DEC-01 & DEC-20: unread per peserta di conversation_members.last_read_at, tanpa messages.read_at
        $this->assertTrue(Schema::hasColumn('conversation_members', 'last_read_at'));
        $this->assertFalse(Schema::hasColumn('messages', 'read_at'));

        // Verifikasi ekstensi pg_trgm & GIN trigram index terdaftar di PostgreSQL
        $pgTrgm = DB::selectOne("SELECT extname FROM pg_extension WHERE extname = 'pg_trgm'");
        $this->assertNotNull($pgTrgm);

        $ginIndex = DB::selectOne(
            "SELECT indexname, indexdef FROM pg_indexes WHERE tablename = 'competitions' AND indexname = 'idx_competitions_normalized_name_trgm'"
        );
        $this->assertNotNull($ginIndex);
        $this->assertStringContainsString('USING gin', $ginIndex->indexdef);
        $this->assertStringContainsString('gin_trgm_ops', $ginIndex->indexdef);
    }

    public function test_competitions_partial_unique_indexes_block_open_duplicates_but_allow_closed(): void
    {
        $creator = User::factory()->create();

        // Lomba CLOSED dengan nama & URL sama tidak menghalangi lomba OPEN baru (BR-23)
        $this->insertCompetition($creator->id, 'GEMASTIK 2025', 'gemastik 2025', 'CLOSED', 'gemastik.kemdikbud.go.id');
        $this->insertCompetition($creator->id, 'GEMASTIK 2025', 'gemastik 2025', 'OPEN', 'gemastik.kemdikbud.go.id');

        // Duplikat normalized_name saat OPEN ditolak
        $this->assertQueryFailsWithConstraint(function () use ($creator): void {
            $this->insertCompetition($creator->id, 'GEMASTIK 2025 Duplicate', 'gemastik 2025', 'OPEN', null);
        }, 'uq_competitions_open_normalized_name');

        // Duplikat normalized_guide_url saat OPEN ditolak
        $this->assertQueryFailsWithConstraint(function () use ($creator): void {
            $this->insertCompetition($creator->id, 'GEMASTIK 2026', 'gemastik 2026', 'OPEN', 'gemastik.kemdikbud.go.id');
        }, 'uq_competitions_open_normalized_guide_url');

        // Multiple NULL normalized_guide_url saat OPEN tetap diizinkan
        $this->insertCompetition($creator->id, 'Lomba A', 'lomba a', 'OPEN', null);
        $this->insertCompetition($creator->id, 'Lomba B', 'lomba b', 'OPEN', null);

        $this->assertDatabaseCount('competitions', 4);
    }

    public function test_team_and_requirement_check_constraints_enforce_valid_bounds(): void
    {
        $leader = User::factory()->create();
        $competitionId = $this->insertCompetition($leader->id, 'PKM 2026', 'pkm 2026', 'OPEN', null);

        // min_members < 2 ditolak
        $this->assertQueryFailsWithConstraint(function () use ($competitionId, $leader): void {
            $this->insertTeam($competitionId, $leader->id, 'Tim Invalid Min', 1, 3);
        }, 'chk_teams_member_limits');

        // max_members < min_members ditolak
        $this->assertQueryFailsWithConstraint(function () use ($competitionId, $leader): void {
            $this->insertTeam($competitionId, $leader->id, 'Tim Invalid Max', 4, 3);
        }, 'chk_teams_member_limits');

        $teamId = $this->insertTeam($competitionId, $leader->id, 'Tim Valid', 2, 4);

        // team_requirements quota < 1 ditolak
        $this->assertQueryFailsWithConstraint(function () use ($teamId): void {
            DB::table('team_requirements')->insert([
                'team_id' => $teamId,
                'role_name' => 'Frontend',
                'quota' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 'chk_team_requirements_quota');

        // team_availabilities end_time <= start_time ditolak
        $this->assertQueryFailsWithConstraint(function () use ($teamId): void {
            DB::table('team_availabilities')->insert([
                'team_id' => $teamId,
                'day' => 'MONDAY',
                'start_time' => '20:00:00',
                'end_time' => '19:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 'chk_team_availabilities_time_range');
    }

    public function test_partial_unique_indexes_enforce_membership_and_pending_request_rules(): void
    {
        $leaderA = User::factory()->create();
        $leaderB = User::factory()->create();
        $student = User::factory()->create();
        $lecturer = User::factory()->create();

        $competitionId = $this->insertCompetition($leaderA->id, 'LIDM 2026', 'lidm 2026', 'OPEN', null);
        $teamA = $this->insertTeam($competitionId, $leaderA->id, 'Tim Alpha', 2, 4);
        $teamB = $this->insertTeam($competitionId, $leaderB->id, 'Tim Beta', 2, 4);

        // BR-01: anggota ACTIVE ganda pada kompetisi yang sama ditolak, tetapi riwayat LEFT tidak menghalangi
        DB::table('team_members')->insert([
            'team_id' => $teamA,
            'competition_id' => $competitionId,
            'user_id' => $student->id,
            'status' => 'LEFT',
            'joined_at' => now()->subDay(),
            'left_at' => now()->subHours(2),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('team_members')->insert([
            'team_id' => $teamA,
            'competition_id' => $competitionId,
            'user_id' => $student->id,
            'status' => 'ACTIVE',
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertQueryFailsWithConstraint(function () use ($teamB, $competitionId, $student): void {
            DB::table('team_members')->insert([
                'team_id' => $teamB,
                'competition_id' => $competitionId,
                'user_id' => $student->id,
                'status' => 'ACTIVE',
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 'uq_team_members_active_user_competition');

        // BR-04: join_requests PENDING ganda ditolak, REJECTED sebelumnya tetap diizinkan
        DB::table('join_requests')->insert([
            'team_id' => $teamB,
            'user_id' => $student->id,
            'status' => 'REJECTED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('join_requests')->insert([
            'team_id' => $teamB,
            'user_id' => $student->id,
            'status' => 'PENDING',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertQueryFailsWithConstraint(function () use ($teamB, $student): void {
            DB::table('join_requests')->insert([
                'team_id' => $teamB,
                'user_id' => $student->id,
                'status' => 'PENDING',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 'uq_join_requests_pending_team_user');

        // invitations PENDING ganda ditolak
        DB::table('invitations')->insert([
            'team_id' => $teamB,
            'sender_id' => $leaderB->id,
            'receiver_id' => $student->id,
            'status' => 'PENDING',
            'expires_at' => now()->addDays(3),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertQueryFailsWithConstraint(function () use ($teamB, $leaderB, $student): void {
            DB::table('invitations')->insert([
                'team_id' => $teamB,
                'sender_id' => $leaderB->id,
                'receiver_id' => $student->id,
                'status' => 'PENDING',
                'expires_at' => now()->addDays(3),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 'uq_invitations_pending_team_receiver');

        // BR-18: maks 1 advisor_request PENDING per tim
        DB::table('advisor_requests')->insert([
            'team_id' => $teamA,
            'sender_id' => $leaderA->id,
            'lecturer_id' => $lecturer->id,
            'message' => 'Mohon kesediaan membimbing tim kami.',
            'status' => 'PENDING',
            'expires_at' => now()->addDays(3),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherLecturer = User::factory()->create();

        $this->assertQueryFailsWithConstraint(function () use ($teamA, $leaderA, $otherLecturer): void {
            DB::table('advisor_requests')->insert([
                'team_id' => $teamA,
                'sender_id' => $leaderA->id,
                'lecturer_id' => $otherLecturer->id,
                'message' => 'Pengajuan kedua saat masih pending.',
                'status' => 'PENDING',
                'expires_at' => now()->addDays(3),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 'uq_advisor_requests_pending_team');
    }

    public function test_on_delete_restrict_protects_creators_leaders_and_message_senders(): void
    {
        $creator = User::factory()->create();
        $leader = User::factory()->create();
        $sender = User::factory()->create();

        $competitionId = $this->insertCompetition($creator->id, 'COMPFEST 2026', 'compfest 2026', 'OPEN', null);
        $teamId = $this->insertTeam($competitionId, $leader->id, 'Tim Garuda', 2, 4);

        $conversationId = DB::table('conversations')->insertGetId([
            'competition_id' => $competitionId,
            'team_id' => $teamId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('messages')->insert([
            'conversation_id' => $conversationId,
            'sender_id' => $sender->id,
            'message' => 'Halo tim!',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // DEC-19: ON DELETE RESTRICT pada competitions.created_by, teams.leader_id, messages.sender_id
        $this->assertQueryFailsWithConstraint(
            fn () => DB::table('users')->where('id', $creator->id)->delete(),
            'competitions_created_by_foreign'
        );

        $this->assertQueryFailsWithConstraint(
            fn () => DB::table('users')->where('id', $leader->id)->delete(),
            'teams_leader_id_foreign'
        );

        $this->assertQueryFailsWithConstraint(
            fn () => DB::table('users')->where('id', $sender->id)->delete(),
            'messages_sender_id_foreign'
        );
    }

    private function insertCompetition(
        int $createdBy,
        string $name,
        string $normalizedName,
        string $status,
        ?string $normalizedGuideUrl
    ): int {
        return DB::table('competitions')->insertGetId([
            'created_by' => $createdBy,
            'name' => $name,
            'normalized_name' => $normalizedName,
            'organizer' => 'Puspresnas',
            'description' => 'Deskripsi kompetisi uji.',
            'competition_type' => 'Nasional',
            'registration_end' => now()->addDays(10),
            'normalized_guide_url' => $normalizedGuideUrl,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertTeam(int $competitionId, int $leaderId, string $name, int $minMembers, int $maxMembers): int
    {
        return DB::table('teams')->insertGetId([
            'competition_id' => $competitionId,
            'leader_id' => $leaderId,
            'name' => $name,
            'description' => 'Deskripsi tim uji.',
            'min_members' => $minMembers,
            'max_members' => $maxMembers,
            'status' => 'OPEN',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Jalankan query dalam savepoint PostgreSQL agar kegagalan constraint
     * tidak membatalkan seluruh transaksi RefreshDatabase.
     */
    private function assertQueryFailsWithConstraint(callable $callback, string $constraintName): void
    {
        try {
            DB::transaction($callback);

            $this->fail("Expected database constraint [{$constraintName}] to fail.");
        } catch (QueryException $exception) {
            $this->assertStringContainsString($constraintName, $exception->getMessage());
        }
    }
}
