<?php

namespace Tests\Feature;

use App\Enums\AvailabilityStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecruitmentTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(int $completion = 85, AvailabilityStatus $availability = AvailabilityStatus::AVAILABLE, array $userAttrs = []): User
    {
        $user = User::factory()->student()->create($userAttrs);
        StudentProfile::factory()->create([
            'user_id' => $user->id,
            'profile_completion' => $completion,
            'availability_status' => $availability,
        ]);

        return $user;
    }

    /**
     * @return array{team: Team, conversation: Conversation}
     */
    private function createTeamWithLeader(User $leader, Competition $competition, array $teamAttrs = []): array
    {
        $team = Team::factory()->create(array_merge([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'min_members' => 2,
            'max_members' => 3,
            'status' => TeamStatus::OPEN,
        ], $teamAttrs));

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
            'joined_at' => now()->subDay(),
        ]);

        $conversation = Conversation::factory()->create([
            'competition_id' => $competition->id,
            'team_id' => $team->id,
        ]);

        ConversationMember::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $leader->id,
            'joined_at' => now()->subDay(),
        ]);

        return ['team' => $team, 'conversation' => $conversation];
    }

    public function test_join_request_full_lifecycle_br13_ac071_auto_full_and_chat_join(): void
    {
        $leader = $this->createStudent();
        $applicant1 = $this->createStudent();
        $applicant2 = $this->createStudent();
        $competition = Competition::factory()->open()->create();

        ['team' => $team, 'conversation' => $conversation] = $this->createTeamWithLeader($leader, $competition, [
            'min_members' => 2,
            'max_members' => 2, // 1 slot tersisa untuk uji BR-09 Auto-Full
        ]);

        $frontendReq = TeamRequirement::factory()->create([
            'team_id' => $team->id,
            'role_name' => 'Frontend Developer',
            'quota' => 1,
        ]);

        // BR-13: wajib pilih posisi target jika tim memiliki posisi spesifik terbuka
        $this->actingAs($applicant1)
            ->from(route('teams.public.show', $team))
            ->post(route('join-requests.store', $team), [
                'team_requirement_id' => null,
                'message' => 'Saya ingin bergabung.',
            ])
            ->assertRedirect(route('teams.public.show', $team))
            ->assertSessionHas('error');

        // Kirim join request valid ke posisi Frontend
        $this->actingAs($applicant1)
            ->post(route('join-requests.store', $team), [
                'team_requirement_id' => $frontendReq->id,
                'message' => 'Siap bangun frontend dengan React & Tailwind.',
            ])
            ->assertRedirect(route('recruitment.index', ['tab' => 'applications']))
            ->assertSessionHas('success');

        $joinRequest1 = JoinRequest::query()->where('team_id', $team->id)->where('user_id', $applicant1->id)->firstOrFail();
        $this->assertSame(RequestStatus::PENDING, $joinRequest1->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $leader->id,
            'type' => 'join_request_received',
        ]);

        // AC-07.1 & BR-04: duplikat PENDING ditolak
        $this->actingAs($applicant1)
            ->from(route('teams.public.show', $team))
            ->post(route('join-requests.store', $team), [
                'team_requirement_id' => $frontendReq->id,
            ])
            ->assertRedirect(route('teams.public.show', $team))
            ->assertSessionHas('warning');

        // Pemohon membatalkan lalu melamar ulang, dan applicant2 ditolak oleh ketua
        $this->actingAs($applicant1)
            ->post(route('join-requests.cancel', $joinRequest1))
            ->assertRedirect(route('recruitment.index', ['tab' => 'applications']))
            ->assertSessionHas('success');
        $this->assertSame(RequestStatus::CANCELLED, $joinRequest1->fresh()->status);

        $this->actingAs($applicant2)
            ->post(route('join-requests.store', $team), [
                'team_requirement_id' => $frontendReq->id,
            ])
            ->assertRedirect(route('recruitment.index', ['tab' => 'applications']));
        $joinRequest2 = JoinRequest::query()->where('team_id', $team->id)->where('user_id', $applicant2->id)->firstOrFail();

        $this->actingAs($leader)
            ->post(route('join-requests.reject', $joinRequest2))
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'recruitment']))
            ->assertSessionHas('success');
        $this->assertSame(RequestStatus::REJECTED, $joinRequest2->fresh()->status);

        // Applicant1 melamar lagi dan diterima Ketua -> Auto-Join Chat + BR-09 Auto-Full
        $this->actingAs($applicant1)
            ->post(route('join-requests.store', $team), [
                'team_requirement_id' => $frontendReq->id,
            ]);
        $freshJoinRequest = JoinRequest::query()
            ->where('team_id', $team->id)
            ->where('user_id', $applicant1->id)
            ->where('status', RequestStatus::PENDING->value)
            ->firstOrFail();

        $this->actingAs($leader)
            ->post(route('join-requests.accept', $freshJoinRequest))
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'recruitment']))
            ->assertSessionHas('success');

        $this->assertSame(RequestStatus::ACCEPTED, $freshJoinRequest->fresh()->status);
        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $applicant1->id,
            'team_requirement_id' => $frontendReq->id,
            'status' => TeamMemberStatus::ACTIVE->value,
        ]);
        $this->assertDatabaseHas('conversation_members', [
            'conversation_id' => $conversation->id,
            'user_id' => $applicant1->id,
        ]);
        // BR-09: Auto-Full saat active_members (2) == max_members (2)
        $this->assertSame(TeamStatus::FULL, $team->fresh()->status);
    }

    public function test_auto_cancel_br16_cancels_same_competition_but_preserves_other_competitions(): void
    {
        $student = $this->createStudent();
        $leaderA = $this->createStudent();
        $leaderB = $this->createStudent();
        $leaderC = $this->createStudent();
        $leaderOther1 = $this->createStudent();
        $leaderOther2 = $this->createStudent();

        $comp1 = Competition::factory()->open()->create(['name' => 'GEMASTIK 2026']);
        $comp2 = Competition::factory()->open()->create(['name' => 'PKM-KC 2026']);

        ['team' => $teamA] = $this->createTeamWithLeader($leaderA, $comp1, ['name' => 'Tim A']);
        ['team' => $teamB] = $this->createTeamWithLeader($leaderB, $comp1, ['name' => 'Tim B']);
        ['team' => $teamC] = $this->createTeamWithLeader($leaderC, $comp1, ['name' => 'Tim C']);
        ['team' => $teamOther1] = $this->createTeamWithLeader($leaderOther1, $comp2, ['name' => 'Tim Lomba Lain 1']);
        ['team' => $teamOther2] = $this->createTeamWithLeader($leaderOther2, $comp2, ['name' => 'Tim Lomba Lain 2']);

        $jrTeamA = JoinRequest::factory()->create([
            'team_id' => $teamA->id,
            'user_id' => $student->id,
            'role_name' => 'Anggota Umum',
            'status' => RequestStatus::PENDING,
        ]);
        $jrTeamB = JoinRequest::factory()->create([
            'team_id' => $teamB->id,
            'user_id' => $student->id,
            'role_name' => 'Anggota Umum',
            'status' => RequestStatus::PENDING,
        ]);
        $invTeamC = Invitation::factory()->create([
            'team_id' => $teamC->id,
            'sender_id' => $leaderC->id,
            'receiver_id' => $student->id,
            'role_name' => 'Anggota Umum',
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDays(2),
        ]);
        $jrOtherComp = JoinRequest::factory()->create([
            'team_id' => $teamOther1->id,
            'user_id' => $student->id,
            'role_name' => 'Anggota Umum',
            'status' => RequestStatus::PENDING,
        ]);
        $invOtherComp = Invitation::factory()->create([
            'team_id' => $teamOther2->id,
            'sender_id' => $leaderOther2->id,
            'receiver_id' => $student->id,
            'role_name' => 'Anggota Umum',
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDays(2),
        ]);

        // Ketua Tim A menerima student -> BR-16 Auto-Cancel pada comp1 saja (AC-07.3)
        $this->actingAs($leaderA)
            ->post(route('join-requests.accept', $jrTeamA))
            ->assertRedirect(route('teams.show', ['team' => $teamA, 'tab' => 'recruitment']))
            ->assertSessionHas('success');

        $this->assertSame(RequestStatus::ACCEPTED, $jrTeamA->fresh()->status);
        $this->assertSame(RequestStatus::CANCELLED, $jrTeamB->fresh()->status);
        $this->assertSame(RequestStatus::CANCELLED, $invTeamC->fresh()->status);

        // Permintaan & undangan di kompetisi BERBEDA tetap PENDING (AC-07.3)
        $this->assertSame(RequestStatus::PENDING, $jrOtherComp->fresh()->status);
        $this->assertSame(RequestStatus::PENDING, $invOtherComp->fresh()->status);

        // Ketua Tim B & Tim C menerima notifikasi auto-cancel
        $this->assertDatabaseHas('notifications', [
            'user_id' => $leaderB->id,
            'type' => 'recruitment_auto_cancelled',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $leaderC->id,
            'type' => 'recruitment_auto_cancelled',
        ]);
    }

    public function test_invitation_lifecycle_expiry_clamp_and_ac082_expired_guard(): void
    {
        $leader = $this->createStudent();
        $candidate = $this->createStudent(90, AvailabilityStatus::AVAILABLE);
        $unavailableCandidate = $this->createStudent(90, AvailabilityStatus::NOT_AVAILABLE);
        $incompleteCandidate = $this->createStudent(55, AvailabilityStatus::AVAILABLE);

        // Lomba tutup dalam 2 hari untuk uji clamping expires_at
        $competitionEnd = now()->addDays(2)->startOfMinute();
        $competition = Competition::factory()->open()->create([
            'registration_end' => $competitionEnd,
        ]);

        ['team' => $team, 'conversation' => $conversation] = $this->createTeamWithLeader($leader, $competition, [
            'max_members' => 3,
        ]);

        // BR-06: tidak boleh undang diri sendiri
        $this->actingAs($leader)
            ->from(route('teams.show', $team))
            ->post(route('invitations.store', $team), [
                'receiver_id' => $leader->id,
            ])
            ->assertSessionHas('warning');

        // DEC-17: tidak boleh undang kandidat NOT_AVAILABLE
        $this->actingAs($leader)
            ->from(route('teams.show', $team))
            ->post(route('invitations.store', $team), [
                'receiver_id' => $unavailableCandidate->id,
            ])
            ->assertSessionHas('warning');

        // BR-07: tidak boleh undang kandidat dengan profil < 70%
        $this->actingAs($leader)
            ->from(route('teams.show', $team))
            ->post(route('invitations.store', $team), [
                'receiver_id' => $incompleteCandidate->id,
            ])
            ->assertSessionHas('warning');

        // Kirim undangan dengan expires_in_days = 10 -> harus terpotong ke registration_end (2 hari)
        $this->actingAs($leader)
            ->post(route('invitations.store', $team), [
                'receiver_id' => $candidate->id,
                'message' => 'Ayo gabung tim kami!',
                'expires_in_days' => 10,
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'recruitment']))
            ->assertSessionHas('success');

        $invitation = Invitation::query()->where('team_id', $team->id)->where('receiver_id', $candidate->id)->firstOrFail();
        $this->assertTrue($invitation->expires_at->lessThanOrEqualTo($competitionEnd));

        // AC-08.2: Undangan lewat expires_at gagal diterima & status berubah permanen menjadi EXPIRED
        $invitation->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($candidate)
            ->from(route('recruitment.index'))
            ->post(route('invitations.accept', $invitation))
            ->assertRedirect(route('recruitment.index'))
            ->assertSessionHas('warning');

        $this->assertSame(RequestStatus::EXPIRED, $invitation->fresh()->status);

        // Kirim undangan baru yang masih berlaku -> diterima -> masuk tim & ruang chat
        $this->actingAs($leader)
            ->post(route('invitations.store', $team), [
                'receiver_id' => $candidate->id,
                'expires_in_days' => 1,
            ])
            ->assertSessionHas('success');

        $validInvitation = Invitation::query()
            ->where('team_id', $team->id)
            ->where('receiver_id', $candidate->id)
            ->where('status', RequestStatus::PENDING->value)
            ->firstOrFail();

        $this->actingAs($candidate)
            ->post(route('invitations.accept', $validInvitation))
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHas('success');

        $this->assertSame(RequestStatus::ACCEPTED, $validInvitation->fresh()->status);
        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $candidate->id,
            'status' => TeamMemberStatus::ACTIVE->value,
        ]);
        $this->assertDatabaseHas('conversation_members', [
            'conversation_id' => $conversation->id,
            'user_id' => $candidate->id,
        ]);
    }

    public function test_quota_boundary_ac072_and_position_quota_block_second_accept(): void
    {
        $leader = $this->createStudent();
        $applicant1 = $this->createStudent();
        $applicant2 = $this->createStudent();
        $competition = Competition::factory()->open()->create();

        // Uji 1: Sisa 1 slot terakhir di tim (max_members = 2)
        ['team' => $team] = $this->createTeamWithLeader($leader, $competition, [
            'min_members' => 2,
            'max_members' => 2,
        ]);

        $jr1 = JoinRequest::factory()->create([
            'team_id' => $team->id,
            'user_id' => $applicant1->id,
            'role_name' => 'Anggota Umum',
            'status' => RequestStatus::PENDING,
        ]);
        $jr2 = JoinRequest::factory()->create([
            'team_id' => $team->id,
            'user_id' => $applicant2->id,
            'role_name' => 'Anggota Umum',
            'status' => RequestStatus::PENDING,
        ]);

        // Terima pertama -> sukses & tim FULL
        $this->actingAs($leader)
            ->post(route('join-requests.accept', $jr1))
            ->assertSessionHas('success');
        $this->assertSame(TeamStatus::FULL, $team->fresh()->status);

        // Terima kedua untuk slot terakhir -> ditolak, applicant2 tidak masuk team_members
        $this->actingAs($leader)
            ->from(route('teams.show', ['team' => $team, 'tab' => 'recruitment']))
            ->post(route('join-requests.accept', $jr2))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('team_members', [
            'team_id' => $team->id,
            'user_id' => $applicant2->id,
        ]);

        // Uji 2: Batas kuota posisi spesifik (quota = 1 meski max_members = 4)
        $leader2 = $this->createStudent();
        $appA = $this->createStudent();
        $appB = $this->createStudent();
        $comp2 = Competition::factory()->open()->create();
        ['team' => $team2] = $this->createTeamWithLeader($leader2, $comp2, ['max_members' => 4]);

        $uiReq = TeamRequirement::factory()->create([
            'team_id' => $team2->id,
            'role_name' => 'UI/UX Designer',
            'quota' => 1,
        ]);

        $reqA = JoinRequest::factory()->create([
            'team_id' => $team2->id,
            'user_id' => $appA->id,
            'team_requirement_id' => $uiReq->id,
            'role_name' => 'UI/UX Designer',
            'status' => RequestStatus::PENDING,
        ]);
        $reqB = JoinRequest::factory()->create([
            'team_id' => $team2->id,
            'user_id' => $appB->id,
            'team_requirement_id' => $uiReq->id,
            'role_name' => 'UI/UX Designer',
            'status' => RequestStatus::PENDING,
        ]);

        $this->actingAs($leader2)->post(route('join-requests.accept', $reqA))->assertSessionHas('success');
        $this->actingAs($leader2)
            ->from(route('teams.show', ['team' => $team2, 'tab' => 'recruitment']))
            ->post(route('join-requests.accept', $reqB))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('team_members', [
            'team_id' => $team2->id,
            'user_id' => $appB->id,
        ]);
    }

    public function test_idor_sr04_ac081_and_recruitment_pages_render_without_pii(): void
    {
        $leaderA = $this->createStudent(85, AvailabilityStatus::AVAILABLE, ['email' => 'ketua.a@rahasia.ac.id']);
        $leaderB = $this->createStudent();
        $applicant = $this->createStudent(85, AvailabilityStatus::AVAILABLE, ['email' => 'pelamar@rahasia.ac.id']);
        $candidate = $this->createStudent(85, AvailabilityStatus::AVAILABLE, ['email' => 'kandidat@rahasia.ac.id']);
        $competition = Competition::factory()->open()->create();

        ['team' => $teamA] = $this->createTeamWithLeader($leaderA, $competition, ['name' => 'Tim Alpha']);
        ['team' => $teamB] = $this->createTeamWithLeader($leaderB, $competition, ['name' => 'Tim Beta']);

        $reqTeamB = TeamRequirement::factory()->create([
            'team_id' => $teamB->id,
            'role_name' => 'Role Tim B',
            'quota' => 1,
        ]);

        $jrTeamA = JoinRequest::factory()->create([
            'team_id' => $teamA->id,
            'user_id' => $applicant->id,
            'role_name' => 'Anggota Umum',
            'status' => RequestStatus::PENDING,
        ]);

        $invTeamA = Invitation::factory()->create([
            'team_id' => $teamA->id,
            'sender_id' => $leaderA->id,
            'receiver_id' => $candidate->id,
            'role_name' => 'Anggota Umum',
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDays(2),
        ]);

        // AC-08.1 & SR-04: Ketua Tim B ditolak 403 saat kirim undangan atas nama Tim A
        $this->actingAs($leaderB)
            ->post(route('invitations.store', $teamA), [
                'receiver_id' => $candidate->id,
            ])
            ->assertForbidden();

        // Ketua Tim B ditolak 403 saat terima/tolak lamaran Tim A atau batalkan undangan Tim A
        $this->actingAs($leaderB)->post(route('join-requests.accept', $jrTeamA))->assertForbidden();
        $this->actingAs($leaderB)->post(route('join-requests.reject', $jrTeamA))->assertForbidden();
        $this->actingAs($leaderB)->post(route('invitations.cancel', $invTeamA))->assertForbidden();

        // Orang lain ditolak 403 saat batalkan lamaran orang lain atau terima/tolak undangan orang lain
        $this->actingAs($candidate)->post(route('join-requests.cancel', $jrTeamA))->assertForbidden();
        $this->actingAs($applicant)->post(route('invitations.accept', $invTeamA))->assertForbidden();
        $this->actingAs($applicant)->post(route('invitations.reject', $invTeamA))->assertForbidden();

        // Validasi menolak team_requirement_id lintas tim
        $this->actingAs($applicant)
            ->post(route('join-requests.store', $teamA), [
                'team_requirement_id' => $reqTeamB->id,
            ])
            ->assertSessionHasErrors('team_requirement_id');

        // UI Rekrutmen & Tab 4 Detail Tim merender 200 OK tanpa kebocoran email PII
        $this->actingAs($candidate)
            ->get(route('recruitment.index', ['tab' => 'invitations']))
            ->assertOk()
            ->assertSee('Tim Alpha')
            ->assertDontSee('ketua.a@rahasia.ac.id');

        $this->actingAs($applicant)
            ->get(route('recruitment.index', ['tab' => 'applications']))
            ->assertOk()
            ->assertSee('Tim Alpha')
            ->assertDontSee('ketua.a@rahasia.ac.id');

        $this->actingAs($leaderA)
            ->get(route('teams.show', ['team' => $teamA, 'tab' => 'recruitment']))
            ->assertOk()
            ->assertSee($applicant->name)
            ->assertSee($candidate->name)
            ->assertDontSee('pelamar@rahasia.ac.id')
            ->assertDontSee('kandidat@rahasia.ac.id');
    }
}
