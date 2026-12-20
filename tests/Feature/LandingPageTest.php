<?php

namespace Tests\Feature;

use App\Enums\TeamStatus;
use App\Models\AdvisorRequest;
use App\Models\Availability;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Models\LecturerProfile;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_only_open_competitions_with_accurate_stats_and_no_pii(): void
    {
        Cache::forget('landing:public_data');

        $student = User::factory()->student()->create([
            'email' => 'rahasia.mahasiswa@example.ac.id',
        ]);
        StudentProfile::factory()->for($student)->create([
            'nim' => '2399999999',
        ]);

        $inactiveStudent = User::factory()->student()->inactive()->create([
            'email' => 'nonaktif@example.ac.id',
        ]);
        StudentProfile::factory()->for($inactiveStudent)->create([
            'nim' => '2388888888',
        ]);

        $lecturer = User::factory()->lecturer()->create([
            'email' => 'dosen.rahasia@example.ac.id',
        ]);
        LecturerProfile::factory()->for($lecturer)->create();

        $openCompetition = Competition::factory()->open()->verified()->create([
            'created_by' => $lecturer->id,
            'name' => 'GEMASTIK 2026 Live Test',
            'normalized_name' => 'gemastik 2026 live test',
        ]);

        $closedCompetition = Competition::factory()->closed()->verified()->create([
            'created_by' => $lecturer->id,
            'name' => 'Lomba Arsip Ditutup 2025',
            'normalized_name' => 'lomba arsip ditutup 2025',
        ]);

        // 2 tim OPEN & 1 tim CLOSED pada lomba OPEN (hanya 2 yang masuk open_teams_count)
        Team::factory()->count(2)->open()->create([
            'competition_id' => $openCompetition->id,
            'leader_id' => $student->id,
        ]);
        Team::factory()->closed()->create([
            'competition_id' => $openCompetition->id,
            'leader_id' => $student->id,
        ]);

        $response = $this->get(route('landing'));

        $response->assertOk();
        // AC-01.1: hanya lomba OPEN yang tampil, lomba CLOSED tidak tampil
        $response->assertSee('GEMASTIK 2026 Live Test', false);
        $response->assertDontSee('Lomba Arsip Ditutup 2025', false);

        // Statistik agregat & open_teams_count akurat
        $response->assertViewHas('stats', [
            'open_competitions_count' => 1,
            'teams_count' => 3,
            'students_count' => 1,
            'lecturers_count' => 1,
        ]);

        $viewCompetitions = $response->viewData('competitions');
        $this->assertCount(1, $viewCompetitions);
        $this->assertSame(2, $viewCompetitions->first()['open_teams_count']);

        // AC-01.2 & SR-03: tidak ada kebocoran email maupun NIM pengguna di HTML publik
        $response->assertDontSee('rahasia.mahasiswa@example.ac.id', false);
        $response->assertDontSee('dosen.rahasia@example.ac.id', false);
        $response->assertDontSee('2399999999', false);
        $response->assertDontSee('2388888888', false);
    }

    public function test_seeders_are_idempotent_and_populate_demo_data(): void
    {
        $this->seed();
        $firstCounts = [
            'users' => User::query()->count(),
            'skills' => Skill::query()->count(),
            'interests' => Interest::query()->count(),
            'competitions' => Competition::query()->count(),
            'teams' => Team::query()->count(),
            'conversations' => Conversation::query()->count(),
        ];

        // Menjalankan seeder ulang tidak boleh error atau menggandakan data demo
        $this->seed();

        $this->assertGreaterThanOrEqual(20, $firstCounts['users']); // Admin + Dosen + Mahasiswa
        $this->assertGreaterThanOrEqual(25, $firstCounts['skills']);
        $this->assertGreaterThanOrEqual(12, $firstCounts['interests']);
        $this->assertGreaterThanOrEqual(10, $firstCounts['competitions']); // OPEN + CLOSED
        $this->assertGreaterThanOrEqual(8, $firstCounts['teams']);
        $this->assertSame($firstCounts['teams'], $firstCounts['conversations']);

        $this->assertSame($firstCounts['users'], User::query()->count());
        $this->assertSame($firstCounts['competitions'], Competition::query()->count());
        $this->assertSame($firstCounts['teams'], Team::query()->count());
        $this->assertSame($firstCounts['conversations'], Conversation::query()->count());
    }

    public function test_all_core_model_factories_create_valid_records(): void
    {
        $student = User::factory()->student()->create();
        $candidate = User::factory()->student()->create();
        $lecturer = User::factory()->lecturer()->create();

        StudentProfile::factory()->for($student)->create();
        LecturerProfile::factory()->for($lecturer)->create();
        Skill::factory()->create();
        Interest::factory()->create();
        Availability::factory()->for($student)->create();

        $competition = Competition::factory()->open()->verified()->create(['created_by' => $lecturer->id]);
        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $student->id,
            'status' => TeamStatus::OPEN,
        ]);
        $requirement = TeamRequirement::factory()->for($team)->create();
        TeamMember::factory()->leader()->for($team)->for($student)->create();
        JoinRequest::factory()->for($team)->for($candidate)->create(['team_requirement_id' => $requirement->id]);
        Invitation::factory()->for($team)->create([
            'sender_id' => $student->id,
            'receiver_id' => $candidate->id,
            'team_requirement_id' => $requirement->id,
        ]);
        AdvisorRequest::factory()->for($team)->create([
            'sender_id' => $student->id,
            'lecturer_id' => $lecturer->id,
        ]);
        Notification::factory()->for($candidate)->create();
        $conversation = Conversation::factory()->for($team)->create();
        Message::factory()->for($conversation)->create(['sender_id' => $student->id]);

        $this->assertDatabaseCount('team_members', 1);
        $this->assertDatabaseCount('join_requests', 1);
        $this->assertDatabaseCount('invitations', 1);
        $this->assertDatabaseCount('advisor_requests', 1);
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_landing_page_works_across_cached_requests_with_serialized_database_store(): void
    {
        $admin = User::factory()->admin()->create();
        Competition::factory()->open()->verified()->create([
            'created_by' => $admin->id,
            'name' => 'Lomba Cache Serialisasi 2026',
        ]);

        config([
            'cache.default' => 'database',
            'cache.serializable_classes' => false,
        ]);
        Cache::store('database')->forget('landing:public_data');

        // Request 1: mengisi database cache
        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Lomba Cache Serialisasi 2026');

        // Request 2: membaca hasil unserialize dari database cache (allowed_classes = false)
        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Lomba Cache Serialisasi 2026');
    }
}
