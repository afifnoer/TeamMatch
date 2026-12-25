<?php

namespace Tests\Feature;

use App\Enums\AdvisingStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Models\AdvisorRequest;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Models\LecturerProfile;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FullFunctionalAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(string $name, string $email, string $nim, int $completion = 85): User
    {
        $user = User::factory()->student()->create([
            'name' => $name,
            'email' => $email,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        StudentProfile::factory()->create([
            'user_id' => $user->id,
            'nim' => $nim,
            'prodi' => 'Teknik Informatika',
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'profile_completion' => $completion,
        ]);

        return $user;
    }

    public function test_admin_can_create_skill_without_category_and_case_insensitive_duplicates_are_blocked(): void
    {
        $admin = User::factory()->admin()->create();

        // Empty category should default to 'Lainnya' instead of throwing PostgreSQL NOT NULL 500
        $this->actingAs($admin)
            ->post(route('admin.master.skills.store'), [
                'name' => 'Rust',
                'category' => '',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('skills', [
            'name' => 'Rust',
            'category' => 'Lainnya',
        ]);

        // Case-insensitive duplicate must be rejected
        $this->actingAs($admin)
            ->post(route('admin.master.skills.store'), [
                'name' => 'rust',
                'category' => 'Backend',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_password_reset_and_deactivation_rotate_remember_token_and_update_lecturer_status(): void
    {
        $admin = User::factory()->admin()->create();
        $lecturer = User::factory()->lecturer()->create([
            'remember_token' => 'initial-remember-token-123456',
        ]);
        LecturerProfile::factory()->create([
            'user_id' => $lecturer->id,
            'prodi' => 'Teknik Informatika',
            'expertise' => 'AI',
            'advising_status' => AdvisingStatus::AVAILABLE,
        ]);

        // Update password + advising_status only (without sending prodi/expertise)
        $this->actingAs($admin)
            ->put(route('admin.users.update', $lecturer), [
                'name' => $lecturer->name,
                'email' => $lecturer->email,
                'password' => 'NewSecret123',
                'advising_status' => AdvisingStatus::FULL->value,
                'bio' => 'Bio diperbarui admin',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $freshLecturer = $lecturer->fresh(['lecturerProfile']);
        $this->assertNotSame('initial-remember-token-123456', $freshLecturer->remember_token);
        $this->assertSame(AdvisingStatus::FULL, $freshLecturer->lecturerProfile->advising_status);
        $this->assertSame('Bio diperbarui admin', $freshLecturer->lecturerProfile->bio);

        $tokenBeforeDeactivate = $freshLecturer->remember_token;

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $lecturer))
            ->assertRedirect()
            ->assertSessionHas('success');

        $deactivated = $lecturer->fresh();
        $this->assertFalse($deactivated->is_active);
        $this->assertNotSame($tokenBeforeDeactivate, $deactivated->remember_token);
    }

    public function test_creating_team_auto_cancels_other_pending_join_requests_and_invitations_in_same_competition(): void
    {
        $leaderA = $this->createStudent('Leader A', 'la@kampus.ac.id', '2401001');
        $leaderB = $this->createStudent('Leader B', 'lb@kampus.ac.id', '2401002');
        $student = $this->createStudent('Student S', 'ss@kampus.ac.id', '2401003');
        $comp = Competition::factory()->open()->create();

        $teamA = Team::factory()->create(['competition_id' => $comp->id, 'leader_id' => $leaderA->id, 'status' => TeamStatus::OPEN]);
        $teamB = Team::factory()->create(['competition_id' => $comp->id, 'leader_id' => $leaderB->id, 'status' => TeamStatus::OPEN]);
        TeamMember::factory()->create(['team_id' => $teamA->id, 'competition_id' => $comp->id, 'user_id' => $leaderA->id, 'role_name' => 'Leader', 'status' => TeamMemberStatus::ACTIVE]);
        TeamMember::factory()->create(['team_id' => $teamB->id, 'competition_id' => $comp->id, 'user_id' => $leaderB->id, 'role_name' => 'Leader', 'status' => TeamMemberStatus::ACTIVE]);

        $jr = JoinRequest::factory()->create(['team_id' => $teamA->id, 'user_id' => $student->id, 'status' => RequestStatus::PENDING]);
        $inv = Invitation::factory()->create(['team_id' => $teamB->id, 'sender_id' => $leaderB->id, 'receiver_id' => $student->id, 'status' => RequestStatus::PENDING]);

        $this->actingAs($student)
            ->post(route('teams.store'), [
                'competition_id' => $comp->id,
                'name' => 'Tim Baru BR16',
                'description' => 'Deskripsi lengkap tim baru untuk pengujian BR-16.',
                'min_members' => 2,
                'max_members' => 4,
                'initial_status' => 'OPEN',
            ])
            ->assertRedirect();

        $this->assertSame(RequestStatus::CANCELLED, $jr->fresh()->status);
        $this->assertSame(RequestStatus::CANCELLED, $inv->fresh()->status);
    }

    public function test_advisor_acceptance_blocks_when_team_drops_below_min_members(): void
    {
        $leader = $this->createStudent('Leader Adv', 'ladv@kampus.ac.id', '2402001');
        $lecturer = User::factory()->lecturer()->create();
        LecturerProfile::factory()->create(['user_id' => $lecturer->id, 'advising_status' => AdvisingStatus::AVAILABLE]);

        $comp = Competition::factory()->open()->create();
        $team = Team::factory()->create([
            'competition_id' => $comp->id,
            'leader_id' => $leader->id,
            'min_members' => 3,
            'max_members' => 4,
            'status' => TeamStatus::OPEN,
        ]);
        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $comp->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // Pending advisor request exists, but active members = 1 < min_members = 3
        $advisorReq = AdvisorRequest::factory()->create([
            'team_id' => $team->id,
            'sender_id' => $leader->id,
            'lecturer_id' => $lecturer->id,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->addDays(2),
        ]);

        $this->actingAs($lecturer)
            ->post(route('advisor-requests.accept', $advisorReq))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertNull($team->fresh()->advisor_id);
        $this->assertSame(RequestStatus::PENDING, $advisorReq->fresh()->status);
    }

    public function test_admin_can_edit_closed_competition_without_changing_past_deadline(): void
    {
        $admin = User::factory()->admin()->create();
        $closedComp = Competition::factory()->create([
            'created_by' => $admin->id,
            'status' => CompetitionStatus::CLOSED,
            'registration_end' => now('UTC')->subDays(5),
        ]);

        $this->actingAs($admin)
            ->put(route('competitions.update', $closedComp), [
                'name' => $closedComp->name,
                'organizer' => $closedComp->organizer,
                'competition_type' => $closedComp->competition_type,
                'description' => 'Deskripsi arsip kompetisi diperbarui oleh Admin tanpa mengubah deadline.',
                'registration_end' => DateTimeHelper::formatForInput($closedComp->registration_end),
                'location' => 'Jakarta',
            ])
            ->assertRedirect(route('competitions.show', $closedComp))
            ->assertSessionHas('success');

        $this->assertSame('Jakarta', $closedComp->fresh()->location);
    }

    public function test_deleting_team_requirement_with_pending_join_request_is_blocked(): void
    {
        $leader = $this->createStudent('Leader Req', 'lreq@kampus.ac.id', '2403001');
        $applicant = $this->createStudent('Applicant Req', 'areq@kampus.ac.id', '2403002');
        $comp = Competition::factory()->open()->create();
        $team = Team::factory()->create(['competition_id' => $comp->id, 'leader_id' => $leader->id, 'status' => TeamStatus::OPEN]);
        TeamMember::factory()->create(['team_id' => $team->id, 'competition_id' => $comp->id, 'user_id' => $leader->id, 'role_name' => 'Leader', 'status' => TeamMemberStatus::ACTIVE]);
        $req = TeamRequirement::factory()->create(['team_id' => $team->id, 'role_name' => 'Backend', 'quota' => 1]);

        JoinRequest::factory()->create([
            'team_id' => $team->id,
            'user_id' => $applicant->id,
            'team_requirement_id' => $req->id,
            'role_name' => 'Backend',
            'status' => RequestStatus::PENDING,
        ]);

        $this->actingAs($leader)
            ->delete(route('teams.requirements.destroy', [$team, $req]))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('team_requirements', ['id' => $req->id]);
    }

    public function test_create_invitation_lazily_expires_past_pending_invitation_and_allows_reinvite(): void
    {
        $leader = $this->createStudent('Leader Inv', 'linv@kampus.ac.id', '2404001');
        $candidate = $this->createStudent('Candidate Inv', 'cinv@kampus.ac.id', '2404002');
        $comp = Competition::factory()->open()->create();
        $team = Team::factory()->create(['competition_id' => $comp->id, 'leader_id' => $leader->id, 'status' => TeamStatus::OPEN]);
        TeamMember::factory()->create(['team_id' => $team->id, 'competition_id' => $comp->id, 'user_id' => $leader->id, 'role_name' => 'Leader', 'status' => TeamMemberStatus::ACTIVE]);

        $oldInv = Invitation::factory()->create([
            'team_id' => $team->id,
            'sender_id' => $leader->id,
            'receiver_id' => $candidate->id,
            'status' => RequestStatus::PENDING,
            'expires_at' => now()->subHour(),
        ]);

        $this->actingAs($leader)
            ->post(route('invitations.store', $team), [
                'receiver_id' => $candidate->id,
                'message' => 'Yuk gabung lagi!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(RequestStatus::EXPIRED, $oldInv->fresh()->status);
        $this->assertSame(1, Invitation::query()->where('team_id', $team->id)->where('receiver_id', $candidate->id)->where('status', RequestStatus::PENDING->value)->count());
    }

    public function test_array_parameter_injection_and_invalid_calendar_dates_never_trigger_500(): void
    {
        $admin = User::factory()->admin()->create();
        $student = $this->createStudent('Array Tester', 'arr@kampus.ac.id', '2405001');

        // Login with array email -> 302 validation error, NOT 500 in AppServiceProvider rate limiter
        $this->post(route('login.store'), [
            'email' => ['array-not-string'],
            'password' => ['pass'],
        ])->assertSessionHasErrors(['email', 'password']);

        // GET endpoints with array query params -> 200 OK, NOT 500
        $this->actingAs($student)->get('/competitions?q[]=abc&type[]=xyz')->assertOk();
        $this->actingAs($student)->getJson('/competitions/check-duplicate?q[]=abc')->assertOk();
        $this->actingAs($student)->get('/teams/explore?tab[]=all&q[]=foo&prodi[]=bar')->assertOk();

        // Admin activity logs with invalid calendar dates -> 200 OK, NOT 500 Carbon exception
        $this->actingAs($admin)->get('/admin/activity-logs?date_from=2026-99-99&date_to=2026-02-31&action[]=test')->assertOk();
        $this->actingAs($admin)->get('/admin/users?q[]=foo&role[]=admin')->assertOk();
    }

    public function test_security_headers_avatar_hardening_and_json_middleware_responses(): void
    {
        $activeStudent = $this->createStudent('Active Viewer', 'actv@kampus.ac.id', '2406001');
        $inactiveStudent = $this->createStudent('Inactive User', 'inact@kampus.ac.id', '2406002');
        $inactiveStudent->forceFill(['is_active' => false])->save();

        Storage::fake('local');
        Storage::disk('local')->put('avatars/test-hidden.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $inactiveStudent->studentProfile->update(['photo' => 'avatars/test-hidden.png']);

        // Security headers on standard web response
        $loginResponse = $this->get(route('login'))->assertOk();
        $loginResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $loginResponse->assertHeader('X-Frame-Options', 'DENY');
        $loginResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Inactive user's avatar is hidden (404) from non-admin users
        $this->actingAs($activeStudent)
            ->get(route('avatars.show', $inactiveStudent))
            ->assertNotFound();

        // Deactivated user hitting JSON chat endpoint receives 401 JSON (not 302 HTML redirect)
        $comp = Competition::factory()->open()->create();
        $team = Team::factory()->create(['competition_id' => $comp->id, 'leader_id' => $inactiveStudent->id]);
        $conv = Conversation::factory()->create(['competition_id' => $comp->id, 'team_id' => $team->id]);
        ConversationMember::query()->create(['conversation_id' => $conv->id, 'user_id' => $inactiveStudent->id, 'joined_at' => now()]);

        $this->actingAs($inactiveStudent)
            ->postJson(route('chat.messages.store', $conv), ['message' => 'halo'])
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_custom_404_empty_state_cta_skill_chips_and_clean_alpine_advisor_buttons(): void
    {
        $leader = $this->createStudent('UI Leader', 'uileader@kampus.ac.id', '2407001');
        $viewer = $this->createStudent('UI Viewer', 'uiviewer@kampus.ac.id', '2407002');
        $lecturer = User::factory()->lecturer()->create(['name' => "Dr. O'Connor, M.Kom."]);
        LecturerProfile::factory()->create(['user_id' => $lecturer->id, 'advising_status' => AdvisingStatus::AVAILABLE]);

        $skill = Skill::query()->create(['name' => 'Kubernetes', 'category' => 'DevOps']);
        $comp = Competition::factory()->open()->create();
        $team = Team::factory()->create(['competition_id' => $comp->id, 'leader_id' => $leader->id, 'status' => TeamStatus::OPEN]);
        TeamMember::factory()->create(['team_id' => $team->id, 'competition_id' => $comp->id, 'user_id' => $leader->id, 'role_name' => 'Leader', 'status' => TeamMemberStatus::ACTIVE]);
        $req = TeamRequirement::factory()->create(['team_id' => $team->id, 'role_name' => 'DevOps', 'quota' => 1]);
        $req->skills()->sync([$skill->id]);

        // 1. Custom Indonesian 404 page
        $this->get('/halaman-tidak-ada-audit-404')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('KODE 404');

        // 2. Empty-state CTA rendered inside /competitions
        $this->actingAs($viewer)
            ->get(route('competitions.index', ['q' => 'zzzznotfound999']))
            ->assertOk()
            ->assertSee('Tampilkan Semua');

        // 3. Skill chips rendered on /teams/explore?tab=all
        $this->actingAs($viewer)
            ->get(route('teams.explore', ['tab' => 'all']))
            ->assertOk()
            ->assertSee('Kubernetes');

        // 4. Advisor tab does not emit broken raw @js() inside button attributes
        $advisorTabHtml = (string) $this->actingAs($leader)
            ->get(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('@js(', $advisorTabHtml);
        $this->assertStringContainsString('data-lecturer-name=', $advisorTabHtml);
    }
}
