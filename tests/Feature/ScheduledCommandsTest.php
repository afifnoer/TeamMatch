<?php

namespace Tests\Feature;

use App\Enums\AdvisingStatus;
use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Models\AdvisorRequest;
use App\Models\Competition;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Models\LecturerProfile;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduledCommandsTest extends TestCase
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

    private function createLecturer(): User
    {
        $user = User::factory()->lecturer()->create();
        LecturerProfile::factory()->create([
            'user_id' => $user->id,
            'advising_status' => AdvisingStatus::AVAILABLE,
        ]);

        return $user;
    }

    public function test_auto_close_competitions_command_closes_due_competitions_and_pending_requests_idempotently(): void
    {
        $leader = $this->createStudent();
        $applicant = $this->createStudent();
        $invitee = $this->createStudent();
        $lecturer = $this->createLecturer();

        // Kompetisi melewati deadline -> harus ditutup
        $dueCompetition = Competition::factory()->create([
            'status' => CompetitionStatus::OPEN,
            'registration_end' => now()->subMinutes(10),
        ]);

        // Kompetisi belum melewati deadline -> harus tetap OPEN
        $futureCompetition = Competition::factory()->create([
            'status' => CompetitionStatus::OPEN,
            'registration_end' => now()->addDays(5),
        ]);

        $dueTeam = Team::factory()->create([
            'competition_id' => $dueCompetition->id,
            'leader_id' => $leader->id,
            'status' => TeamStatus::OPEN,
        ]);

        TeamMember::factory()->create([
            'team_id' => $dueTeam->id,
            'competition_id' => $dueCompetition->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        $pendingJoin = JoinRequest::factory()->create([
            'team_id' => $dueTeam->id,
            'user_id' => $applicant->id,
            'status' => RequestStatus::PENDING,
        ]);

        $pendingInvitation = Invitation::factory()->create([
            'team_id' => $dueTeam->id,
            'sender_id' => $leader->id,
            'receiver_id' => $invitee->id,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDay(),
        ]);

        $pendingAdvisorReq = AdvisorRequest::factory()->create([
            'team_id' => $dueTeam->id,
            'sender_id' => $leader->id,
            'lecturer_id' => $lecturer->id,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDay(),
        ]);

        $this->artisan('competitions:auto-close')->assertSuccessful();

        $this->assertSame(CompetitionStatus::CLOSED, $dueCompetition->fresh()->status);
        $this->assertSame(CompetitionStatus::OPEN, $futureCompetition->fresh()->status);

        // BR-26 & DEC-07: join_requests -> CANCELLED; invitations & advisor_requests -> EXPIRED
        $this->assertSame(RequestStatus::CANCELLED, $pendingJoin->fresh()->status);
        $this->assertSame('Kompetisi telah ditutup', $pendingJoin->fresh()->cancel_reason);
        $this->assertSame(RequestStatus::EXPIRED, $pendingInvitation->fresh()->status);
        $this->assertSame(RequestStatus::EXPIRED, $pendingAdvisorReq->fresh()->status);

        // Notifikasi terkirim ke pihak terdampak
        $this->assertDatabaseHas('notifications', [
            'user_id' => $applicant->id,
            'type' => 'competition_auto_closed',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $invitee->id,
            'type' => 'competition_auto_closed',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $lecturer->id,
            'type' => 'competition_auto_closed',
        ]);

        $notifCountAfterFirstRun = \App\Models\Notification::query()->count();

        // Jalankan ulang: harus idempoten tanpa menggandakan notifikasi
        $this->artisan('competitions:auto-close')->assertSuccessful();
        $this->assertSame($notifCountAfterFirstRun, \App\Models\Notification::query()->count());
    }

    public function test_auto_expire_requests_command_expires_due_invitations_and_advisor_requests_with_notifications(): void
    {
        $leader = $this->createStudent();
        $inviteeDue = $this->createStudent();
        $inviteeFuture = $this->createStudent();
        $lecturerDue = $this->createLecturer();
        $lecturerFuture = $this->createLecturer();

        $competition = Competition::factory()->open()->create([
            'registration_end' => now()->addDays(10),
        ]);

        $team1 = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'status' => TeamStatus::OPEN,
        ]);

        $team2 = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'status' => TeamStatus::OPEN,
        ]);

        $dueInvitation = Invitation::factory()->create([
            'team_id' => $team1->id,
            'sender_id' => $leader->id,
            'receiver_id' => $inviteeDue->id,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->subMinutes(5),
        ]);

        $futureInvitation = Invitation::factory()->create([
            'team_id' => $team1->id,
            'sender_id' => $leader->id,
            'receiver_id' => $inviteeFuture->id,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDays(2),
        ]);

        $dueAdvisorReq = AdvisorRequest::factory()->create([
            'team_id' => $team1->id,
            'sender_id' => $leader->id,
            'lecturer_id' => $lecturerDue->id,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->subMinutes(5),
        ]);

        $futureAdvisorReq = AdvisorRequest::factory()->create([
            'team_id' => $team2->id,
            'sender_id' => $leader->id,
            'lecturer_id' => $lecturerFuture->id,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDays(2),
        ]);

        $this->artisan('requests:auto-expire')->assertSuccessful();

        $this->assertSame(RequestStatus::EXPIRED, $dueInvitation->fresh()->status);
        $this->assertSame(RequestStatus::PENDING, $futureInvitation->fresh()->status);
        $this->assertSame(RequestStatus::EXPIRED, $dueAdvisorReq->fresh()->status);
        $this->assertSame(RequestStatus::PENDING, $futureAdvisorReq->fresh()->status);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $leader->id,
            'type' => 'invitation_expired',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $leader->id,
            'type' => 'advisor_request_expired',
        ]);

        $notifCountAfterFirstRun = \App\Models\Notification::query()->count();

        // Jalankan ulang: harus idempoten
        $this->artisan('requests:auto-expire')->assertSuccessful();
        $this->assertSame($notifCountAfterFirstRun, \App\Models\Notification::query()->count());
    }
}
