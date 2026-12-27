<?php

namespace Tests\Feature;

use App\Enums\AdvisingStatus;
use App\Enums\CompetitionStatus;
use App\Enums\RequestStatus;
use App\Enums\SkillLevel;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Interest;
use App\Models\JoinRequest;
use App\Models\LecturerProfile;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AdminPanelTest extends TestCase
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

    public function test_ac131_students_and_lecturers_receive_403_on_all_admin_routes(): void
    {
        $student = $this->createStudent();
        $lecturer = $this->createLecturer();
        $competition = Competition::factory()->open()->create();
        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $student->id,
        ]);
        $skill = Skill::factory()->create();
        $interest = Interest::factory()->create();

        foreach ([$student, $lecturer] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.dashboard'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.competitions.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->patch(route('admin.competitions.verify', $competition))->assertForbidden();
            $this->actingAs($nonAdmin)->patch(route('admin.competitions.close', $competition))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.teams.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.teams.show', $team))->assertForbidden();
            $this->actingAs($nonAdmin)->delete(route('admin.teams.destroy', $team), ['reason' => 'Not allowed'])->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.users.create'))->assertForbidden();
            $this->actingAs($nonAdmin)->patch(route('admin.users.toggle-active', $student))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.master.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->delete(route('admin.master.skills.destroy', $skill))->assertForbidden();
            $this->actingAs($nonAdmin)->delete(route('admin.master.interests.destroy', $interest))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.activity-logs.index'))->assertForbidden();
        }
    }

    public function test_admin_can_moderate_competitions_verify_extend_reopen_and_close(): void
    {
        $admin = User::factory()->admin()->create();
        $leader = $this->createStudent();
        $applicant = $this->createStudent();

        $competition = Competition::factory()->open()->create([
            'is_verified' => false,
        ]);

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'status' => TeamStatus::OPEN,
        ]);

        $pendingJoin = JoinRequest::factory()->create([
            'team_id' => $team->id,
            'user_id' => $applicant->id,
            'status' => RequestStatus::PENDING,
        ]);

        // Dashboard & index render
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee($competition->name);
        $this->actingAs($admin)->get(route('admin.competitions.index'))->assertOk()->assertSee($competition->name);

        // Toggle verifikasi
        $this->actingAs($admin)
            ->patch(route('admin.competitions.verify', $competition))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertTrue($competition->fresh()->is_verified);

        // Tutup paksa -> CLOSED + batalkan pending requests + notifikasi
        $this->actingAs($admin)
            ->patch(route('admin.competitions.close', $competition))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(CompetitionStatus::CLOSED, $competition->fresh()->status);
        $this->assertSame(RequestStatus::CANCELLED, $pendingJoin->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $applicant->id,
            'type' => 'competition_closed_by_admin',
        ]);

        // Perpanjang registration_end pada lomba CLOSED -> otomatis buka kembali ke OPEN (SRS-FR-04)
        $newDeadlineWib = now('Asia/Jakarta')->addDays(10)->format('Y-m-d\TH:i');
        $this->actingAs($admin)
            ->patch(route('admin.competitions.extend', $competition), [
                'registration_end' => $newDeadlineWib,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(CompetitionStatus::OPEN, $competition->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.competition.extended',
            'model_id' => $competition->id,
        ]);
    }

    public function test_ac132_admin_team_emergency_interventions_require_reason_log_audit_and_notify(): void
    {
        $admin = User::factory()->admin()->create();
        $leader = $this->createStudent();
        $member = $this->createStudent();
        $lecturer = $this->createLecturer();
        $competition = Competition::factory()->open()->create();

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'advisor_id' => $lecturer->id,
            'status' => TeamStatus::OPEN,
        ]);

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $member->id,
            'role_name' => 'Backend Developer',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        $conversation = Conversation::factory()->create([
            'competition_id' => $competition->id,
            'team_id' => $team->id,
        ]);

        foreach ([$leader, $member, $lecturer] as $u) {
            ConversationMember::query()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $u->id,
                'joined_at' => now(),
            ]);
        }

        $this->actingAs($admin)->get(route('admin.teams.index'))->assertOk()->assertSee($team->name);
        $this->actingAs($admin)->get(route('admin.teams.show', $team))->assertOk()->assertSee($member->name);

        // Tanpa reason -> ditolak validasi
        $this->actingAs($admin)
            ->delete(route('admin.teams.members.remove', [$team, $member]), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->delete(route('admin.teams.advisor.detach', $team), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->delete(route('admin.teams.destroy', $team), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        // Keluarkan anggota dengan reason
        $this->actingAs($admin)
            ->delete(route('admin.teams.members.remove', [$team, $member]), [
                'reason' => 'Melanggar kode etik kompetisi kampus.',
            ])
            ->assertRedirect(route('admin.teams.show', $team))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $member->id,
            'status' => TeamMemberStatus::REMOVED->value,
        ]);
        $this->assertDatabaseMissing('conversation_members', [
            'conversation_id' => $conversation->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.team.member_removed',
            'model_id' => $team->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $member->id,
            'type' => 'admin_member_removed',
        ]);

        // Lepas dosen pembimbing dengan reason (DEC-10)
        $this->actingAs($admin)
            ->delete(route('admin.teams.advisor.detach', $team), [
                'reason' => 'Penyesuaian pembagian tugas dosen oleh prodi.',
            ])
            ->assertRedirect(route('admin.teams.show', $team))
            ->assertSessionHas('success');

        $this->assertNull($team->fresh()->advisor_id);
        $this->assertDatabaseMissing('conversation_members', [
            'conversation_id' => $conversation->id,
            'user_id' => $lecturer->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.team.advisor_detached',
            'model_id' => $team->id,
        ]);

        // Bubarkan tim dengan reason
        $teamId = $team->id;
        $this->actingAs($admin)
            ->delete(route('admin.teams.destroy', $team), [
                'reason' => 'Tim terdeteksi spam duplikat.',
            ])
            ->assertRedirect(route('admin.teams.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('teams', ['id' => $teamId]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.team.disbanded',
            'model_id' => $teamId,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $leader->id,
            'type' => 'admin_team_disbanded',
        ]);
    }

    public function test_admin_can_create_lecturer_with_profile_and_block_user_with_immediate_logout(): void
    {
        $admin = User::factory()->admin()->create();
        $targetStudent = $this->createStudent();

        // Buat akun Dosen + lecturer_profiles auto-verified (DEC-05)
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Dr. Bambang Santoso',
                'email' => 'bambang.dosen@kampus.ac.id',
                'password' => 'Dosen12345',
                'password_confirmation' => 'Dosen12345',
                'role' => UserRole::LECTURER->value,
                'prodi' => 'Teknik Informatika',
                'expertise' => 'Cybersecurity, Cloud Computing',
                'advising_status' => AdvisingStatus::AVAILABLE->value,
                'bio' => 'Dosen pembimbing bidang keamanan siber.',
            ])
            ->assertRedirect(route('admin.users.index', ['role' => 'lecturer']))
            ->assertSessionHas('success');

        $newLecturer = User::query()->where('email', 'bambang.dosen@kampus.ac.id')->firstOrFail();
        $this->assertNotNull($newLecturer->email_verified_at);
        $this->assertDatabaseHas('lecturer_profiles', [
            'user_id' => $newLecturer->id,
            'prodi' => 'Teknik Informatika',
        ]);

        // Pastikan password tidak pernah tertulis di activity_logs (SR-07)
        $logs = ActivityLog::query()->where('model_id', $newLecturer->id)->get();
        foreach ($logs as $log) {
            $serialized = json_encode([$log->old_values, $log->new_values]);
            $this->assertStringNotContainsString('Dosen12345', (string) $serialized);
            $this->assertStringNotContainsString('"password"', (string) $serialized);
        }

        // Admin tidak boleh memblokir dirinya sendiri
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $admin))
            ->assertRedirect()
            ->assertSessionHas('warning');
        $this->assertTrue($admin->fresh()->is_active);

        // Blokir mahasiswa -> langsung ditolak / logout paksa pada request berikutnya
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $targetStudent))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse($targetStudent->fresh()->is_active);

        $this->actingAs($targetStudent->fresh())
            ->get(route('student.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_admin_master_data_crud_enforces_dec09_usage_protection_and_audit_log_is_immutable(): void
    {
        $admin = User::factory()->admin()->create();
        $student = $this->createStudent();

        // CRUD Skill
        $this->actingAs($admin)
            ->post(route('admin.master.skills.store'), [
                'name' => 'Rust Programming',
                'category' => 'Systems',
            ])
            ->assertRedirect(route('admin.master.index', ['tab' => 'skills']))
            ->assertSessionHas('success');

        $skill = Skill::query()->where('name', 'Rust Programming')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.master.skills.update', $skill), [
                'name' => 'Rust Lang',
                'category' => 'Backend',
            ])
            ->assertRedirect(route('admin.master.index', ['tab' => 'skills']))
            ->assertSessionHas('success');

        // Pasang skill ke mahasiswa -> DEC-09 menolak penghapusan
        $student->skills()->attach($skill->id, ['level' => SkillLevel::INTERMEDIATE->value, 'created_at' => now()]);

        $this->actingAs($admin)
            ->delete(route('admin.master.skills.destroy', $skill))
            ->assertRedirect(route('admin.master.index', ['tab' => 'skills']))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('skills', ['id' => $skill->id]);

        // Lepas skill -> berhasil dihapus
        $student->skills()->detach($skill->id);
        $this->actingAs($admin)
            ->delete(route('admin.master.skills.destroy', $skill))
            ->assertRedirect(route('admin.master.index', ['tab' => 'skills']))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);

        // CRUD Interest + proteksi DEC-09
        $this->actingAs($admin)
            ->post(route('admin.master.interests.store'), ['name' => 'Quantum Computing'])
            ->assertRedirect(route('admin.master.index', ['tab' => 'interests']))
            ->assertSessionHas('success');

        $interest = Interest::query()->where('name', 'Quantum Computing')->firstOrFail();
        $student->interests()->attach($interest->id, ['created_at' => now()]);

        $this->actingAs($admin)
            ->delete(route('admin.master.interests.destroy', $interest))
            ->assertRedirect(route('admin.master.index', ['tab' => 'interests']))
            ->assertSessionHas('error');

        $student->interests()->detach($interest->id);
        $this->actingAs($admin)
            ->delete(route('admin.master.interests.destroy', $interest))
            ->assertRedirect(route('admin.master.index', ['tab' => 'interests']))
            ->assertSessionHas('success');

        // Audit log filter page & immutability NFR-06
        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index', [
                'user_id' => $admin->id,
                'action' => 'skill',
                'date_from' => now('Asia/Jakarta')->format('Y-m-d'),
                'date_to' => now('Asia/Jakarta')->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertSee('skill.created');

        $log = ActivityLog::query()->firstOrFail();

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }

    public function test_admin_competition_edit_navigation_returns_to_admin_competitions_list(): void
    {
        $admin = User::factory()->admin()->create();
        $student = $this->createStudent();
        $competition = Competition::factory()->open()->create([
            'created_by' => $student->id,
            'name' => 'Lomba Navigasi Admin 2026',
        ]);

        $adminIndexUrl = route('admin.competitions.index');
        $detailUrl = route('competitions.show', $competition);

        // 1. Halaman daftar Manajemen & Moderasi Kompetisi menyertakan ?from=admin pada tombol Edit
        $this->actingAs($admin)
            ->get($adminIndexUrl)
            ->assertOk()
            ->assertSee(route('competitions.edit', ['competition' => $competition, 'from' => 'admin']), false);

        // 2. Form Edit dibuka dari Admin menampilkan breadcrumb, tombol Kembali, Batal, dan hidden input ke /admin/competitions
        $this->actingAs($admin)
            ->get(route('competitions.edit', ['competition' => $competition, 'from' => 'admin']))
            ->assertOk()
            ->assertSee('Manajemen Kompetisi')
            ->assertSee('Kembali ke Manajemen Kompetisi')
            ->assertSee('href="'.$adminIndexUrl.'"', false)
            ->assertSee('<input type="hidden" name="from" value="admin">', false);

        // 3. Simpan Perubahan dari konteks Admin kembali ke /admin/competitions
        $this->actingAs($admin)
            ->put(route('competitions.update', $competition), [
                'from' => 'admin',
                'name' => 'Lomba Navigasi Admin 2026 Updated',
                'organizer' => $competition->organizer,
                'competition_type' => $competition->competition_type,
                'description' => 'Deskripsi lengkap kompetisi hasil edit dari panel admin.',
                'registration_end' => now('Asia/Jakarta')->addDays(15)->format('Y-m-d\TH:i'),
                'location' => 'Bandung',
            ])
            ->assertRedirect($adminIndexUrl)
            ->assertSessionHas('success');

        $this->assertSame('Lomba Navigasi Admin 2026 Updated', $competition->fresh()->name);

        // 4. Non-admin (pembuat lomba) yang mengakses ?from=admin tetap kembali ke Detail Lomba (tidak bocor ke rute Admin)
        $this->actingAs($student)
            ->get(route('competitions.edit', ['competition' => $competition, 'from' => 'admin']))
            ->assertOk()
            ->assertSee('Kembali ke Detail Lomba')
            ->assertSee('href="'.$detailUrl.'"', false)
            ->assertDontSee('<input type="hidden" name="from" value="admin">', false);

        // 5. Admin mengakses form edit langsung tanpa ?from=admin tetap kembali ke Detail Lomba
        $this->actingAs($admin)
            ->get(route('competitions.edit', $competition))
            ->assertOk()
            ->assertSee('Kembali ke Detail Lomba')
            ->assertSee('href="'.$detailUrl.'"', false);
    }
}
