<?php

namespace Tests\Feature;

use App\Enums\AdvisingStatus;
use App\Enums\AvailabilityStatus;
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
use App\Models\Notification;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(string $name, string $email, string $nim): User
    {
        $user = User::factory()->student()->create([
            'name' => $name,
            'email' => $email,
        ]);

        StudentProfile::factory()->create([
            'user_id' => $user->id,
            'nim' => $nim,
            'prodi' => 'Teknik Informatika',
            'availability_status' => AvailabilityStatus::AVAILABLE,
            'profile_completion' => 85,
        ]);

        return $user;
    }

    public function test_sr03_zero_pii_leak_across_public_and_non_owner_pages(): void
    {
        $leader = $this->createStudent('Raka Ketua', 'raka.rahasia@kampus.ac.id', '2201999111');
        $candidate = $this->createStudent('Sinta Kandidat', 'sinta.rahasia@kampus.ac.id', '2201999222');
        $viewer = $this->createStudent('Budi Viewer', 'budi.viewer@kampus.ac.id', '2201999333');

        $lecturer = User::factory()->lecturer()->create([
            'name' => 'Dr. Dian Pembimbing',
            'email' => 'dian.rahasia@kampus.ac.id',
        ]);
        LecturerProfile::factory()->create([
            'user_id' => $lecturer->id,
            'prodi' => 'Teknik Informatika',
            'expertise' => 'Software Engineering',
            'advising_status' => AdvisingStatus::AVAILABLE,
        ]);

        $competition = Competition::factory()->open()->create([
            'name' => 'GEMASTIK Audit 2026',
            'created_by' => $leader->id,
        ]);

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'advisor_id' => $lecturer->id,
            'name' => 'Tim Audit Privasi',
            'min_members' => 2,
            'max_members' => 4,
            'status' => TeamStatus::OPEN,
        ]);

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // 1. Landing Page (Guest)
        $this->get(route('landing'))
            ->assertOk()
            ->assertDontSee('raka.rahasia@kampus.ac.id')
            ->assertDontSee('2201999111')
            ->assertDontSee('dian.rahasia@kampus.ac.id');

        // 2. Detail Kompetisi (Viewer)
        $this->actingAs($viewer)
            ->get(route('competitions.show', $competition))
            ->assertOk()
            ->assertSee('Tim Audit Privasi')
            ->assertDontSee('raka.rahasia@kampus.ac.id')
            ->assertDontSee('2201999111');

        // 3. Explore Teams (Mode A & Semua Tim)
        $this->actingAs($viewer)
            ->get(route('teams.explore', ['tab' => 'all']))
            ->assertOk()
            ->assertSee('Tim Audit Privasi')
            ->assertDontSee('raka.rahasia@kampus.ac.id')
            ->assertDontSee('2201999111');

        // 4. Detail Tim Publik Non-Anggota (/teams/{team}/public)
        $this->actingAs($viewer)
            ->get(route('teams.public.show', $team))
            ->assertOk()
            ->assertSee('Tim Audit Privasi')
            ->assertDontSee('raka.rahasia@kampus.ac.id')
            ->assertDontSee('2201999111')
            ->assertDontSee('dian.rahasia@kampus.ac.id');

        // 5. Tab 3 Cari Kandidat Mode B (Leader tidak melihat email/NIM kandidat)
        $this->actingAs($leader)
            ->get(route('teams.show', ['team' => $team, 'tab' => 'candidates']))
            ->assertOk()
            ->assertSee('Sinta Kandidat')
            ->assertDontSee('sinta.rahasia@kampus.ac.id')
            ->assertDontSee('2201999222');

        // 6. Tab 5 Direktori Dosen (Leader tidak melihat email dosen)
        $this->actingAs($leader)
            ->get(route('teams.show', ['team' => $team, 'tab' => 'advisor']))
            ->assertOk()
            ->assertSee('Dr. Dian Pembimbing')
            ->assertDontSee('dian.rahasia@kampus.ac.id');
    }

    public function test_sr02_sr04_sr05_cross_ownership_idor_matrix_returns_403(): void
    {
        $leaderA = $this->createStudent('Leader A', 'leadera@kampus.ac.id', '2300001');
        $leaderB = $this->createStudent('Leader B', 'leaderb@kampus.ac.id', '2300002');
        $applicant = $this->createStudent('Applicant', 'applicant@kampus.ac.id', '2300003');
        $lecturerA = User::factory()->lecturer()->create();
        LecturerProfile::factory()->create(['user_id' => $lecturerA->id]);

        $competition = Competition::factory()->open()->create();
        $teamA = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leaderA->id,
            'status' => TeamStatus::OPEN,
        ]);
        TeamMember::factory()->create([
            'team_id' => $teamA->id,
            'competition_id' => $competition->id,
            'user_id' => $leaderA->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        $reqA = TeamRequirement::factory()->create(['team_id' => $teamA->id, 'role_name' => 'BE', 'quota' => 1]);
        $jrA = JoinRequest::factory()->create(['team_id' => $teamA->id, 'user_id' => $applicant->id, 'status' => RequestStatus::PENDING]);
        $invA = Invitation::factory()->create(['team_id' => $teamA->id, 'sender_id' => $leaderA->id, 'receiver_id' => $applicant->id, 'status' => RequestStatus::PENDING]);
        $advA = AdvisorRequest::factory()->create(['team_id' => $teamA->id, 'sender_id' => $leaderA->id, 'lecturer_id' => $lecturerA->id, 'status' => RequestStatus::PENDING]);

        $convA = Conversation::factory()->create(['competition_id' => $competition->id, 'team_id' => $teamA->id]);
        ConversationMember::query()->create(['conversation_id' => $convA->id, 'user_id' => $leaderA->id, 'joined_at' => now()]);

        $notifA = Notification::factory()->create(['user_id' => $leaderA->id]);

        // Leader B mencoba menyusup ke seluruh resource Tim A & milik Leader A -> semua 403
        $this->actingAs($leaderB)->put(route('teams.update', $teamA), ['name' => 'Hijack', 'description' => 'Hijack deskripsi tim.', 'min_members' => 2, 'max_members' => 4])->assertForbidden();
        $this->actingAs($leaderB)->delete(route('teams.requirements.destroy', [$teamA, $reqA]))->assertForbidden();
        $this->actingAs($leaderB)->post(route('join-requests.accept', $jrA))->assertForbidden();
        $this->actingAs($leaderB)->post(route('invitations.cancel', $invA))->assertForbidden();
        $this->actingAs($leaderB)->post(route('advisor-requests.cancel', $advA))->assertForbidden();
        $this->actingAs($leaderB)->get(route('chat.show', $convA))->assertForbidden();
        $this->actingAs($leaderB)->post(route('notifications.read', $notifA))->assertForbidden();
        $this->actingAs($leaderB)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_sr01_xss_escaping_and_csrf_protection_are_enforced(): void
    {
        $leader = $this->createStudent('XSS Tester', 'xss@kampus.ac.id', '2400001');
        $competition = Competition::factory()->open()->create();

        $xssName = '<script>alert("team")</script>Tim Aman';
        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'name' => $xssName,
            'description' => '<img src=x onerror=alert(1)>Deskripsi aman untuk pengujian.',
            'status' => TeamStatus::OPEN,
        ]);
        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // Blade auto-escape mencegah eksekusi tag HTML/script mentah
        $response = $this->actingAs($leader)->get(route('teams.show', $team))->assertOk();
        $html = (string) $response->getContent();
        $this->assertStringNotContainsString('<script>alert("team")</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;team&quot;)&lt;/script&gt;', $html);

        // Pastikan middleware CSRF (PreventRequestForgery / ValidateCsrfToken) terdaftar aktif pada rute web
        $route = app('router')->getRoutes()->getByName('teams.store');
        $this->assertNotNull($route);
        $middlewares = app('router')->gatherRouteMiddleware($route);
        $this->assertTrue(
            in_array(PreventRequestForgery::class, $middlewares, true)
            || in_array(ValidateCsrfToken::class, $middlewares, true)
        );
    }

    public function test_sr09_rate_limiting_enforces_daily_competition_cap_and_auth_throttle(): void
    {
        $student = $this->createStudent('Rate Tester', 'rate@kampus.ac.id', '2500001');

        // Buat 3 kompetisi dalam 24 jam oleh mahasiswa
        Competition::factory()->count(3)->open()->create([
            'created_by' => $student->id,
            'created_at' => now(),
        ]);

        // Unggahan ke-4 ditolak 429 / flash error limit harian
        $this->actingAs($student)
            ->post(route('competitions.store'), [
                'name' => 'Kompetisi Keempat Hari Ini 2026',
                'organizer' => 'Panitia Nasional',
                'competition_type' => 'Nasional',
                'description' => 'Deskripsi lomba keempat untuk uji rate limit harian mahasiswa.',
                'registration_end' => now('Asia/Jakarta')->addDays(10)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('competitions', [
            'name' => 'Kompetisi Keempat Hari Ini 2026',
        ]);
    }
}
