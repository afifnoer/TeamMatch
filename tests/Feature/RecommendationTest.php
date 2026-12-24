<?php

namespace Tests\Feature;

use App\Contracts\RecommendationEngineInterface;
use App\Enums\AvailabilityStatus;
use App\Enums\SkillLevel;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Jobs\PersistRecommendationHistoryJob;
use App\Models\Competition;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use App\Support\RecommendationCacheInvalidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RecommendationTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(
        int $completion = 85,
        AvailabilityStatus $availability = AvailabilityStatus::AVAILABLE,
        array $userAttrs = [],
        array $profileAttrs = [],
    ): User {
        $user = User::factory()->student()->create($userAttrs);
        StudentProfile::factory()->create(array_merge([
            'user_id' => $user->id,
            'profile_completion' => $completion,
            'availability_status' => $availability,
        ], $profileAttrs));

        return $user;
    }

    private function createTeamWithLeader(User $leader, Competition $competition, array $teamAttrs = []): Team
    {
        $team = Team::factory()->create(array_merge([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'min_members' => 2,
            'max_members' => 4,
            'status' => TeamStatus::OPEN,
        ], $teamAttrs));

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        return $team;
    }

    public function test_mode_a_and_mode_b_candidate_filtering_enforces_ac101_ac102_ac103_and_history_job(): void
    {
        Queue::fake();

        /** @var RecommendationEngineInterface $engine */
        $engine = app(RecommendationEngineInterface::class);

        $openComp = Competition::factory()->open()->create();
        $closedComp = Competition::factory()->closed()->create();

        $leader1 = $this->createStudent();
        $leader2 = $this->createStudent();
        $leader3 = $this->createStudent();
        $leaderClosed = $this->createStudent();

        $openTeam = $this->createTeamWithLeader($leader1, $openComp, ['name' => 'Tim Open Valid', 'status' => TeamStatus::OPEN, 'max_members' => 4]);
        $closedTeam = $this->createTeamWithLeader($leader2, $openComp, ['name' => 'Tim Closed', 'status' => TeamStatus::CLOSED, 'max_members' => 4]);
        $fullTeam = $this->createTeamWithLeader($leader3, $openComp, ['name' => 'Tim Full', 'status' => TeamStatus::FULL, 'max_members' => 2]);
        $closedCompTeam = $this->createTeamWithLeader($leaderClosed, $closedComp, ['name' => 'Tim Lomba Tutup', 'status' => TeamStatus::OPEN]);

        $eligibleStudent = $this->createStudent(90, AvailabilityStatus::AVAILABLE);
        $unavailableStudent = $this->createStudent(90, AvailabilityStatus::NOT_AVAILABLE);
        $incompleteStudent = $this->createStudent(60, AvailabilityStatus::AVAILABLE);
        $busyStudent = $this->createStudent(90, AvailabilityStatus::AVAILABLE);

        // busyStudent sudah aktif di fullTeam pada kompetisi sama
        TeamMember::factory()->create([
            'team_id' => $fullTeam->id,
            'competition_id' => $openComp->id,
            'user_id' => $busyStudent->id,
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // AC-10.2: Mode A hanya kembalikan Tim OPEN yang masih punya slot; tolak kompetisi CLOSED
        $modeAResults = $engine->recommendTeamsForStudent($eligibleStudent, $openComp);
        $this->assertCount(1, $modeAResults);
        $this->assertSame($openTeam->id, $modeAResults->first()['team_id']);
        $this->assertArrayHasKey('score', $modeAResults->first());
        $this->assertArrayHasKey('breakdown', $modeAResults->first());
        $this->assertNotEmpty($modeAResults->first()['reasons']); // AC-10.3

        $this->assertTrue($engine->recommendTeamsForStudent($eligibleStudent, $closedComp)->isEmpty());

        // AC-10.1: Mode B menyaring keluar NOT_AVAILABLE, profil < 70%, dan mahasiswa aktif di tim lain pada lomba sama
        $modeBResults = $engine->recommendStudentsForTeam($openTeam);
        $candidateIds = $modeBResults->pluck('candidate_user_id')->all();

        $this->assertContains($eligibleStudent->id, $candidateIds);
        $this->assertNotContains($unavailableStudent->id, $candidateIds);
        $this->assertNotContains($incompleteStudent->id, $candidateIds);
        $this->assertNotContains($busyStudent->id, $candidateIds);
        $this->assertNotContains($leader1->id, $candidateIds);

        // Mode B pada kompetisi CLOSED -> kosong
        $this->assertTrue($engine->recommendStudentsForTeam($closedCompTeam)->isEmpty());

        // PersistRecommendationHistoryJob ter-dispatch dan bisa menulis ke tabel recommendations
        Queue::assertPushed(PersistRecommendationHistoryJob::class);

        $firstItem = $modeAResults->first();
        (new PersistRecommendationHistoryJob([[
            'request_user_id' => $eligibleStudent->id,
            'team_id' => $openTeam->id,
            'candidate_user_id' => $eligibleStudent->id,
            'competition_id' => $openComp->id,
            'score' => $firstItem['score'],
            'mode' => 'rule_based',
            'breakdown' => $firstItem['breakdown'],
            'explanation' => $firstItem['reasons'],
            'algorithm_version' => 'rule_v1.0',
            'created_at' => now()->toDateTimeString(),
        ]]))->handle();

        $this->assertDatabaseHas('recommendations', [
            'request_user_id' => $eligibleStudent->id,
            'team_id' => $openTeam->id,
            'competition_id' => $openComp->id,
            'mode' => 'rule_based',
            'algorithm_version' => 'rule_v1.0',
        ]);
    }

    public function test_anti_n_plus_one_query_count_remains_constant_and_cache_invalidates_on_update(): void
    {
        Queue::fake();

        /** @var RecommendationEngineInterface $engine */
        $engine = app(RecommendationEngineInterface::class);
        $competition = Competition::factory()->open()->create();
        $laravel = Skill::factory()->create(['name' => 'Laravel']);
        $react = Skill::factory()->create(['name' => 'React']);

        $student = $this->createStudent(90);
        $interest = Interest::factory()->create(['name' => 'Software Engineering']);
        $student->interests()->sync([$interest->id]);

        // Buat 2 tim dulu -> ukur jumlah query konstan (baseline N = 2)
        for ($i = 0; $i < 2; $i++) {
            $leader = $this->createStudent(85);
            $team = $this->createTeamWithLeader($leader, $competition, ['name' => "Tim Scale {$i}"]);
            $req = TeamRequirement::factory()->create(['team_id' => $team->id, 'role_name' => 'Backend', 'quota' => 1]);
            $req->skills()->sync([$laravel->id, $react->id]);
        }

        $student->load(['studentProfile', 'skills', 'interests', 'availabilities']);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $runWith2 = $engine->recommendTeamsForStudent($student, $competition);
        $queriesWith2 = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertCount(2, $runWith2);

        // Tambah 6 tim lagi (total N = 8) & invalidasi cache -> buktikan query tetap O(1) konstan
        for ($i = 2; $i < 8; $i++) {
            $leader = $this->createStudent(85);
            $team = $this->createTeamWithLeader($leader, $competition, ['name' => "Tim Scale {$i}"]);
            $req = TeamRequirement::factory()->create(['team_id' => $team->id, 'role_name' => 'Backend', 'quota' => 1]);
            $req->skills()->sync([$laravel->id, $react->id]);
        }

        RecommendationCacheInvalidator::invalidateForCompetition($competition->id);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $firstRun = $engine->recommendTeamsForStudent($student, $competition);
        $missQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertCount(8, $firstRun);
        // Bukti ketat Anti-N+1: jumlah SQL query untuk 8 tim sama persis dengan 2 tim (O(1) konstan)
        $this->assertSame($queriesWith2, $missQueries);

        $initialScore = $firstRun->first()['score'];

        // Cache hit Mode A -> tidak menghitung ulang skor (tidak men-query team_availabilities)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $cachedRun = $engine->recommendTeamsForStudent($student, $competition);
        $hitQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame($initialScore, $cachedRun->first()['score']);
        $queriedAvailabilitiesOnHit = collect($hitQueries)->contains(
            static fn (array $q): bool => str_contains(strtolower($q['query']), 'team_availabilities')
        );
        $this->assertFalse($queriedAvailabilitiesOnHit);

        // Regression test Laravel 13 database cache (serializable_classes => false): repeat call tetap sukses
        config(['cache.default' => 'database']);
        $dbRun1 = $engine->recommendTeamsForStudent($student, $competition);
        $dbRun2 = $engine->recommendTeamsForStudent($student, $competition);
        $this->assertSame($dbRun1->first()['score'], $dbRun2->first()['score']);
        config(['cache.default' => 'array']);

        // Invalidasi cache otomatis saat mahasiswa menyinkronkan skill baru
        $this->actingAs($student)
            ->put(route('student.profile.skills.sync'), [
                'skills' => [
                    ['skill_id' => $laravel->id, 'level' => SkillLevel::ADVANCED->value],
                    ['skill_id' => $react->id, 'level' => SkillLevel::ADVANCED->value],
                ],
            ])
            ->assertRedirect(route('student.profile.edit'));

        $refreshedStudent = $student->fresh(['studentProfile', 'skills', 'interests', 'availabilities']);
        $afterSkillUpdate = $engine->recommendTeamsForStudent($refreshedStudent, $competition);

        // Skor meningkat signifikan karena S_skill naik dari 0% -> 100%
        $this->assertGreaterThan($initialScore, $afterSkillUpdate->first()['score']);
        $this->assertSame(100.0, $afterSkillUpdate->first()['breakdown']['skill']);
    }

    public function test_explore_teams_tab3_candidates_and_student_dashboard_render_without_pii(): void
    {
        Queue::fake();

        $competition = Competition::factory()->open()->create(['name' => 'GEMASTIK 2026']);
        $leader = $this->createStudent(90, AvailabilityStatus::AVAILABLE, ['email' => 'leader.secret@kampus.ac.id'], ['nim' => '2309990001']);
        $candidate = $this->createStudent(90, AvailabilityStatus::AVAILABLE, ['name' => 'Aulia Kandidat', 'email' => 'aulia.secret@kampus.ac.id'], ['nim' => '2309990002', 'prodi' => 'Sains Data']);

        $openTeam = $this->createTeamWithLeader($leader, $competition, ['name' => 'Tim Terbuka Jaya', 'status' => TeamStatus::OPEN]);
        $closedTeam = $this->createTeamWithLeader($this->createStudent(), $competition, ['name' => 'Tim Tertutup Rahasia', 'status' => TeamStatus::CLOSED]);

        $feReq = TeamRequirement::factory()->create(['team_id' => $openTeam->id, 'role_name' => 'Frontend Developer', 'quota' => 1]);
        $react = Skill::factory()->create(['name' => 'React']);
        $feReq->skills()->sync([$react->id]);
        $candidate->skills()->sync([$react->id => ['level' => SkillLevel::ADVANCED->value]]);

        // Mode A (/teams/explore?tab=recommended)
        $this->actingAs($candidate)
            ->get(route('teams.explore', ['tab' => 'recommended', 'competition_id' => $competition->id]))
            ->assertOk()
            ->assertSee('Tim Terbuka Jaya')
            ->assertSee('Kecocokan')
            ->assertDontSee('Tim Tertutup Rahasia')
            ->assertDontSee('leader.secret@kampus.ac.id')
            ->assertDontSee('2309990001');

        // AC-06.1: Tab Semua Tim secara default hanya tampilkan OPEN
        $this->actingAs($candidate)
            ->get(route('teams.explore', ['tab' => 'all']))
            ->assertOk()
            ->assertSee('Tim Terbuka Jaya')
            ->assertDontSee('Tim Tertutup Rahasia');

        // Tab 3 Cari Kandidat (Mode B) tanpa PII (SR-03)
        $this->actingAs($leader)
            ->get(route('teams.show', ['team' => $openTeam, 'tab' => 'candidates', 'team_requirement_id' => $feReq->id]))
            ->assertOk()
            ->assertSee('Aulia Kandidat')
            ->assertSee('Undang ke Tim')
            ->assertDontSee('aulia.secret@kampus.ac.id')
            ->assertDontSee('2309990002');

        // Dashboard Mahasiswa tampilkan Rekomendasi Tim Teratas & Kompetisi Segera Tutup
        $this->actingAs($candidate)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Rekomendasi Tim Teratas')
            ->assertSee('Tim Terbuka Jaya')
            ->assertSee('GEMASTIK 2026');
    }

    public function test_cross_competition_recommendations_rank_teams_across_all_eligible_open_competitions(): void
    {
        Queue::fake();

        /** @var RecommendationEngineInterface $engine */
        $engine = app(RecommendationEngineInterface::class);

        $laravel = Skill::factory()->create(['name' => 'Laravel']);
        $python = Skill::factory()->create(['name' => 'Python']);
        $ai = Interest::factory()->create(['name' => 'Artificial Intelligence']);

        // Comp A (deadline lebih dekat, tapi skor kecocokan lebih rendah)
        $compA = Competition::factory()->open()->create([
            'name' => 'Lomba Alpha 2026',
            'registration_end' => now()->addDays(4),
        ]);
        // Comp B (deadline lebih jauh, tapi skill & minat cocok 100% -> skor jauh lebih tinggi)
        $compB = Competition::factory()->open()->create([
            'name' => 'Lomba Beta AI 2026',
            'registration_end' => now()->addDays(12),
        ]);
        // Comp C (OPEN, tapi mahasiswa sudah aktif di tim pada lomba ini -> wajib dikecualikan BR-01)
        $compC = Competition::factory()->open()->create([
            'name' => 'Lomba Gamma Sudah Gabung 2026',
            'registration_end' => now()->addDays(6),
        ]);
        // Comp D (CLOSED -> wajib dikecualikan)
        $compD = Competition::factory()->closed()->create([
            'name' => 'Lomba Delta Arsip 2025',
        ]);

        $student = $this->createStudent(90, AvailabilityStatus::AVAILABLE, [], ['prodi' => 'Teknik Informatika']);
        $student->skills()->sync([$laravel->id => ['level' => SkillLevel::ADVANCED->value]]);
        $student->interests()->sync([$ai->id]);

        $teamA = $this->createTeamWithLeader($this->createStudent(), $compA, ['name' => 'Tim Alpha Umum']);
        $reqA = TeamRequirement::factory()->create(['team_id' => $teamA->id, 'role_name' => 'Data Scientist', 'quota' => 1]);
        $reqA->skills()->sync([$python->id]);

        $teamB = $this->createTeamWithLeader($this->createStudent(), $compB, ['name' => 'Tim Beta Cocok Banget']);
        $reqB = TeamRequirement::factory()->create(['team_id' => $teamB->id, 'role_name' => 'Backend Laravel', 'quota' => 1]);
        $reqB->skills()->sync([$laravel->id]);
        $teamB->interests()->sync([$ai->id]);

        // Mahasiswa sudah aktif di salah satu tim pada Comp C, dan ada tim lain OPEN di Comp C
        $joinedTeamC = $this->createTeamWithLeader($this->createStudent(), $compC, ['name' => 'Tim Gamma Milik Sendiri']);
        TeamMember::factory()->create([
            'team_id' => $joinedTeamC->id,
            'competition_id' => $compC->id,
            'user_id' => $student->id,
            'status' => TeamMemberStatus::ACTIVE,
        ]);
        $otherTeamC = $this->createTeamWithLeader($this->createStudent(), $compC, ['name' => 'Tim Gamma Lain']);

        $teamD = $this->createTeamWithLeader($this->createStudent(), $compD, ['name' => 'Tim Delta Arsip']);

        // 1. Service lintas semua kompetisi OPEN mengurutkan Tim Beta (skor lebih tinggi) di atas Tim Alpha
        $crossResults = $engine->recommendTeamsAcrossOpenCompetitions($student);

        $this->assertCount(2, $crossResults);
        $this->assertSame([$teamB->id, $teamA->id], $crossResults->pluck('team_id')->all());
        $this->assertSame([$compB->id, $compA->id], $crossResults->pluck('competition_id')->all());
        $this->assertGreaterThan($crossResults[1]['score'], $crossResults[0]['score']);
        $this->assertNotContains($otherTeamC->id, $crossResults->pluck('team_id')->all());
        $this->assertNotContains($teamD->id, $crossResults->pluck('team_id')->all());

        // 2. History job mencatat competition_id masing-masing tim
        Queue::assertPushed(PersistRecommendationHistoryJob::class, static function (PersistRecommendationHistoryJob $job) use ($teamA, $teamB, $compA, $compB): bool {
            $byTeam = collect($job->records)->keyBy('team_id');

            return $byTeam->get($teamB->id)['competition_id'] === $compB->id
                && $byTeam->get($teamA->id)['competition_id'] === $compA->id;
        });

        // 3. Cache hit tidak menghitung ulang team_availabilities, dan invalidateForTeam menyegarkan cache lintas lomba
        DB::flushQueryLog();
        DB::enableQueryLog();
        $cachedCross = $engine->recommendTeamsAcrossOpenCompetitions($student);
        $hitQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame([$teamB->id, $teamA->id], $cachedCross->pluck('team_id')->all());
        $this->assertFalse(collect($hitQueries)->contains(
            static fn (array $q): bool => str_contains(strtolower($q['query']), 'team_availabilities')
        ));

        $teamA->update(['status' => TeamStatus::CLOSED]);
        RecommendationCacheInvalidator::invalidateForTeam($teamA);

        $afterInvalidate = $engine->recommendTeamsAcrossOpenCompetitions($student);
        $this->assertSame([$teamB->id], $afterInvalidate->pluck('team_id')->all());

        // Buka lagi Team A untuk uji halaman UI
        $teamA->update(['status' => TeamStatus::OPEN]);
        RecommendationCacheInvalidator::invalidateForTeam($teamA);

        // 4. Halaman Cari Tim default (tanpa competition_id) menampilkan mode Semua Kompetisi Aktif
        $this->actingAs($student)
            ->get(route('teams.explore'))
            ->assertOk()
            ->assertSee('Semua Kompetisi Aktif (OPEN)')
            ->assertSeeInOrder(['Tim Beta Cocok Banget', 'Tim Alpha Umum'])
            ->assertSee('Lomba Beta AI 2026')
            ->assertSee('Lomba Alpha 2026')
            ->assertDontSee('Tim Gamma Lain')
            ->assertDontSee('Tim Delta Arsip');

        // 5. Filter per kompetisi (?competition_id=compA) hanya menampilkan tim dari Comp A
        $this->actingAs($student)
            ->get(route('teams.explore', ['tab' => 'recommended', 'competition_id' => $compA->id]))
            ->assertOk()
            ->assertSee('Tim Alpha Umum')
            ->assertDontSee('Tim Beta Cocok Banget');

        // 6. Dashboard Mahasiswa menampilkan 3 rekomendasi teratas lintas semua kompetisi (Tim Beta di atas Tim Alpha)
        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Lintas Semua Lomba')
            ->assertSeeInOrder(['Tim Beta Cocok Banget', 'Tim Alpha Umum']);
    }
}
