<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Enums\DayOfWeek;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Interest;
use App\Models\JoinRequest;
use App\Models\LecturerProfile;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamAvailability;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(int $completion = 85, array $userAttributes = [], array $profileAttributes = []): User
    {
        $student = User::factory()->student()->create($userAttributes);
        StudentProfile::factory()->create(array_merge([
            'user_id' => $student->id,
            'profile_completion' => $completion,
        ], $profileAttributes));

        return $student;
    }

    /**
     * @return array{team: Team, conversation: Conversation}
     */
    private function createTeamWithConversation(User $leader, Competition $competition, array $teamAttributes = []): array
    {
        $team = Team::factory()->create(array_merge([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'min_members' => 2,
            'max_members' => 4,
            'status' => TeamStatus::OPEN,
        ], $teamAttributes));

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'team_requirement_id' => null,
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

    public function test_leader_can_crud_requirements_and_enforces_dec13_and_aud11(): void
    {
        $leader = $this->createStudent();
        $member = $this->createStudent();
        $competition = Competition::factory()->open()->create();
        $react = Skill::factory()->create(['name' => 'React']);
        $laravel = Skill::factory()->create(['name' => 'Laravel']);

        ['team' => $team] = $this->createTeamWithConversation($leader, $competition, [
            'min_members' => 2,
            'max_members' => 4, // max non-leader slots = 3
        ]);

        // Tambah posisi Frontend (kuota 2) -> sukses
        $this->actingAs($leader)
            ->post(route('teams.requirements.store', $team), [
                'role_name' => 'Frontend Developer',
                'description' => 'Membangun antarmuka pengguna.',
                'quota' => 2,
                'skill_ids' => [$react->id],
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'settings']))
            ->assertSessionHas('success');

        $frontendReq = TeamRequirement::query()->where('team_id', $team->id)->where('role_name', 'Frontend Developer')->firstOrFail();
        $this->assertDatabaseHas('team_requirement_skills', [
            'team_requirement_id' => $frontendReq->id,
            'skill_id' => $react->id,
        ]);

        // DEC-13: Tambah posisi Backend kuota 2 (total 2+2=4 > max_members-1=3) -> ditolak validasi
        $this->actingAs($leader)
            ->post(route('teams.requirements.store', $team), [
                'role_name' => 'Backend Developer',
                'quota' => 2,
                'skill_ids' => [$laravel->id],
            ])
            ->assertSessionHasErrors('quota');

        // Tambah posisi Backend kuota 1 (total 2+1=3 <= 3) -> sukses
        $this->actingAs($leader)
            ->post(route('teams.requirements.store', $team), [
                'role_name' => 'Backend Developer',
                'quota' => 1,
                'skill_ids' => [$laravel->id],
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'settings']));

        $backendReq = TeamRequirement::query()->where('team_id', $team->id)->where('role_name', 'Backend Developer')->firstOrFail();

        // Tempatkan 2 anggota aktif di posisi Frontend untuk uji AUD-11
        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $member->id,
            'team_requirement_id' => $frontendReq->id,
            'role_name' => 'Frontend Developer',
            'status' => TeamMemberStatus::ACTIVE,
        ]);
        $member2 = $this->createStudent();
        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $member2->id,
            'team_requirement_id' => $frontendReq->id,
            'role_name' => 'Frontend Developer',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // AUD-11: Turunkan kuota Frontend dari 2 ke 1 sementara sudah terisi 2 anggota aktif -> ditolak
        $this->actingAs($leader)
            ->put(route('teams.requirements.update', [$team, $frontendReq]), [
                'role_name' => 'Frontend Developer',
                'quota' => 1,
                'skill_ids' => [$react->id],
            ])
            ->assertSessionHasErrors('quota');

        // AUD-11: Hapus posisi yang masih diisi anggota aktif -> ditolak aman dengan flash warning
        $this->actingAs($leader)
            ->from(route('teams.show', ['team' => $team, 'tab' => 'settings']))
            ->delete(route('teams.requirements.destroy', [$team, $frontendReq]))
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'settings']))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('team_requirements', ['id' => $frontendReq->id]);

        // Update nama & skill posisi Backend -> sukses
        $this->actingAs($leader)
            ->put(route('teams.requirements.update', [$team, $backendReq]), [
                'role_name' => 'Lead Backend Engineer',
                'description' => 'API Laravel & PostgreSQL',
                'quota' => 1,
                'skill_ids' => [$laravel->id, $react->id],
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'settings']))
            ->assertSessionHas('success');
        $this->assertSame('Lead Backend Engineer', $backendReq->fresh()->role_name);

        // Hapus posisi Backend yang masih kosong (0 anggota aktif) -> sukses
        $this->actingAs($leader)
            ->delete(route('teams.requirements.destroy', [$team, $backendReq]))
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'settings']))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('team_requirements', ['id' => $backendReq->id]);
    }

    public function test_remove_member_and_self_leave_preserve_full_status_and_enforce_br14(): void
    {
        $leader = $this->createStudent();
        $member1 = $this->createStudent();
        $member2 = $this->createStudent();
        $outsider = $this->createStudent();
        $competition = Competition::factory()->open()->create();

        ['team' => $team, 'conversation' => $conversation] = $this->createTeamWithConversation($leader, $competition, [
            'min_members' => 2,
            'max_members' => 3,
            'status' => TeamStatus::FULL,
        ]);

        foreach ([$member1, $member2] as $m) {
            TeamMember::factory()->create([
                'team_id' => $team->id,
                'competition_id' => $competition->id,
                'user_id' => $m->id,
                'role_name' => 'Developer',
                'status' => TeamMemberStatus::ACTIVE,
            ]);
            ConversationMember::query()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $m->id,
                'joined_at' => now(),
            ]);
        }

        // Outsider ditolak 403 saat mencoba leave
        $this->actingAs($outsider)
            ->post(route('teams.leave', $team))
            ->assertForbidden();

        // Ketua tidak bisa mengeluarkan diri sendiri
        $this->actingAs($leader)
            ->from(route('teams.show', $team))
            ->delete(route('teams.members.remove', [$team, $leader]))
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHas('warning');

        // AC-05.3 & BR-10: Anggota 1 self-leave saat lomba OPEN -> LEFT, keluar chat, tim FULL tetap FULL
        $this->actingAs($member1)
            ->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.my'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $member1->id,
            'status' => TeamMemberStatus::LEFT->value,
        ]);
        $this->assertDatabaseMissing('conversation_members', [
            'conversation_id' => $conversation->id,
            'user_id' => $member1->id,
        ]);
        $this->assertSame(TeamStatus::FULL, $team->fresh()->status);

        // BR-14: Saat kompetisi CLOSED, anggota biasa (member2) ditolak self-leave
        $competition->update(['status' => CompetitionStatus::CLOSED]);

        $this->actingAs($member2)
            ->from(route('teams.show', $team))
            ->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $member2->id,
            'status' => TeamMemberStatus::ACTIVE->value,
        ]);

        // Ketua tetap dapat mengeluarkan anggota (status REMOVED) & keluar dari chat, tim FULL tetap FULL
        $this->actingAs($leader)
            ->delete(route('teams.members.remove', [$team, $member2]))
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'overview']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $member2->id,
            'status' => TeamMemberStatus::REMOVED->value,
        ]);
        $this->assertDatabaseMissing('conversation_members', [
            'conversation_id' => $conversation->id,
            'user_id' => $member2->id,
        ]);
        $this->assertSame(TeamStatus::FULL, $team->fresh()->status);
    }

    public function test_leader_cannot_leave_before_transfer_and_transfer_preserves_requirement_per_dec14(): void
    {
        $leader = $this->createStudent();
        $member = $this->createStudent();
        $competition = Competition::factory()->open()->create();

        ['team' => $team, 'conversation' => $conversation] = $this->createTeamWithConversation($leader, $competition);

        $requirement = TeamRequirement::factory()->create([
            'team_id' => $team->id,
            'role_name' => 'Frontend Developer',
            'quota' => 1,
        ]);

        $memberRow = TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $member->id,
            'team_requirement_id' => $requirement->id,
            'role_name' => 'Frontend Developer',
            'status' => TeamMemberStatus::ACTIVE,
        ]);
        ConversationMember::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $member->id,
            'joined_at' => now(),
        ]);

        // AC-05.2 & BR-15: Ketua gagal keluar selama masih ada anggota aktif lain
        $this->actingAs($leader)
            ->from(route('teams.show', $team))
            ->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHas('warning');

        $this->assertSame($leader->id, $team->fresh()->leader_id);

        // Alihkan jabatan ketua ke member (DEC-14)
        $this->actingAs($leader)
            ->post(route('teams.transfer-leader', $team), [
                'new_leader_id' => $member->id,
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'overview']))
            ->assertSessionHas('success');

        $this->assertSame($member->id, $team->fresh()->leader_id);

        // DEC-14: team_requirement_id ketua baru tetap dipertahankan (kuota tidak bocor)
        $this->assertSame($requirement->id, $memberRow->fresh()->team_requirement_id);
        $this->assertSame('Frontend Developer', $memberRow->fresh()->role_name);

        // DEC-14: Mantan ketua berubah role_name menjadi 'Anggota Umum'
        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $leader->id,
            'team_requirement_id' => null,
            'role_name' => 'Anggota Umum',
            'status' => TeamMemberStatus::ACTIVE->value,
        ]);

        // Setelah jabatan dialihkan, mantan ketua kini dapat keluar dari tim
        $this->actingAs($leader)
            ->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.my'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $leader->id,
            'status' => TeamMemberStatus::LEFT->value,
        ]);
    }

    public function test_idor_cross_leader_and_member_authorization_matrix_returns_403(): void
    {
        $leaderA = $this->createStudent();
        $memberA = $this->createStudent();
        $leaderB = $this->createStudent();
        $competition = Competition::factory()->open()->create();

        ['team' => $teamA] = $this->createTeamWithConversation($leaderA, $competition);
        ['team' => $teamB] = $this->createTeamWithConversation($leaderB, $competition);

        TeamMember::factory()->create([
            'team_id' => $teamA->id,
            'competition_id' => $competition->id,
            'user_id' => $memberA->id,
            'role_name' => 'Backend',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        $reqA = TeamRequirement::factory()->create([
            'team_id' => $teamA->id,
            'role_name' => 'UI/UX',
            'quota' => 1,
        ]);

        $reqB = TeamRequirement::factory()->create([
            'team_id' => $teamB->id,
            'role_name' => 'Mobile',
            'quota' => 1,
        ]);

        // BR-11, BR-12, SR-02, SR-05: Ketua Tim B tidak boleh memutasi Tim A sedikit pun
        $this->actingAs($leaderB)->put(route('teams.update', $teamA), [
            'name' => 'Hijacked Team',
            'description' => 'Percobaan IDOR lintas ketua tim.',
            'min_members' => 2,
            'max_members' => 4,
        ])->assertForbidden();

        $this->actingAs($leaderB)->patch(route('teams.status.update', $teamA), [
            'status' => TeamStatus::CLOSED->value,
        ])->assertForbidden();

        $this->actingAs($leaderB)->delete(route('teams.destroy', $teamA))->assertForbidden();

        $this->actingAs($leaderB)->post(route('teams.requirements.store', $teamA), [
            'role_name' => 'Injected Role',
            'quota' => 1,
        ])->assertForbidden();

        $this->actingAs($leaderB)->put(route('teams.requirements.update', [$teamA, $reqA]), [
            'role_name' => 'Hijacked Role',
            'quota' => 1,
        ])->assertForbidden();

        $this->actingAs($leaderB)->delete(route('teams.requirements.destroy', [$teamA, $reqA]))->assertForbidden();

        $this->actingAs($leaderB)->delete(route('teams.members.remove', [$teamA, $memberA]))->assertForbidden();

        $this->actingAs($leaderB)->post(route('teams.transfer-leader', $teamA), [
            'new_leader_id' => $memberA->id,
        ])->assertForbidden();

        // Cross-team requirement tampering (Leader A mencoba mengedit requirement milik Tim B via URL Tim A)
        $this->actingAs($leaderA)->put(route('teams.requirements.update', [$teamA, $reqB]), [
            'role_name' => 'Tampered',
            'quota' => 1,
        ])->assertForbidden();

        $this->actingAs($leaderA)->delete(route('teams.requirements.destroy', [$teamA, $reqB]))->assertNotFound();

        // Anggota biasa Tim A juga ditolak 403 untuk semua aksi khusus Ketua Tim
        $this->actingAs($memberA)->post(route('teams.requirements.store', $teamA), [
            'role_name' => 'Unauthorized Role',
            'quota' => 1,
        ])->assertForbidden();

        $this->actingAs($memberA)->delete(route('teams.members.remove', [$teamA, $leaderA]))->assertForbidden();

        $this->actingAs($memberA)->post(route('teams.transfer-leader', $teamA), [
            'new_leader_id' => $memberA->id,
        ])->assertForbidden();
    }

    public function test_adaptive_team_show_ui_displays_five_tabs_for_leader_and_one_tab_for_member(): void
    {
        $leader = $this->createStudent();
        $member = $this->createStudent();
        $competition = Competition::factory()->open()->create();

        ['team' => $team] = $this->createTeamWithConversation($leader, $competition);
        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $member->id,
            'role_name' => 'UI/UX Designer',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // Ketua melihat 5 tab lengkap
        $this->actingAs($leader)
            ->get(route('teams.show', $team))
            ->assertOk()
            ->assertSee('Ringkasan &amp; Anggota', false)
            ->assertSee('Posisi &amp; Pengaturan', false)
            ->assertSee('Cari Kandidat')
            ->assertSee('Lamaran &amp; Undangan', false)
            ->assertSee('Dosen Pembimbing');

        // Anggota biasa langsung melihat konten ringkasan & anggota tanpa bar navigasi tab tunggal + tombol Keluar Tim
        $this->actingAs($member)
            ->get(route('teams.show', $team))
            ->assertOk()
            ->assertSee('Anggota Tim Aktif')
            ->assertSee('Keluar dari Tim')
            ->assertDontSee('Navigasi Tab Tim')
            ->assertDontSee('Ringkasan &amp; Anggota', false)
            ->assertDontSee('Posisi &amp; Pengaturan', false)
            ->assertDontSee('Cari Kandidat');
    }

    public function test_public_team_detail_hides_all_pii_and_enforces_dec19_redirects(): void
    {
        $leader = $this->createStudent(90, [
            'name' => 'Budi Santoso',
            'email' => 'budi.rahasia@kampus.ac.id',
        ], [
            'nim' => '230999888777',
            'prodi' => 'Teknik Informatika',
            'semester' => 6,
        ]);

        $member = $this->createStudent(85, [
            'name' => 'Siti Rahma',
            'email' => 'siti.rahasia@kampus.ac.id',
        ], [
            'nim' => '230111222333',
            'prodi' => 'Sistem Informasi',
            'semester' => 4,
        ]);

        $advisor = User::factory()->lecturer()->create([
            'name' => 'Dr. Hendra Wijaya',
            'email' => 'hendra.dosen@kampus.ac.id',
        ]);
        LecturerProfile::factory()->create([
            'user_id' => $advisor->id,
            'prodi' => 'Teknik Informatika',
            'expertise' => 'Kecerdasan Buatan & Rekayasa Perangkat Lunak',
        ]);

        $outsider = $this->createStudent(85);
        $competition = Competition::factory()->open()->create(['name' => 'GEMASTIK 2026']);

        ['team' => $team] = $this->createTeamWithConversation($leader, $competition, [
            'name' => 'Tim Nusantara Vision',
            'advisor_id' => $advisor->id,
            'min_members' => 2,
            'max_members' => 4,
            'status' => TeamStatus::OPEN,
        ]);

        $req = TeamRequirement::factory()->create([
            'team_id' => $team->id,
            'role_name' => 'Machine Learning Engineer',
            'quota' => 2,
        ]);
        $skill = Skill::factory()->create(['name' => 'PyTorch']);
        $req->skills()->sync([$skill->id]);

        $interest = Interest::factory()->create(['name' => 'Computer Vision']);
        $team->interests()->sync([$interest->id]);

        TeamAvailability::query()->create([
            'team_id' => $team->id,
            'day' => DayOfWeek::WEDNESDAY,
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
        ]);

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $member->id,
            'team_requirement_id' => $req->id,
            'role_name' => 'Machine Learning Engineer',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // AC-06.2 & SR-03: Non-anggota melihat info publik tim tanpa kebocoran NIM/email
        $this->actingAs($outsider)
            ->get(route('teams.public.show', $team))
            ->assertOk()
            ->assertSee('Tim Nusantara Vision')
            ->assertSee('Machine Learning Engineer')
            ->assertSee('PyTorch')
            ->assertSee('Computer Vision')
            ->assertSee('Rabu')
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Rahma')
            ->assertSee('Dr. Hendra Wijaya')
            ->assertSee('Tersisa 1 / 2 Slot')
            ->assertDontSee('budi.rahasia@kampus.ac.id')
            ->assertDontSee('230999888777')
            ->assertDontSee('siti.rahasia@kampus.ac.id')
            ->assertDontSee('230111222333')
            ->assertDontSee('hendra.dosen@kampus.ac.id');

        // DEC-19: Anggota aktif membuka /teams/{team}/public otomatis diarahkan ke /teams/{team}
        $this->actingAs($member)
            ->get(route('teams.public.show', $team))
            ->assertRedirect(route('teams.show', $team));

        $this->actingAs($leader)
            ->get(route('teams.public.show', $team))
            ->assertRedirect(route('teams.show', $team));

        // DEC-19: Non-anggota membuka /teams/{team} otomatis diarahkan ke /teams/{team}/public
        $this->actingAs($outsider)
            ->get(route('teams.show', $team))
            ->assertRedirect(route('teams.public.show', $team));
    }

    public function test_public_team_detail_renders_clean_left_accent_status_bar_for_pending_join_request(): void
    {
        $leader = $this->createStudent();
        $applicant = $this->createStudent();
        $competition = Competition::factory()->open()->verified()->create();

        ['team' => $team] = $this->createTeamWithConversation($leader, $competition, [
            'status' => TeamStatus::OPEN,
            'max_members' => 4,
        ]);

        JoinRequest::query()->create([
            'team_id' => $team->id,
            'user_id' => $applicant->id,
            'status' => RequestStatus::PENDING,
            'message' => 'Siap berkontribusi sebagai backend engineer.',
        ]);

        $this->actingAs($applicant)
            ->get(route('teams.public.show', $team))
            ->assertOk()
            ->assertSee('border-l-2 border-amber-500', false)
            ->assertSee('Lamaran Menunggu Tinjauan')
            ->assertSee('Permintaan gabung kamu ke tim ini sedang menunggu persetujuan Ketua Tim.')
            ->assertSee('Pantau di Rekrutmen')
            ->assertSee(route('recruitment.index'), false);
    }
}
