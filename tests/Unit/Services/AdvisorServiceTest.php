<?php

namespace Tests\Unit\Services;

use App\Enums\AdvisingStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Exceptions\AdvisorException;
use App\Models\AdvisorRequest;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\LecturerProfile;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\AdvisorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvisorServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(): User
    {
        $user = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $user->id,
            'profile_completion' => 85,
        ]);

        return $user;
    }

    private function createLecturer(
        AdvisingStatus $status = AdvisingStatus::AVAILABLE,
        string $prodi = 'Teknik Informatika',
        string $expertise = 'Artificial Intelligence, Software Engineering',
        bool $isActive = true,
    ): User {
        $user = User::factory()->lecturer()->create(['is_active' => $isActive]);
        LecturerProfile::factory()->create([
            'user_id' => $user->id,
            'prodi' => $prodi,
            'expertise' => $expertise,
            'advising_status' => $status,
        ]);

        return $user;
    }

    /**
     * @return array{team: Team, conversation: Conversation, members: list<User>}
     */
    private function createTeamWithMembers(
        Competition $competition,
        int $activeMembersCount = 2,
        int $minMembers = 2,
        int $maxMembers = 4,
        TeamStatus $status = TeamStatus::OPEN,
    ): array {
        $leader = $this->createStudent();

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'min_members' => $minMembers,
            'max_members' => $maxMembers,
            'status' => $status,
        ]);

        $conversation = Conversation::factory()->create([
            'competition_id' => $competition->id,
            'team_id' => $team->id,
        ]);

        $members = [$leader];

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
            'joined_at' => now()->subDays(2),
        ]);

        ConversationMember::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $leader->id,
            'joined_at' => now()->subDays(2),
        ]);

        for ($i = 1; $i < $activeMembersCount; $i++) {
            $member = $this->createStudent();
            $members[] = $member;

            TeamMember::factory()->create([
                'team_id' => $team->id,
                'competition_id' => $competition->id,
                'user_id' => $member->id,
                'role_name' => 'Anggota Umum',
                'status' => TeamMemberStatus::ACTIVE,
                'joined_at' => now()->subDay(),
            ]);

            ConversationMember::query()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $member->id,
                'joined_at' => now()->subDay(),
            ]);
        }

        return ['team' => $team, 'conversation' => $conversation, 'members' => $members];
    }

    public function test_list_available_lecturers_filters_search_prodi_and_counts_only_non_completed_teams(): void
    {
        $service = app(AdvisorService::class);

        $lecturerA = $this->createLecturer(AdvisingStatus::AVAILABLE, 'Teknik Informatika', 'Machine Learning, NLP');
        $lecturerB = $this->createLecturer(AdvisingStatus::FULL, 'Sistem Informasi', 'Enterprise Architecture');
        $this->createLecturer(AdvisingStatus::AVAILABLE, 'Teknik Informatika', 'Inactive Lecturer', false);

        $competition = Competition::factory()->open()->create();
        ['team' => $activeTeam] = $this->createTeamWithMembers($competition, 2, 2, 4, TeamStatus::OPEN);
        $activeTeam->update(['advisor_id' => $lecturerA->id]);

        ['team' => $completedTeam] = $this->createTeamWithMembers($competition, 2, 2, 4, TeamStatus::COMPLETED);
        $completedTeam->update(['advisor_id' => $lecturerA->id]);

        $all = $service->listAvailableLecturers();
        $this->assertCount(2, $all);
        $this->assertSame($lecturerA->id, $all->first()->id);
        $this->assertSame(1, (int) $all->first()->active_teams_count);

        $bySearch = $service->listAvailableLecturers(search: 'NLP');
        $this->assertCount(1, $bySearch);
        $this->assertSame($lecturerA->id, $bySearch->first()->id);

        $byProdi = $service->listAvailableLecturers(prodi: 'Sistem Informasi');
        $this->assertCount(1, $byProdi);
        $this->assertSame($lecturerB->id, $byProdi->first()->id);
    }

    public function test_create_request_enforces_min_members_single_pending_and_available_lecturer(): void
    {
        $service = app(AdvisorService::class);
        $competition = Competition::factory()->open()->create([
            'registration_end' => now()->addDays(2),
        ]);

        // BR-17 / AC-09.1: min_members = 3, active = 2 -> ditolak
        ['team' => $smallTeam, 'members' => $smallMembers] = $this->createTeamWithMembers($competition, 2, 3, 4);
        $lecturer1 = $this->createLecturer(AdvisingStatus::AVAILABLE);
        $lecturer2 = $this->createLecturer(AdvisingStatus::AVAILABLE);
        $fullLecturer = $this->createLecturer(AdvisingStatus::FULL);

        try {
            $service->createRequest($smallMembers[0], $smallTeam, $lecturer1, 'Mohon bimbingannya untuk tim kami.');
            $this->fail('Expected AdvisorException for min_members violation.');
        } catch (AdvisorException $e) {
            $this->assertSame('warning', $e->flashType);
        }

        // Tim memenuhi syarat min_members
        ['team' => $readyTeam, 'members' => $readyMembers] = $this->createTeamWithMembers($competition, 3, 3, 4);

        // Dosen FULL ditolak
        try {
            $service->createRequest($readyMembers[0], $readyTeam, $fullLecturer, 'Mohon bimbingannya untuk tim kami.');
            $this->fail('Expected AdvisorException for FULL lecturer.');
        } catch (AdvisorException $e) {
            $this->assertSame('warning', $e->flashType);
        }

        // Kirim pengajuan valid; expires_at harus terpotong oleh competition->registration_end
        $req = $service->createRequest($readyMembers[0], $readyTeam, $lecturer1, 'Mohon kesediaan Bapak membimbing tim kami.', 10);
        $this->assertSame(RequestStatus::PENDING, $req->status);
        $this->assertTrue($req->expires_at->lessThanOrEqualTo($competition->registration_end));

        // BR-18 / AC-09.2: masih ada 1 PENDING -> tolak pengajuan kedua
        try {
            $service->createRequest($readyMembers[0], $readyTeam, $lecturer2, 'Mohon bimbingannya untuk tim kami.');
            $this->fail('Expected AdvisorException for second PENDING request.');
        } catch (AdvisorException $e) {
            $this->assertSame('warning', $e->flashType);
        }
    }

    public function test_accept_request_allows_multi_team_joins_chat_and_notifies_all_active_members(): void
    {
        $service = app(AdvisorService::class);
        $lecturer = $this->createLecturer(AdvisingStatus::AVAILABLE);
        $competition = Competition::factory()->open()->create();

        for ($i = 1; $i <= 3; $i++) {
            ['team' => $team, 'conversation' => $conversation, 'members' => $members] = $this->createTeamWithMembers($competition, 2, 2, 4);

            $req = $service->createRequest($members[0], $team, $lecturer, "Pengajuan bimbingan tim ke-{$i} untuk lomba ini.");
            $updatedTeam = $service->acceptRequest($req, $lecturer);

            $this->assertSame($lecturer->id, $updatedTeam->advisor_id);
            $this->assertDatabaseHas('conversation_members', [
                'conversation_id' => $conversation->id,
                'user_id' => $lecturer->id,
            ]);
            foreach ($members as $member) {
                $this->assertDatabaseHas('notifications', [
                    'user_id' => $member->id,
                    'type' => 'advisor_request_accepted',
                ]);
            }
        }

        $this->assertSame(3, $lecturer->advisedTeams()->count());
    }

    public function test_detach_and_resign_follow_br21_rules(): void
    {
        $service = app(AdvisorService::class);
        $lecturer = $this->createLecturer(AdvisingStatus::AVAILABLE);
        $competition = Competition::factory()->open()->create();

        ['team' => $team, 'conversation' => $conversation, 'members' => $members] = $this->createTeamWithMembers($competition, 2, 2, 4);
        $req = $service->createRequest($members[0], $team, $lecturer, 'Mohon bimbingan tim kami pada lomba ini.');
        $service->acceptRequest($req, $lecturer);

        // Detach saat OPEN sukses & keluar dari conversation_members
        $service->detachByLeader($team->fresh(), $members[0]);
        $this->assertNull($team->fresh()->advisor_id);
        $this->assertDatabaseMissing('conversation_members', [
            'conversation_id' => $conversation->id,
            'user_id' => $lecturer->id,
        ]);

        // Terima lagi lalu tutup kompetisi -> detach ditolak, resign tanpa alasan ditolak, resign dengan alasan sukses
        $req2 = $service->createRequest($members[0], $team->fresh(), $lecturer, 'Mohon bimbingan kembali untuk tim kami.');
        $service->acceptRequest($req2, $lecturer);
        $competition->update(['status' => 'CLOSED']);

        try {
            $service->detachByLeader($team->fresh(), $members[0]);
            $this->fail('Expected AdvisorException when detaching on CLOSED competition.');
        } catch (AdvisorException) {
            $this->assertSame($lecturer->id, $team->fresh()->advisor_id);
        }

        try {
            $service->resignByLecturer($team->fresh(), $lecturer, null);
            $this->fail('Expected AdvisorException when resigning without reason on CLOSED competition.');
        } catch (AdvisorException $e) {
            $this->assertSame('warning', $e->flashType);
        }

        $service->resignByLecturer($team->fresh(), $lecturer, 'Ada penugasan mendadak dari fakultas.');
        $this->assertNull($team->fresh()->advisor_id);
        $this->assertDatabaseMissing('conversation_members', [
            'conversation_id' => $conversation->id,
            'user_id' => $lecturer->id,
        ]);
    }
}
