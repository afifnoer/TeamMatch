<?php

namespace Tests\Feature;

use App\Enums\AdvisingStatus;
use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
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

class AdvisorTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(int $completion = 85, array $userAttrs = [], array $profileAttrs = []): User
    {
        $user = User::factory()->student()->create($userAttrs);
        StudentProfile::factory()->create(array_merge([
            'user_id' => $user->id,
            'profile_completion' => $completion,
        ], $profileAttrs));

        return $user;
    }

    private function createLecturer(
        AdvisingStatus $status = AdvisingStatus::AVAILABLE,
        string $prodi = 'Teknik Informatika',
        string $expertise = 'Artificial Intelligence, Machine Learning',
        array $userAttrs = [],
    ): User {
        $user = User::factory()->lecturer()->create($userAttrs);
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
        int $activeCount = 2,
        int $minMembers = 2,
        int $maxMembers = 4,
        TeamStatus $status = TeamStatus::OPEN,
        ?User $leader = null,
    ): array {
        $leader ??= $this->createStudent();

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

        for ($i = 1; $i < $activeCount; $i++) {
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

    public function test_ac091_rejects_advisor_request_when_active_members_below_min_members(): void
    {
        $competition = Competition::factory()->open()->create();
        ['team' => $team, 'members' => $members] = $this->createTeamWithMembers($competition, activeCount: 2, minMembers: 3, maxMembers: 4);
        $lecturer = $this->createLecturer(AdvisingStatus::AVAILABLE);

        $this->actingAs($members[0])
            ->from(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->post(route('advisor-requests.store', $team), [
                'lecturer_id' => $lecturer->id,
                'message' => 'Mohon kesediaan Bapak membimbing tim kami pada kompetisi ini.',
                'expires_in_days' => 5,
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertSessionHas('warning');

        $this->assertDatabaseCount('advisor_requests', 0);
    }

    public function test_ac092_enforces_single_pending_request_and_blocks_full_lecturer(): void
    {
        $competition = Competition::factory()->open()->create();
        ['team' => $team, 'members' => $members] = $this->createTeamWithMembers($competition, activeCount: 3, minMembers: 3, maxMembers: 4);

        $lecturer1 = $this->createLecturer(AdvisingStatus::AVAILABLE, 'Teknik Informatika', 'AI & Robotics');
        $lecturer2 = $this->createLecturer(AdvisingStatus::AVAILABLE, 'Sistem Informasi', 'Business Intelligence');
        $fullLecturer = $this->createLecturer(AdvisingStatus::FULL, 'Teknik Informatika', 'Cybersecurity');

        // Tolak dosen berstatus FULL
        $this->actingAs($members[0])
            ->from(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->post(route('advisor-requests.store', $team), [
                'lecturer_id' => $fullLecturer->id,
                'message' => 'Mohon kesediaan Bapak membimbing tim kami pada kompetisi ini.',
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertSessionHas('warning');

        $this->assertDatabaseCount('advisor_requests', 0);

        // Pengajuan pertama ke lecturer1 berhasil
        $this->actingAs($members[0])
            ->post(route('advisor-requests.store', $team), [
                'lecturer_id' => $lecturer1->id,
                'message' => 'Mohon kesediaan Bapak membimbing tim kami di bidang AI.',
                'expires_in_days' => 4,
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertSessionHas('success');

        $firstRequest = AdvisorRequest::query()->firstOrFail();
        $this->assertSame(RequestStatus::PENDING, $firstRequest->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $lecturer1->id,
            'type' => 'advisor_request_received',
        ]);

        // AC-09.2 / BR-18: masih ada 1 PENDING -> tolak pengajuan ke dosen kedua
        $this->actingAs($members[0])
            ->from(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->post(route('advisor-requests.store', $team), [
                'lecturer_id' => $lecturer2->id,
                'message' => 'Mohon kesediaan Ibu membimbing tim kami juga.',
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertSessionHas('warning');

        $this->assertDatabaseCount('advisor_requests', 1);

        // Setelah dibatalkan oleh ketua, tim boleh mengajukan ke lecturer2
        $this->actingAs($members[0])
            ->post(route('advisor-requests.cancel', $firstRequest))
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertSessionHas('success');

        $this->assertSame(RequestStatus::CANCELLED, $firstRequest->fresh()->status);

        $this->actingAs($members[0])
            ->post(route('advisor-requests.store', $team), [
                'lecturer_id' => $lecturer2->id,
                'message' => 'Mohon kesediaan Ibu membimbing tim kami pada lomba ini.',
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('advisor_requests', 2);
    }

    public function test_ac093_br19_br20_single_lecturer_can_advise_three_teams_joins_chats_and_is_read_only(): void
    {
        $lecturer = $this->createLecturer(AdvisingStatus::AVAILABLE);
        $competition = Competition::factory()->open()->create();

        $teamsData = [];
        for ($i = 1; $i <= 3; $i++) {
            $data = $this->createTeamWithMembers($competition, activeCount: 2, minMembers: 2, maxMembers: 4);
            $teamsData[] = $data;

            $this->actingAs($data['members'][0])
                ->post(route('advisor-requests.store', $data['team']), [
                    'lecturer_id' => $lecturer->id,
                    'message' => "Tim ke-{$i} mengajukan bimbingan untuk lomba GEMASTIK.",
                ])
                ->assertSessionHas('success');

            $req = AdvisorRequest::query()
                ->where('team_id', $data['team']->id)
                ->where('lecturer_id', $lecturer->id)
                ->firstOrFail();

            $this->actingAs($lecturer)
                ->post(route('advisor-requests.accept', $req))
                ->assertRedirect(route('lecturer.requests.index'))
                ->assertSessionHas('success');

            $this->assertSame($lecturer->id, $data['team']->fresh()->advisor_id);
            $this->assertSame(RequestStatus::ACCEPTED, $req->fresh()->status);

            // BR-20: otomatis masuk conversation_members
            $this->assertDatabaseHas('conversation_members', [
                'conversation_id' => $data['conversation']->id,
                'user_id' => $lecturer->id,
            ]);
        }

        // BR-19: 1 dosen membimbing 3 tim aktif sekaligus
        $this->assertSame(3, $lecturer->advisedTeams()->count());

        $firstTeam = $teamsData[0]['team'];
        $firstMember = $teamsData[0]['members'][1];

        // Portal dosen dapat membuka detail tim bimbingan secara read-only tanpa PII (NIM/email)
        $this->actingAs($lecturer)
            ->get(route('lecturer.teams.show', $firstTeam))
            ->assertOk()
            ->assertSee($firstTeam->name)
            ->assertDontSee($firstMember->email)
            ->assertDontSee($firstMember->studentProfile->nim);

        // BR-20: Dosen menerima 403 saat mencoba mutasi anggota, posisi, atau pengaturan tim
        $this->actingAs($lecturer)
            ->put(route('teams.update', $firstTeam), [
                'name' => 'Diubah Dosen',
                'description' => 'Deskripsi yang dicoba diubah oleh dosen.',
                'min_members' => 2,
                'max_members' => 4,
            ])
            ->assertForbidden();

        $this->actingAs($lecturer)
            ->post(route('teams.requirements.store', $firstTeam), [
                'role_name' => 'Backend Developer',
                'quota' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($lecturer)
            ->delete(route('teams.members.remove', [$firstTeam, $firstMember]))
            ->assertForbidden();
    }

    public function test_rejection_with_reason_notifies_leader_and_allows_reapplying_to_another_lecturer(): void
    {
        $competition = Competition::factory()->open()->create();
        ['team' => $team, 'members' => $members] = $this->createTeamWithMembers($competition, activeCount: 2, minMembers: 2, maxMembers: 4);

        $lecturer1 = $this->createLecturer(AdvisingStatus::AVAILABLE);
        $lecturer2 = $this->createLecturer(AdvisingStatus::AVAILABLE);

        $this->actingAs($members[0])
            ->post(route('advisor-requests.store', $team), [
                'lecturer_id' => $lecturer1->id,
                'message' => 'Mohon kesediaan Bapak membimbing tim kami.',
            ])
            ->assertSessionHas('success');

        $advisorRequest = AdvisorRequest::query()->firstOrFail();

        $this->actingAs($lecturer1)
            ->post(route('advisor-requests.reject', $advisorRequest), [
                'rejection_reason' => 'Jadwal bimbingan semester ini sedang penuh.',
            ])
            ->assertRedirect(route('lecturer.requests.index'))
            ->assertSessionHas('success');

        $advisorRequest->refresh();
        $this->assertSame(RequestStatus::REJECTED, $advisorRequest->status);
        $this->assertSame('Jadwal bimbingan semester ini sedang penuh.', $advisorRequest->rejection_reason);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $members[0]->id,
            'type' => 'advisor_request_rejected',
        ]);

        // Tim langsung bisa mengajukan ke dosen lain
        $this->actingAs($members[0])
            ->post(route('advisor-requests.store', $team), [
                'lecturer_id' => $lecturer2->id,
                'message' => 'Mohon kesediaan Ibu membimbing tim kami pada lomba ini.',
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('advisor_requests', [
            'team_id' => $team->id,
            'lecturer_id' => $lecturer2->id,
            'status' => RequestStatus::PENDING->value,
        ]);
    }

    public function test_br21_detach_by_leader_resign_by_lecturer_and_completed_workload_reduction(): void
    {
        $competition = Competition::factory()->open()->create();
        ['team' => $team, 'conversation' => $conversation, 'members' => $members] = $this->createTeamWithMembers($competition, activeCount: 2, minMembers: 2, maxMembers: 4);
        $lecturer = $this->createLecturer(AdvisingStatus::AVAILABLE);

        // Ajukan & terima
        $this->actingAs($members[0])
            ->post(route('advisor-requests.store', $team), [
                'lecturer_id' => $lecturer->id,
                'message' => 'Mohon bimbingan tim kami pada kompetisi ini.',
            ]);
        $req1 = AdvisorRequest::query()->latest('id')->firstOrFail();
        $this->actingAs($lecturer)->post(route('advisor-requests.accept', $req1));

        // Lepas oleh ketua saat OPEN -> sukses, keluar dari chat, notifikasi dosen
        $this->actingAs($members[0])
            ->delete(route('teams.advisor.detach', $team))
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertSessionHas('success');

        $this->assertNull($team->fresh()->advisor_id);
        $this->assertDatabaseMissing('conversation_members', [
            'conversation_id' => $conversation->id,
            'user_id' => $lecturer->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $lecturer->id,
            'type' => 'advisor_detached',
        ]);

        // Ajukan & terima lagi, lalu tutup kompetisi (CLOSED)
        $this->actingAs($members[0])
            ->post(route('advisor-requests.store', $team), [
                'lecturer_id' => $lecturer->id,
                'message' => 'Mohon bimbingan kembali untuk tim kami.',
            ]);
        $req2 = AdvisorRequest::query()->latest('id')->firstOrFail();
        $this->actingAs($lecturer)->post(route('advisor-requests.accept', $req2));

        $competition->update(['status' => CompetitionStatus::CLOSED]);

        // Lepas oleh ketua saat CLOSED -> ditolak
        $this->actingAs($members[0])
            ->from(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->delete(route('teams.advisor.detach', $team))
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertSessionHas('error');
        $this->assertSame($lecturer->id, $team->fresh()->advisor_id);

        // Mundur oleh dosen saat CLOSED tanpa alasan -> ditolak validasi
        $this->actingAs($lecturer)
            ->from(route('lecturer.teams.show', $team))
            ->post(route('lecturer.teams.resign', $team), [
                'reason' => '',
            ])
            ->assertRedirect(route('lecturer.teams.show', $team))
            ->assertSessionHasErrors('reason');
        $this->assertSame($lecturer->id, $team->fresh()->advisor_id);

        // Mundur oleh dosen saat CLOSED dengan alasan -> sukses & notifikasi anggota
        $this->actingAs($lecturer)
            ->post(route('lecturer.teams.resign', $team), [
                'reason' => 'Ditugaskan studi lanjut oleh kampus.',
            ])
            ->assertRedirect(route('lecturer.teams.index'))
            ->assertSessionHas('success');

        $this->assertNull($team->fresh()->advisor_id);
        $this->assertDatabaseMissing('conversation_members', [
            'conversation_id' => $conversation->id,
            'user_id' => $lecturer->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $members[0]->id,
            'type' => 'advisor_resigned',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $members[1]->id,
            'type' => 'advisor_resigned',
        ]);

        // Uji beban active_teams_count berkurang saat tim ditandai COMPLETED
        $openComp2 = Competition::factory()->open()->create();
        ['team' => $team2] = $this->createTeamWithMembers($openComp2, activeCount: 2, minMembers: 2, maxMembers: 4);
        $team2->update(['advisor_id' => $lecturer->id]);

        $advisorService = app(AdvisorService::class);
        $beforeCompleted = $advisorService->listAvailableLecturers()->firstWhere('id', $lecturer->id);
        $this->assertSame(1, (int) $beforeCompleted->active_teams_count);

        $team2->update(['status' => TeamStatus::COMPLETED]);
        $afterCompleted = $advisorService->listAvailableLecturers()->firstWhere('id', $lecturer->id);
        $this->assertSame(0, (int) $afterCompleted->active_teams_count);

        // Mundur pada tim COMPLETED ditolak
        $this->actingAs($lecturer)
            ->from(route('lecturer.teams.show', $team2))
            ->post(route('lecturer.teams.resign', $team2), [
                'reason' => 'Coba mundur setelah selesai.',
            ])
            ->assertRedirect(route('lecturer.teams.show', $team2))
            ->assertSessionHas('error');
        $this->assertSame($lecturer->id, $team2->fresh()->advisor_id);
    }

    public function test_expired_advisor_request_cannot_be_accepted_and_marks_expired(): void
    {
        $competition = Competition::factory()->open()->create();
        ['team' => $team, 'members' => $members] = $this->createTeamWithMembers($competition, activeCount: 2, minMembers: 2, maxMembers: 4);
        $lecturer = $this->createLecturer(AdvisingStatus::AVAILABLE);

        $expiredRequest = AdvisorRequest::factory()->create([
            'team_id' => $team->id,
            'sender_id' => $members[0]->id,
            'lecturer_id' => $lecturer->id,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->subHour(),
        ]);

        $this->actingAs($lecturer)
            ->from(route('lecturer.requests.index'))
            ->post(route('advisor-requests.accept', $expiredRequest))
            ->assertRedirect(route('lecturer.requests.index'))
            ->assertSessionHas('warning');

        $this->assertSame(RequestStatus::EXPIRED, $expiredRequest->fresh()->status);
        $this->assertNull($team->fresh()->advisor_id);
    }

    public function test_lecturer_portal_pages_quick_toggle_and_tab5_directory_work_without_pii_leak(): void
    {
        $lecturer = $this->createLecturer(
            AdvisingStatus::AVAILABLE,
            'Teknik Informatika',
            'Deep Learning, Computer Vision',
            ['name' => 'Dr. Hendra Wijaya', 'email' => 'hendra.rahasia@kampus.ac.id']
        );

        $competition = Competition::factory()->open()->create();
        ['team' => $team, 'members' => $members] = $this->createTeamWithMembers($competition, activeCount: 2, minMembers: 2, maxMembers: 4);

        // Tab 5 menampilkan direktori dosen + filter tanpa membocorkan email dosen (SR-03)
        $this->actingAs($members[0])
            ->get(route('teams.show', ['team' => $team, 'tab' => 'advisor', 'q' => 'Computer Vision', 'prodi' => 'Teknik Informatika']))
            ->assertOk()
            ->assertSee('Dr. Hendra Wijaya')
            ->assertSee('Bersedia Membimbing')
            ->assertDontSee('hendra.rahasia@kampus.ac.id');

        // Dashboard Dosen + saklar cepat status AVAILABLE -> FULL
        $this->actingAs($lecturer)
            ->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('Bersedia Membimbing');

        $this->actingAs($lecturer)
            ->put(route('lecturer.profile.update'), [
                'quick_toggle' => '1',
                'advising_status' => AdvisingStatus::FULL->value,
            ])
            ->assertRedirect(route('lecturer.dashboard'))
            ->assertSessionHas('success');

        $this->assertSame(AdvisingStatus::FULL, $lecturer->lecturerProfile->fresh()->advising_status);

        // Halaman Profil Dosen + update lengkap
        $this->actingAs($lecturer)
            ->get(route('lecturer.profile.edit'))
            ->assertOk()
            ->assertSee('Deep Learning, Computer Vision');

        $this->actingAs($lecturer)
            ->put(route('lecturer.profile.update'), [
                'prodi' => 'Sains Data',
                'expertise' => 'Data Science, NLP, Generative AI',
                'advising_status' => AdvisingStatus::AVAILABLE->value,
                'bio' => 'Pembimbing GEMASTIK sejak 2021.',
            ])
            ->assertRedirect(route('lecturer.profile.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('lecturer_profiles', [
            'user_id' => $lecturer->id,
            'prodi' => 'Sains Data',
            'advising_status' => AdvisingStatus::AVAILABLE->value,
        ]);

        // Halaman daftar pengajuan & daftar tim bimbingan (active & completed)
        $this->actingAs($lecturer)
            ->get(route('lecturer.requests.index'))
            ->assertOk();

        $this->actingAs($lecturer)
            ->get(route('lecturer.teams.index', ['tab' => 'active']))
            ->assertOk();

        $this->actingAs($lecturer)
            ->get(route('lecturer.teams.index', ['tab' => 'completed']))
            ->assertOk();
    }

    public function test_idor_protection_blocks_cross_team_and_cross_lecturer_advisor_actions(): void
    {
        $competition = Competition::factory()->open()->create();
        ['team' => $teamA, 'members' => $membersA] = $this->createTeamWithMembers($competition, activeCount: 2, minMembers: 2, maxMembers: 4);
        ['team' => $teamB, 'members' => $membersB] = $this->createTeamWithMembers($competition, activeCount: 2, minMembers: 2, maxMembers: 4);

        $lecturerA = $this->createLecturer(AdvisingStatus::AVAILABLE);
        $lecturerB = $this->createLecturer(AdvisingStatus::AVAILABLE);

        $advisorRequest = AdvisorRequest::factory()->create([
            'team_id' => $teamA->id,
            'sender_id' => $membersA[0]->id,
            'lecturer_id' => $lecturerA->id,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDays(3),
        ]);

        // Ketua Tim B & anggota biasa Tim A ditolak 403 saat ajukan / batal / lepas untuk Tim A
        $this->actingAs($membersB[0])
            ->post(route('advisor-requests.store', $teamA), [
                'lecturer_id' => $lecturerB->id,
                'message' => 'Percobaan IDOR dari ketua tim lain.',
            ])
            ->assertForbidden();

        $this->actingAs($membersA[1])
            ->post(route('advisor-requests.store', $teamA), [
                'lecturer_id' => $lecturerB->id,
                'message' => 'Percobaan IDOR dari anggota biasa.',
            ])
            ->assertForbidden();

        $this->actingAs($membersB[0])
            ->post(route('advisor-requests.cancel', $advisorRequest))
            ->assertForbidden();

        $this->actingAs($membersB[0])
            ->delete(route('teams.advisor.detach', $teamA))
            ->assertForbidden();

        // Dosen B ditolak 403 saat terima/tolak pengajuan milik Dosen A
        $this->actingAs($lecturerB)
            ->post(route('advisor-requests.accept', $advisorRequest))
            ->assertForbidden();

        $this->actingAs($lecturerB)
            ->post(route('advisor-requests.reject', $advisorRequest), [
                'rejection_reason' => 'IDOR reject',
            ])
            ->assertForbidden();

        // Terima oleh Dosen A lalu cek Dosen B ditolak 403 saat melihat detail atau mundur dari Tim A
        $this->actingAs($lecturerA)
            ->post(route('advisor-requests.accept', $advisorRequest))
            ->assertRedirect(route('lecturer.requests.index'));

        $this->actingAs($lecturerB)
            ->get(route('lecturer.teams.show', $teamA))
            ->assertForbidden();

        $this->actingAs($lecturerB)
            ->post(route('lecturer.teams.resign', $teamA), [
                'reason' => 'IDOR resign',
            ])
            ->assertForbidden();
    }
}
