<?php

namespace Tests\Unit\Services;

use App\Enums\DayOfWeek;
use App\Enums\SkillLevel;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Models\Availability;
use App\Models\Competition;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamAvailability;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use App\Services\RuleBasedRecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuleBasedRecommendationServiceTest extends TestCase
{
    use RefreshDatabase;

    private RuleBasedRecommendationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RuleBasedRecommendationService::class);
    }

    public function test_exact_five_parameter_math_overlap_minutes_and_prodi_majority(): void
    {
        $competition = Competition::factory()->open()->create();

        $laravel = Skill::factory()->create(['name' => 'Laravel']);
        $react = Skill::factory()->create(['name' => 'React']);
        $docker = Skill::factory()->create(['name' => 'Docker']);

        $ai = Interest::factory()->create(['name' => 'Artificial Intelligence']);
        $web = Interest::factory()->create(['name' => 'Web Development']);

        $leader = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $leader->id, 'prodi' => 'Teknik Informatika']);

        $memberSameProdi = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $memberSameProdi->id, 'prodi' => 'Teknik Informatika']);

        $memberOtherProdi = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $memberOtherProdi->id, 'prodi' => 'Sistem Informasi']);

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'min_members' => 2,
            'max_members' => 5,
            'status' => TeamStatus::OPEN,
        ]);

        foreach ([$leader, $memberSameProdi, $memberOtherProdi] as $u) {
            TeamMember::factory()->create([
                'team_id' => $team->id,
                'competition_id' => $competition->id,
                'user_id' => $u->id,
                'status' => TeamMemberStatus::ACTIVE,
            ]);
        }

        // Open requirement butuh 3 skill: Laravel, React, Docker
        $req = TeamRequirement::factory()->create([
            'team_id' => $team->id,
            'role_name' => 'Fullstack',
            'quota' => 2,
        ]);
        $req->skills()->sync([$laravel->id, $react->id, $docker->id]);

        // Team punya 2 minat: AI & Web
        $team->interests()->sync([$ai->id, $web->id]);

        // Team punya 2 slot jadwal:
        // Slot 1: MONDAY 18:00-20:00 (120 menit) -> student 19:00-21:00 -> overlap 60/120 = 0.5
        // Slot 2: SATURDAY 09:00-11:00 (120 menit) -> student 08:00-12:00 -> overlap 120/120 = 1.0
        // S_avail = ((0.5 + 1.0) / 2) * 100 = 75.0
        TeamAvailability::query()->create(['team_id' => $team->id, 'day' => DayOfWeek::MONDAY, 'start_time' => '18:00:00', 'end_time' => '20:00:00']);
        TeamAvailability::query()->create(['team_id' => $team->id, 'day' => DayOfWeek::SATURDAY, 'start_time' => '09:00:00', 'end_time' => '11:00:00']);

        // Candidate student:
        // - Skills: Laravel & React -> 2/3 = 66.6667 -> 66.67
        // - Interests: AI -> 1/2 = 50.0
        // - Availabilities: MONDAY 19:00-21:00 & SATURDAY 08:00-12:00 -> 75.0
        // - Experience + Portfolio: both filled -> 100.0
        // - Prodi: 'teknik informatika' (case-insensitive matches majority TI) -> 100.0
        $student = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $student->id,
            'prodi' => 'teknik informatika',
            'experience' => 'Juara 1 Hackathon',
            'portfolio_url' => 'https://github.com/student-demo',
            'profile_completion' => 95,
        ]);
        $student->skills()->sync([
            $laravel->id => ['level' => SkillLevel::ADVANCED->value],
            $react->id => ['level' => SkillLevel::INTERMEDIATE->value],
        ]);
        $student->interests()->sync([$ai->id]);
        Availability::query()->create(['user_id' => $student->id, 'day' => DayOfWeek::MONDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00']);
        Availability::query()->create(['user_id' => $student->id, 'day' => DayOfWeek::SATURDAY, 'start_time' => '08:00:00', 'end_time' => '12:00:00']);

        $team->load(['leader.studentProfile', 'activeMembers.user.studentProfile', 'requirements' => fn ($q) => $q->with('skills')->withCount('activeMembers'), 'interests', 'availabilities']);
        $student->load(['studentProfile', 'skills', 'interests', 'availabilities']);

        $result = $this->service->scorePair($student, $team);

        // Expected total: 0.40*(200/3) + 0.25*50 + 0.20*75 + 0.10*100 + 0.05*100
        // = 26.6667 + 12.5 + 15.0 + 10.0 + 5.0 = 69.1667 -> round(..., 2) = 69.17
        $this->assertSame(69.17, $result['score']);
        $this->assertSame(66.67, $result['breakdown']['skill']);
        $this->assertSame(50.0, $result['breakdown']['interest']);
        $this->assertSame(75.0, $result['breakdown']['availability']);
        $this->assertSame(100.0, $result['breakdown']['experience']);
        $this->assertSame(100.0, $result['breakdown']['prodi']);
        $this->assertNotEmpty($result['reasons']);
    }

    public function test_neutral_score_50_when_team_data_empty_and_zero_avail_when_student_empty(): void
    {
        $competition = Competition::factory()->open()->create();
        $leader = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $leader->id, 'prodi' => 'Ilmu Komputer']);

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'status' => TeamStatus::OPEN,
        ]);
        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // Student tanpa experience, tanpa portfolio, prodi beda, tanpa jadwal
        $student = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $student->id,
            'prodi' => 'Manajemen',
            'experience' => null,
            'portfolio_url' => null,
            'profile_completion' => 75,
        ]);

        // Kondisi 1: Tim kosong semua (no skills, no interests, no availabilities) -> semua netral 50.0
        $team->load(['leader.studentProfile', 'activeMembers.user.studentProfile', 'requirements' => fn ($q) => $q->with('skills')->withCount('activeMembers'), 'interests', 'availabilities']);
        $student->load(['studentProfile', 'skills', 'interests', 'availabilities']);

        $resEmptyTeam = $this->service->scorePair($student, $team);
        // 0.40*50 + 0.25*50 + 0.20*50 + 0.10*0 + 0.05*0 = 20 + 12.5 + 10 = 42.5
        $this->assertSame(42.5, $resEmptyTeam['score']);
        $this->assertSame(50.0, $resEmptyTeam['breakdown']['skill']);
        $this->assertSame(50.0, $resEmptyTeam['breakdown']['interest']);
        $this->assertSame(50.0, $resEmptyTeam['breakdown']['availability']);
        $this->assertSame(0.0, $resEmptyTeam['breakdown']['experience']);
        $this->assertSame(0.0, $resEmptyTeam['breakdown']['prodi']);
        $this->assertNotEmpty($resEmptyTeam['reasons']);

        // Kondisi 2 (DEC-17): Tim punya jadwal (D > 0) tapi mahasiswa belum isi jadwal -> S_avail = 0.0 deterministik
        TeamAvailability::query()->create(['team_id' => $team->id, 'day' => DayOfWeek::TUESDAY, 'start_time' => '19:00:00', 'end_time' => '21:00:00']);
        $team->load('availabilities');

        $resNoStudentAvail = $this->service->scorePair($student, $team);
        $this->assertSame(0.0, $resNoStudentAvail['breakdown']['availability']);
        $this->assertSame(32.5, $resNoStudentAvail['score']);
    }

    public function test_prodi_tie_breaker_falls_back_to_leader_prodi_and_experience_half_score(): void
    {
        $competition = Competition::factory()->open()->create();
        $leader = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $leader->id, 'prodi' => 'Sains Data']);

        $otherMember = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $otherMember->id, 'prodi' => 'Sistem Informasi']);

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'status' => TeamStatus::OPEN,
        ]);

        // Seri 1 vs 1 (Sains Data vs Sistem Informasi) -> tie-breaker = prodi ketua (Sains Data)
        TeamMember::factory()->create(['team_id' => $team->id, 'competition_id' => $competition->id, 'user_id' => $leader->id, 'status' => TeamMemberStatus::ACTIVE]);
        TeamMember::factory()->create(['team_id' => $team->id, 'competition_id' => $competition->id, 'user_id' => $otherMember->id, 'status' => TeamMemberStatus::ACTIVE]);

        $student = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $student->id,
            'prodi' => 'Sains Data',
            'experience' => 'Finalis lomba data',
            'portfolio_url' => null, // hanya 1 dari 2 -> S_exp = 50.0
        ]);

        $team->load(['leader.studentProfile', 'activeMembers.user.studentProfile', 'requirements' => fn ($q) => $q->with('skills')->withCount('activeMembers'), 'interests', 'availabilities']);
        $student->load(['studentProfile', 'skills', 'interests', 'availabilities']);

        $res = $this->service->scorePair($student, $team);
        $this->assertSame(100.0, $res['breakdown']['prodi']);
        $this->assertSame(50.0, $res['breakdown']['experience']);
    }
}
