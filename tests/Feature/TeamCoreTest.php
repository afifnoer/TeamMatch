<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Enums\DayOfWeek;
use App\Enums\RequestStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Models\AdvisorRequest;
use App\Models\Competition;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamCoreTest extends TestCase
{
    use RefreshDatabase;

    private function createReadyStudent(int $completion = 80): User
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->create([
            'user_id' => $student->id,
            'profile_completion' => $completion,
        ]);

        return $student;
    }

    public function test_create_team_transaction_creates_leader_member_requirements_and_conversation(): void
    {
        $leader = $this->createReadyStudent(85);
        $competition = Competition::factory()->open()->create();
        $laravel = Skill::factory()->create(['name' => 'Laravel']);
        $react = Skill::factory()->create(['name' => 'React']);
        $aiInterest = Interest::factory()->create(['name' => 'Artificial Intelligence']);

        $this->actingAs($leader)
            ->get(route('teams.create', ['competition_id' => $competition->id]))
            ->assertOk();

        $response = $this->actingAs($leader)
            ->post(route('teams.store'), [
                'competition_id' => $competition->id,
                'name' => '  Tim Garuda   AI  ',
                'description' => 'Membangun solusi cerdas berbasis machine learning untuk kompetisi nasional.',
                'min_members' => 2,
                'max_members' => 4,
                'initial_status' => TeamStatus::OPEN->value,
                'interest_ids' => [$aiInterest->id],
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY->value, 'start_time' => '19:00', 'end_time' => '21:00'],
                    ['day' => DayOfWeek::SATURDAY->value, 'start_time' => '09:00', 'end_time' => '12:00'],
                ],
                'requirements' => [
                    [
                        'role_name' => 'Frontend Developer',
                        'description' => 'Menguasai SPA dan desain responsif.',
                        'quota' => 1,
                        'skill_ids' => [$react->id],
                    ],
                    [
                        'role_name' => 'Backend Developer',
                        'description' => 'API dan database PostgreSQL.',
                        'quota' => 2,
                        'skill_ids' => [$laravel->id],
                    ],
                ],
            ]);

        $team = Team::query()->where('name', 'Tim Garuda AI')->first();
        $this->assertNotNull($team);

        $response->assertRedirect(route('teams.show', $team))
            ->assertSessionHas('success');

        $this->assertSame(TeamStatus::OPEN, $team->status);
        $this->assertSame($leader->id, $team->leader_id);

        // BR-02: Ketua otomatis menjadi anggota ACTIVE pertama dengan role_name = 'Leader'
        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'team_requirement_id' => null,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE->value,
        ]);

        // Minat, jadwal, dan kebutuhan posisi tersimpan
        $this->assertDatabaseHas('team_interests', [
            'team_id' => $team->id,
            'interest_id' => $aiInterest->id,
        ]);
        $this->assertDatabaseCount('team_availabilities', 2);
        $this->assertDatabaseCount('team_requirements', 2);
        $this->assertDatabaseCount('team_requirement_skills', 2);

        // Ruang chat tim & peserta ketua otomatis terbentuk
        $this->assertDatabaseHas('conversations', [
            'competition_id' => $competition->id,
            'team_id' => $team->id,
        ]);
        $this->assertDatabaseHas('conversation_members', [
            'conversation_id' => $team->conversation->id,
            'user_id' => $leader->id,
        ]);
    }

    public function test_store_team_supports_initial_closed_status_and_enforces_br01_br26_dec13_and_guards(): void
    {
        $incompleteStudent = $this->createReadyStudent(55);
        $leader = $this->createReadyStudent(80);
        $openCompetition = Competition::factory()->open()->create();
        $closedCompetition = Competition::factory()->closed()->create();

        // Guard profil < 70% ditolak ke student.profile.edit
        $this->actingAs($incompleteStudent)
            ->post(route('teams.store'), [
                'competition_id' => $openCompetition->id,
                'name' => 'Tim Belum Lengkap',
                'description' => 'Deskripsi tim mahasiswa belum lengkap.',
                'min_members' => 2,
                'max_members' => 3,
                'initial_status' => TeamStatus::OPEN->value,
            ])
            ->assertRedirect(route('student.profile.edit'))
            ->assertSessionHas('warning');

        // DEC-13 & AC-05.4: SUM(quota) > max_members - 1 ditolak
        $this->actingAs($leader)
            ->from(route('teams.create'))
            ->post(route('teams.store'), [
                'competition_id' => $openCompetition->id,
                'name' => 'Tim Kuota Berlebih',
                'description' => 'Total kuota posisi melebihi slot non-ketua.',
                'min_members' => 2,
                'max_members' => 3,
                'initial_status' => TeamStatus::OPEN->value,
                'requirements' => [
                    ['role_name' => 'Frontend', 'quota' => 2],
                    ['role_name' => 'Backend', 'quota' => 1],
                ],
            ])
            ->assertRedirect(route('teams.create'))
            ->assertSessionHasErrors(['requirements']);

        // DEC-17: jadwal tim tumpang tindih pada hari sama ditolak
        $this->actingAs($leader)
            ->from(route('teams.create'))
            ->post(route('teams.store'), [
                'competition_id' => $openCompetition->id,
                'name' => 'Tim Jadwal Overlap',
                'description' => 'Jadwal diskusi bentrok pada hari Senin.',
                'min_members' => 2,
                'max_members' => 3,
                'initial_status' => TeamStatus::OPEN->value,
                'availabilities' => [
                    ['day' => DayOfWeek::MONDAY->value, 'start_time' => '18:00', 'end_time' => '20:00'],
                    ['day' => DayOfWeek::MONDAY->value, 'start_time' => '19:00', 'end_time' => '21:00'],
                ],
            ])
            ->assertRedirect(route('teams.create'))
            ->assertSessionHasErrors(['availabilities']);

        // BR-26: kompetisi CLOSED ditolak buat tim
        $this->actingAs($leader)
            ->from(route('teams.create'))
            ->post(route('teams.store'), [
                'competition_id' => $closedCompetition->id,
                'name' => 'Tim Lomba Tutup',
                'description' => 'Mencoba buat tim di kompetisi arsip.',
                'min_members' => 2,
                'max_members' => 3,
                'initial_status' => TeamStatus::OPEN->value,
            ])
            ->assertRedirect(route('teams.create'))
            ->assertSessionHas('error');

        // AC-05.1: buat tim dengan initial_status = CLOSED berhasil & tidak muncul pada daftar OPEN di competitions.show
        $this->actingAs($leader)
            ->post(route('teams.store'), [
                'competition_id' => $openCompetition->id,
                'name' => 'Tim Privat Awal',
                'description' => 'Tim dengan status awal CLOSED sebelum posisi disiapkan.',
                'min_members' => 2,
                'max_members' => 4,
                'initial_status' => TeamStatus::CLOSED->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('teams', [
            'name' => 'Tim Privat Awal',
            'status' => TeamStatus::CLOSED->value,
        ]);

        // Tim CLOSED tidak muncul di daftar OPEN default pada competitions.show
        $this->actingAs($leader)
            ->get(route('competitions.show', $openCompetition))
            ->assertOk()
            ->assertDontSee('Tim Privat Awal');

        // BR-01: mahasiswa yang sudah ACTIVE di tim pada lomba sama ditolak membuat tim ke-2
        $this->actingAs($leader)
            ->from(route('teams.create'))
            ->post(route('teams.store'), [
                'competition_id' => $openCompetition->id,
                'name' => 'Tim Kedua Lomba Sama',
                'description' => 'Seharusnya ditolak aturan BR-01.',
                'min_members' => 2,
                'max_members' => 3,
                'initial_status' => TeamStatus::OPEN->value,
            ])
            ->assertRedirect(route('teams.create'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('teams', ['name' => 'Tim Kedua Lomba Sama']);
    }

    public function test_my_teams_and_team_show_enforce_membership_and_separate_active_vs_completed(): void
    {
        $leader = $this->createReadyStudent(85);
        $outsider = $this->createReadyStudent(85);
        $compOpen = Competition::factory()->open()->create();
        $compClosed = Competition::factory()->closed()->create();

        $activeTeam = Team::factory()->create([
            'competition_id' => $compOpen->id,
            'leader_id' => $leader->id,
            'name' => 'Tim Aktif Nusantara',
            'status' => TeamStatus::OPEN,
        ]);
        TeamMember::factory()->create([
            'team_id' => $activeTeam->id,
            'competition_id' => $compOpen->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        $completedTeam = Team::factory()->create([
            'competition_id' => $compClosed->id,
            'leader_id' => $leader->id,
            'name' => 'Tim Arsip Juara',
            'status' => TeamStatus::COMPLETED,
        ]);
        TeamMember::factory()->create([
            'team_id' => $completedTeam->id,
            'competition_id' => $compClosed->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // Tab aktif hanya tampilkan tim non-COMPLETED
        $this->actingAs($leader)
            ->get(route('teams.my'))
            ->assertOk()
            ->assertSee('Tim Aktif Nusantara')
            ->assertDontSee('Tim Arsip Juara');

        // Tab completed tampilkan riwayat tim COMPLETED
        $this->actingAs($leader)
            ->get(route('teams.my', ['tab' => 'completed']))
            ->assertOk()
            ->assertSee('Tim Arsip Juara')
            ->assertDontSee('Tim Aktif Nusantara');

        // DEC-19: Ketua boleh melihat /teams/{team}, non-anggota diarahkan ke /teams/{team}/public
        $this->actingAs($leader)->get(route('teams.show', $activeTeam))->assertOk();
        $this->actingAs($outsider)
            ->get(route('teams.show', $activeTeam))
            ->assertRedirect(route('teams.public.show', $activeTeam));
    }

    public function test_update_team_enforces_policy_dec15_auto_full_and_dec16_leader_access(): void
    {
        // DEC-16: ketua dengan profil < 70% tetap dapat mengelola tim yang sudah dipimpinnya
        $leader = $this->createReadyStudent(50);
        $member = $this->createReadyStudent(80);
        $otherLeader = $this->createReadyStudent(80);
        $lecturer = User::factory()->lecturer()->create();
        $competition = Competition::factory()->open()->create();

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'advisor_id' => $lecturer->id,
            'name' => 'Tim Awal',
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
        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $member->id,
            'role_name' => 'Backend',
            'status' => TeamMemberStatus::ACTIVE,
        ]);
        TeamRequirement::factory()->create([
            'team_id' => $team->id,
            'role_name' => 'Backend',
            'quota' => 1,
        ]);

        // IDOR (BR-11 / SR-05): non-ketua dan ketua tim lain ditolak 403
        $this->actingAs($member)
            ->put(route('teams.update', $team), ['name' => 'Hack'])
            ->assertForbidden();
        $this->actingAs($otherLeader)
            ->put(route('teams.update', $team), ['name' => 'Hack'])
            ->assertForbidden();

        // DEC-15: tim sudah punya dosen aktif -> min_members > active_count (2) ditolak
        $this->actingAs($leader)
            ->from(route('teams.show', $team))
            ->put(route('teams.update', $team), [
                'name' => 'Tim Update',
                'description' => 'Deskripsi pembaruan tim untuk pengujian DEC-15.',
                'min_members' => 3,
                'max_members' => 4,
            ])
            ->assertSessionHasErrors(['min_members']);

        // DEC-15: turunkan max_members menjadi sama dengan active_count (2) -> otomatis FULL
        $this->actingAs($leader)
            ->put(route('teams.update', $team), [
                'name' => 'Tim Penuh Otomatis',
                'description' => 'Deskripsi pembaruan tim yang penuh otomatis.',
                'min_members' => 2,
                'max_members' => 2,
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'settings']))
            ->assertSessionHas('success');

        $this->assertSame(TeamStatus::FULL, $team->fresh()->status);

        // DEC-15 & BR-10: naikkan max_members dari 2 ke 4 saat status FULL -> status TETAP FULL sampai dibuka manual
        $this->actingAs($leader)
            ->put(route('teams.update', $team), [
                'name' => 'Tim Naik Kuota',
                'description' => 'Deskripsi pembaruan menaikkan kuota dari FULL.',
                'min_members' => 2,
                'max_members' => 4,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(TeamStatus::FULL, $team->fresh()->status);
        $this->assertSame(4, $team->fresh()->max_members);
    }

    public function test_update_status_enforces_br10_and_dec02_completed_cancels_pending_requests(): void
    {
        $leader = $this->createReadyStudent(85);
        $member = $this->createReadyStudent(85);
        $applicant = $this->createReadyStudent(85);
        $invitee = $this->createReadyStudent(85);
        $lecturer = User::factory()->lecturer()->create();
        $competition = Competition::factory()->open()->create();

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'min_members' => 2,
            'max_members' => 2,
            'status' => TeamStatus::FULL,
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
            'role_name' => 'Frontend',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // Non-ketua ditolak 403
        $this->actingAs($member)
            ->patch(route('teams.status.update', $team), ['status' => TeamStatus::CLOSED->value])
            ->assertForbidden();

        // BR-10: tidak boleh buka ke OPEN saat active_members == max_members (2/2)
        $this->actingAs($leader)
            ->from(route('teams.show', $team))
            ->patch(route('teams.status.update', $team), ['status' => TeamStatus::OPEN->value])
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHas('error');
        $this->assertSame(TeamStatus::FULL, $team->fresh()->status);

        // DEC-02: tidak boleh COMPLETED saat kompetisi masih OPEN
        $this->actingAs($leader)
            ->from(route('teams.show', $team))
            ->patch(route('teams.status.update', $team), ['status' => TeamStatus::COMPLETED->value])
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHas('warning');
        $this->assertSame(TeamStatus::FULL, $team->fresh()->status);

        // Tutup kompetisi -> siapkan pending requests -> tandai tim COMPLETED
        $competition->update(['status' => CompetitionStatus::CLOSED]);

        $joinRequest = JoinRequest::factory()->create([
            'team_id' => $team->id,
            'user_id' => $applicant->id,
            'status' => RequestStatus::PENDING,
        ]);
        $invitation = Invitation::factory()->create([
            'team_id' => $team->id,
            'sender_id' => $leader->id,
            'receiver_id' => $invitee->id,
            'status' => RequestStatus::PENDING,
        ]);
        $advisorRequest = AdvisorRequest::factory()->create([
            'team_id' => $team->id,
            'sender_id' => $leader->id,
            'lecturer_id' => $lecturer->id,
            'status' => RequestStatus::PENDING,
        ]);

        $this->actingAs($leader)
            ->patch(route('teams.status.update', $team), ['status' => TeamStatus::COMPLETED->value])
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHas('success');

        $this->assertSame(TeamStatus::COMPLETED, $team->fresh()->status);

        // DEC-02: team_members tetap ACTIVE sebagai arsip, seluruh pending requests dibatalkan
        $this->assertSame(2, $team->activeMembers()->count());
        $this->assertSame(RequestStatus::CANCELLED, $joinRequest->fresh()->status);
        $this->assertSame('Tim telah ditandai selesai', $joinRequest->fresh()->cancel_reason);
        $this->assertSame(RequestStatus::CANCELLED, $invitation->fresh()->status);
        $this->assertSame(RequestStatus::CANCELLED, $advisorRequest->fresh()->status);
    }

    public function test_destroy_team_enforces_br15_solo_leader_only_and_cancels_pending_requests(): void
    {
        $leader = $this->createReadyStudent(85);
        $member = $this->createReadyStudent(85);
        $applicant = $this->createReadyStudent(85);
        $competition = Competition::factory()->open()->create();

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'status' => TeamStatus::OPEN,
        ]);
        TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'role_name' => 'Leader',
            'status' => TeamMemberStatus::ACTIVE,
        ]);
        $otherMembership = TeamMember::factory()->create([
            'team_id' => $team->id,
            'competition_id' => $competition->id,
            'user_id' => $member->id,
            'role_name' => 'Designer',
            'status' => TeamMemberStatus::ACTIVE,
        ]);

        // Non-ketua ditolak 403
        $this->actingAs($member)
            ->delete(route('teams.destroy', $team))
            ->assertForbidden();

        // BR-15: ketua tidak dapat membubarkan tim selama masih ada anggota aktif lain
        $this->actingAs($leader)
            ->from(route('teams.show', $team))
            ->delete(route('teams.destroy', $team))
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('teams', ['id' => $team->id]);

        // Setelah anggota lain tidak aktif (ketua sendirian), pembubaran tim berhasil
        $otherMembership->update(['status' => TeamMemberStatus::LEFT, 'left_at' => now()]);
        JoinRequest::factory()->create([
            'team_id' => $team->id,
            'user_id' => $applicant->id,
            'status' => RequestStatus::PENDING,
        ]);

        $this->actingAs($leader)
            ->delete(route('teams.destroy', $team))
            ->assertRedirect(route('teams.my'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('teams', ['id' => $team->id]);
    }

    public function test_store_and_update_team_support_custom_interests_with_case_insensitive_deduplication(): void
    {
        $leader = $this->createReadyStudent(90);
        $competition = Competition::factory()->open()->verified()->create();
        $existingAi = Interest::factory()->create(['name' => 'Artificial Intelligence']);
        $existingWeb = Interest::factory()->create(['name' => 'Web Development']);

        // Form Buat Tim menampilkan komponen interestPicker konsisten tanpa kebocoran kode internal (BR-01)
        $this->actingAs($leader)
            ->get(route('teams.create'))
            ->assertOk()
            ->assertSee('interestPicker()', false)
            ->assertSee('+ Tambah Minat Baru')
            ->assertSee('Cari keahlian untuk posisi ini')
            ->assertDontSee('(BR-01)')
            ->assertDontSee('<select', false);

        // Simpan tim dengan interest master + custom_interests (duplikat spasi/kapital otomatis deduplikasi)
        $this->actingAs($leader)
            ->post(route('teams.store'), [
                'competition_id' => $competition->id,
                'name' => 'Tim Agritech Nusantara',
                'description' => 'Membangun sistem smart farming dan robotika medis untuk kompetisi nasional.',
                'min_members' => 2,
                'max_members' => 4,
                'initial_status' => TeamStatus::OPEN->value,
                'interest_ids' => [$existingWeb->id],
                'custom_interests' => [
                    '  Agritech  ',
                    'agritech',
                    'artificial intelligence',
                    'Robotika Medis',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $team = Team::query()->where('name', 'Tim Agritech Nusantara')->firstOrFail();

        $this->assertDatabaseHas('interests', ['name' => 'Agritech']);
        $this->assertDatabaseHas('interests', ['name' => 'Robotika Medis']);
        $this->assertSame(1, Interest::query()->whereRaw('LOWER(name) = ?', ['artificial intelligence'])->count());

        $attachedNames = $team->interests()->pluck('name')->sort()->values()->all();
        $this->assertSame([
            'Agritech',
            'Artificial Intelligence',
            'Robotika Medis',
            'Web Development',
        ], $attachedNames);

        // Pengaturan Tim juga mendukung penambahan custom_interests saat update
        $this->actingAs($leader)
            ->put(route('teams.update', $team), [
                'name' => 'Tim Agritech Nusantara',
                'description' => 'Pembaruan deskripsi tim smart farming dan teknologi kuantum.',
                'min_members' => 2,
                'max_members' => 4,
                'sync_interests' => '1',
                'interest_ids' => [$existingAi->id],
                'custom_interests' => ['Quantum Computing'],
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'settings']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('interests', ['name' => 'Quantum Computing']);
        $this->assertSame(
            ['Artificial Intelligence', 'Quantum Computing'],
            $team->interests()->pluck('name')->sort()->values()->all()
        );

        // Validasi menolak nama custom_interests < 2 karakter
        $secondComp = Competition::factory()->open()->create();
        $this->actingAs($leader)
            ->from(route('teams.create'))
            ->post(route('teams.store'), [
                'competition_id' => $secondComp->id,
                'name' => 'Tim Validasi Minat',
                'description' => 'Deskripsi cukup panjang untuk lolos validasi deskripsi.',
                'min_members' => 2,
                'max_members' => 3,
                'initial_status' => TeamStatus::OPEN->value,
                'custom_interests' => ['X'],
            ])
            ->assertRedirect(route('teams.create'))
            ->assertSessionHasErrors(['custom_interests.0']);
    }

    public function test_my_teams_renders_original_summary_and_active_team_card(): void
    {
        $leader = $this->createReadyStudent(85);
        $competition = Competition::factory()->open()->verified()->create(['name' => 'GEMASTIK 2026']);

        $team = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'name' => 'Tim Garuda Clean',
            'status' => TeamStatus::OPEN,
            'max_members' => 4,
        ]);
        TeamMember::factory()->leader()->for($team)->for($leader)->create([
            'competition_id' => $competition->id,
        ]);
        Conversation::factory()->for($team)->create();

        $this->actingAs($leader)
            ->get(route('teams.my'))
            ->assertOk()
            ->assertSee('Manajemen Tim')
            ->assertSee('Sebagai Ketua Tim')
            ->assertSee('Tim Garuda Clean')
            ->assertSee('Kelola Tim');
    }

    public function test_create_and_update_team_support_single_member_count_input_with_default_min_members(): void
    {
        $leader = $this->createReadyStudent(90);
        $competition = Competition::factory()->open()->verified()->create();

        // Halaman Buat Tim hanya menampilkan 1 input Jumlah Anggota & panel Tambah Cepat yang clean
        $this->actingAs($leader)
            ->get(route('teams.create'))
            ->assertOk()
            ->assertSee('Jumlah Anggota')
            ->assertSee('input-number-no-spin', false)
            ->assertDontSee('Jumlah Anggota Minimal')
            ->assertDontSee('Jumlah Anggota Maksimal')
            ->assertSee('Tambah Cepat Posisi Populer')
            ->assertSee('Posisi Kustom')
            ->assertSee('Alokasi slot posisi belum lengkap');

        // Submit tanpa min_members (input tunggal max_members) -> otomatis min_members = 2
        $this->actingAs($leader)
            ->post(route('teams.store'), [
                'competition_id' => $competition->id,
                'name' => 'Tim Input Tunggal',
                'description' => 'Tim untuk menguji input tunggal jumlah anggota tanpa minimal dan maksimal.',
                'max_members' => 3,
                'initial_status' => TeamStatus::OPEN->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $team = Team::query()->where('name', 'Tim Input Tunggal')->firstOrFail();
        $this->assertSame(2, $team->min_members);
        $this->assertSame(3, $team->max_members);

        // Tab Posisi & Pengaturan juga hanya menampilkan 1 input Jumlah Anggota
        $this->actingAs($leader)
            ->get(route('teams.show', ['team' => $team, 'tab' => 'settings']))
            ->assertOk()
            ->assertSee('Jumlah Anggota')
            ->assertDontSee('Anggota Minimal')
            ->assertDontSee('Anggota Maksimal');

        // Update tanpa min_members -> otomatis min_members = 2 dan max_members terbarui
        $this->actingAs($leader)
            ->put(route('teams.update', $team), [
                'name' => 'Tim Input Tunggal Update',
                'description' => 'Deskripsi pembaruan tim dengan input tunggal jumlah anggota.',
                'max_members' => 5,
            ])
            ->assertRedirect(route('teams.show', ['team' => $team, 'tab' => 'settings']))
            ->assertSessionHas('success');

        $team->refresh();
        $this->assertSame(2, $team->min_members);
        $this->assertSame(5, $team->max_members);
    }

    public function test_store_team_blocks_incomplete_slot_allocation_and_allows_exact_or_empty_requirements(): void
    {
        $leader = $this->createReadyStudent(90);
        $compOne = Competition::factory()->open()->create();
        $compTwo = Competition::factory()->open()->create();

        // Alokasi slot 2 (max_members = 3), baru diisi 1 -> DITOLAK dengan error pada requirements
        $this->actingAs($leader)
            ->from(route('teams.create'))
            ->post(route('teams.store'), [
                'competition_id' => $compOne->id,
                'name' => 'Tim Slot Kurang',
                'description' => 'Menguji validasi ketika baru mengisi 1 dari 2 slot non-ketua.',
                'max_members' => 3,
                'initial_status' => TeamStatus::OPEN->value,
                'requirements' => [
                    ['role_name' => 'Frontend Developer', 'quota' => 1],
                ],
            ])
            ->assertRedirect(route('teams.create'))
            ->assertSessionHasErrors(['requirements']);

        $this->assertDatabaseMissing('teams', ['name' => 'Tim Slot Kurang']);

        // Alokasi slot 2 (max_members = 3), diisi tepat 2 (1 + 1) -> BERHASIL
        $this->actingAs($leader)
            ->post(route('teams.store'), [
                'competition_id' => $compOne->id,
                'name' => 'Tim Slot Lengkap',
                'description' => 'Menguji validasi ketika seluruh 2 dari 2 slot non-ketua teralokasi.',
                'max_members' => 3,
                'initial_status' => TeamStatus::OPEN->value,
                'requirements' => [
                    ['role_name' => 'Frontend Developer', 'quota' => 1],
                    ['role_name' => 'Backend Developer', 'quota' => 1],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $teamFull = Team::query()->where('name', 'Tim Slot Lengkap')->firstOrFail();
        $this->assertSame(2, $teamFull->requirements()->count());
        $this->assertSame(2, (int) $teamFull->requirements()->sum('quota'));

        // Kosong (0 posisi / Anggota Umum) tetap diperbolehkan -> BERHASIL
        $this->actingAs($leader)
            ->post(route('teams.store'), [
                'competition_id' => $compTwo->id,
                'name' => 'Tim Anggota Umum',
                'description' => 'Menguji tim tanpa posisi spesifik tetap diperbolehkan untuk Anggota Umum.',
                'max_members' => 4,
                'initial_status' => TeamStatus::OPEN->value,
                'requirements' => [],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $teamGeneral = Team::query()->where('name', 'Tim Anggota Umum')->firstOrFail();
        $this->assertSame(0, $teamGeneral->requirements()->count());
    }
}
