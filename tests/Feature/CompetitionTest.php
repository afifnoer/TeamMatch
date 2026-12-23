<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Enums\TeamMemberStatus;
use App\Enums\TeamStatus;
use App\Models\Competition;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamRequirement;
use App\Models\User;
use App\Services\CompetitionDuplicateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionTest extends TestCase
{
    use RefreshDatabase;

    private CompetitionDuplicateService $duplicateService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->duplicateService = new CompetitionDuplicateService;
    }

    public function test_catalog_separates_open_and_closed_tabs_and_supports_search(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $student->id]);

        $openComp = Competition::factory()->open()->verified()->create([
            'name' => 'GEMASTIK 2026',
            'organizer' => 'Puspresnas',
        ]);
        $closedComp = Competition::factory()->closed()->create([
            'name' => 'Arsip LIDM 2024',
            'organizer' => 'Belmawa',
        ]);

        // Default tab OPEN hanya memuat lomba OPEN, memakai label bersih tanpa (OPEN)/(CLOSED), tetap menyertakan dropdown kategori, dan tombol detail tanpa panah
        $indexResponse = $this->actingAs($student)
            ->get(route('competitions.index'))
            ->assertOk()
            ->assertSee($openComp->name)
            ->assertDontSee($closedComp->name)
            ->assertSee('Lomba Aktif')
            ->assertSee('Arsip')
            ->assertSee('Semua Kategori')
            ->assertSee('Lihat Detail Lomba')
            ->assertDontSee('Lomba Aktif (OPEN)')
            ->assertDontSee('Arsip (CLOSED)');

        $this->assertMatchesRegularExpression(
            '/<a\b[^>]*>\s*Lihat Detail Lomba\s*<\/a>/s',
            (string) $indexResponse->getContent()
        );

        // Tab CLOSED hanya memuat lomba CLOSED
        $this->actingAs($student)
            ->get(route('competitions.index', ['tab' => 'closed']))
            ->assertOk()
            ->assertSee($closedComp->name)
            ->assertDontSee($openComp->name);

        // Pencarian nama pada tab OPEN
        $this->actingAs($student)
            ->get(route('competitions.index', ['tab' => 'open', 'q' => 'GEMASTIK']))
            ->assertOk()
            ->assertSee($openComp->name);
    }

    public function test_check_duplicate_json_matches_contract_and_orders_open_above_closed(): void
    {
        $student = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();

        Competition::factory()->closed()->create([
            'created_by' => $admin->id,
            'name' => 'GEMASTIK 2025',
            'normalized_name' => $this->duplicateService->normalizeName('GEMASTIK 2025'),
            'organizer' => 'Kemdikbudristek',
            'is_verified' => true,
        ]);

        $openGemastik = Competition::factory()->open()->verified()->create([
            'created_by' => $admin->id,
            'name' => 'GEMASTIK 2026',
            'normalized_name' => $this->duplicateService->normalizeName('GEMASTIK 2026'),
            'organizer' => 'Kemdikbudristek',
        ]);

        Team::factory()->count(2)->create([
            'competition_id' => $openGemastik->id,
            'status' => TeamStatus::OPEN,
        ]);

        // AC-04.1: mengetik "gem" mengembalikan GEMASTIK 2026 (OPEN) di atas GEMASTIK 2025 (CLOSED)
        $response = $this->actingAs($student)
            ->getJson(route('competitions.check-duplicate', ['q' => 'gem']));

        $response->assertOk()
            ->assertJsonPath('query', 'gem')
            ->assertJsonCount(2, 'matches')
            ->assertJsonPath('matches.0.id', $openGemastik->id)
            ->assertJsonPath('matches.0.name', 'GEMASTIK 2026')
            ->assertJsonPath('matches.0.status', 'OPEN')
            ->assertJsonPath('matches.0.is_verified', true)
            ->assertJsonPath('matches.0.open_teams_count', 2)
            ->assertJsonPath('matches.0.url', "/competitions/{$openGemastik->id}")
            ->assertJsonPath('matches.1.status', 'CLOSED');
    }

    public function test_store_blocks_exact_open_duplicate_and_allows_reupload_if_existing_is_closed(): void
    {
        $student = User::factory()->student()->create();
        $lecturer = User::factory()->lecturer()->create();
        $futureWib = now('Asia/Jakarta')->addDays(15)->format('Y-m-d\TH:i');

        $existingOpen = Competition::factory()->open()->create([
            'created_by' => $lecturer->id,
            'name' => 'GEMASTIK 2026',
            'normalized_name' => $this->duplicateService->normalizeName('GEMASTIK 2026'),
            'guide_url' => 'https://gemastik.kemdikbud.go.id/panduan-2026',
            'normalized_guide_url' => $this->duplicateService->normalizeGuideUrl('https://gemastik.kemdikbud.go.id/panduan-2026'),
        ]);

        // AC-04.2 (BR-22): nama sama persis (spasi/kapital beda) -> redirect ke lomba eksisting + flash info
        $this->actingAs($student)
            ->post(route('competitions.store'), [
                'name' => '  gemastik   2026 ',
                'organizer' => 'Puspresnas',
                'competition_type' => 'Nasional',
                'description' => 'Deskripsi percobaan duplikat berdasarkan nama.',
                'registration_end' => $futureWib,
            ])
            ->assertRedirect(route('competitions.show', $existingOpen))
            ->assertSessionHas('info');

        // AC-04.2 (BR-22): URL panduan identik (dengan www + utm) -> redirect ke lomba eksisting + flash info
        $this->actingAs($student)
            ->post(route('competitions.store'), [
                'name' => 'Kompetisi Baru Berbeda 2026',
                'organizer' => 'Puspresnas',
                'competition_type' => 'Nasional',
                'description' => 'Deskripsi percobaan duplikat berdasarkan URL panduan.',
                'registration_end' => $futureWib,
                'guide_url' => 'https://www.gemastik.kemdikbud.go.id/panduan-2026/?utm_source=ig',
            ])
            ->assertRedirect(route('competitions.show', $existingOpen))
            ->assertSessionHas('info');

        $this->assertDatabaseCount('competitions', 1);

        // BR-23: lomba CLOSED tidak memblokir unggahan baru dengan nama/URL sama
        $existingOpen->update(['status' => CompetitionStatus::CLOSED]);

        $this->actingAs($student)
            ->post(route('competitions.store'), [
                'name' => 'GEMASTIK 2026',
                'organizer' => 'Puspresnas',
                'competition_type' => 'Nasional',
                'description' => 'Pembukaan gelombang baru kompetisi nasional.',
                'registration_end' => $futureWib,
                'guide_url' => 'https://gemastik.kemdikbud.go.id/panduan-2026',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('competitions', 2);
    }

    public function test_auto_verification_for_lecturer_and_admin_vs_unverified_for_student_and_daily_limit(): void
    {
        $student = User::factory()->student()->create();
        $unverifiedStudent = User::factory()->student()->unverified()->create();
        $lecturer = User::factory()->lecturer()->create();
        $admin = User::factory()->admin()->create();
        $futureWib = now('Asia/Jakarta')->addDays(20)->format('Y-m-d\TH:i');

        // Unverified user diblokir oleh middleware verified
        $this->actingAs($unverifiedStudent)
            ->get(route('competitions.create'))
            ->assertRedirect(route('verification.notice'));

        // Unggahan Dosen -> otomatis is_verified = true
        $this->actingAs($lecturer)
            ->post(route('competitions.store'), [
                'name' => 'Lomba Dosen Terverifikasi 2026',
                'organizer' => 'Fakultas Ilmu Komputer',
                'competition_type' => 'Riset & Karya Ilmiah',
                'description' => 'Kompetisi riset ilmiah resmi fakultas.',
                'registration_end' => $futureWib,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('competitions', [
            'name' => 'Lomba Dosen Terverifikasi 2026',
            'is_verified' => true,
        ]);

        // Unggahan Admin -> otomatis is_verified = true
        $this->actingAs($admin)
            ->post(route('competitions.store'), [
                'name' => 'Lomba Admin Terverifikasi 2026',
                'organizer' => 'Universitas',
                'competition_type' => 'Nasional',
                'description' => 'Kompetisi resmi yang diunggah oleh admin.',
                'registration_end' => $futureWib,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('competitions', [
            'name' => 'Lomba Admin Terverifikasi 2026',
            'is_verified' => true,
        ]);

        // Mahasiswa unggah 3 lomba dalam 24 jam -> berhasil semua & is_verified = false
        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($student)
                ->post(route('competitions.store'), [
                    'name' => "Lomba Mahasiswa {$i} 2026",
                    'organizer' => 'Himpunan Mahasiswa',
                    'competition_type' => 'Hackathon',
                    'description' => "Deskripsi lomba mahasiswa ke-{$i} tahun 2026.",
                    'registration_end' => $futureWib,
                ])
                ->assertRedirect()
                ->assertSessionHas('success');
        }

        $this->assertDatabaseHas('competitions', [
            'name' => 'Lomba Mahasiswa 1 2026',
            'is_verified' => false,
        ]);

        // AC-04.4 (SR-09): unggahan ke-4 mahasiswa dalam 24 jam ditolak
        $this->actingAs($student)
            ->from(route('competitions.create'))
            ->post(route('competitions.store'), [
                'name' => 'Lomba Mahasiswa 4 2026',
                'organizer' => 'Himpunan Mahasiswa',
                'competition_type' => 'Hackathon',
                'description' => 'Unggahan keempat yang seharusnya ditolak batas harian.',
                'registration_end' => $futureWib,
            ])
            ->assertRedirect(route('competitions.create'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('competitions', ['name' => 'Lomba Mahasiswa 4 2026']);
    }

    public function test_uploader_authorization_br24_blocks_edit_and_delete_once_team_exists_while_admin_can(): void
    {
        $uploader = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $futureWib = now('Asia/Jakarta')->addDays(25)->format('Y-m-d\TH:i');

        $competition = Competition::factory()->open()->create([
            'created_by' => $uploader->id,
            'name' => 'Lomba Milik Pengunggah 2026',
            'normalized_name' => $this->duplicateService->normalizeName('Lomba Milik Pengunggah 2026'),
        ]);

        // Mahasiswa lain ditolak 403
        $this->actingAs($otherStudent)
            ->get(route('competitions.edit', $competition))
            ->assertForbidden();

        // Pengunggah boleh edit saat teams_count == 0
        $this->actingAs($uploader)
            ->get(route('competitions.edit', $competition))
            ->assertOk();

        $this->actingAs($uploader)
            ->put(route('competitions.update', $competition), [
                'name' => 'Lomba Milik Pengunggah Revisi 2026',
                'organizer' => 'Panitia Resmi',
                'competition_type' => 'Nasional',
                'description' => 'Deskripsi revisi sebelum ada tim mendaftar.',
                'registration_end' => $futureWib,
            ])
            ->assertRedirect(route('competitions.show', $competition))
            ->assertSessionHas('success');

        // Begitu ada 1 tim terdaftar -> AC-04.3 (BR-24) pengunggah ditolak 403 saat edit & hapus
        Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $otherStudent->id,
        ]);

        $this->actingAs($uploader)
            ->get(route('competitions.edit', $competition))
            ->assertForbidden();

        $this->actingAs($uploader)
            ->delete(route('competitions.destroy', $competition))
            ->assertForbidden();

        // Admin tetap diizinkan edit & hapus kapan saja
        $this->actingAs($admin)
            ->get(route('competitions.edit', $competition))
            ->assertOk();

        $this->actingAs($admin)
            ->delete(route('competitions.destroy', $competition))
            ->assertRedirect(route('competitions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('competitions', ['id' => $competition->id]);
    }

    public function test_competition_show_filters_teams_without_leaking_pii(): void
    {
        $viewer = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $viewer->id]);

        $leader = User::factory()->student()->create([
            'email' => 'secret-leader@student.ac.id',
        ]);
        StudentProfile::factory()->create([
            'user_id' => $leader->id,
            'nim' => '2399998888',
        ]);

        $competition = Competition::factory()->open()->verified()->create([
            'name' => 'COMPFEST 2026',
            'normalized_name' => $this->duplicateService->normalizeName('COMPFEST 2026'),
        ]);

        $laravel = Skill::factory()->create(['name' => 'Laravel']);
        $figma = Skill::factory()->create(['name' => 'Figma']);
        $aiInterest = Interest::factory()->create(['name' => 'Artificial Intelligence']);
        $designInterest = Interest::factory()->create(['name' => 'UI/UX Design']);

        // Tim 1: OPEN, masih ada slot (1/3), butuh Backend Developer (Laravel), minat AI
        $teamBackend = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $leader->id,
            'name' => 'Tim Garuda Backend',
            'min_members' => 2,
            'max_members' => 3,
            'status' => TeamStatus::OPEN,
        ]);
        TeamMember::factory()->create([
            'team_id' => $teamBackend->id,
            'competition_id' => $competition->id,
            'user_id' => $leader->id,
            'status' => TeamMemberStatus::ACTIVE,
        ]);
        $reqBackend = TeamRequirement::factory()->create([
            'team_id' => $teamBackend->id,
            'role_name' => 'Backend Developer',
            'quota' => 1,
        ]);
        $reqBackend->skills()->attach($laravel->id);
        $teamBackend->interests()->attach($aiInterest->id);

        // Tim 2: FULL (2/2), butuh UI/UX Designer (Figma), minat Design
        $otherLeader = User::factory()->student()->create();
        $otherMember = User::factory()->student()->create();
        $teamDesignFull = Team::factory()->create([
            'competition_id' => $competition->id,
            'leader_id' => $otherLeader->id,
            'name' => 'Tim Pixel Full',
            'min_members' => 2,
            'max_members' => 2,
            'status' => TeamStatus::FULL,
        ]);
        TeamMember::factory()->create([
            'team_id' => $teamDesignFull->id,
            'competition_id' => $competition->id,
            'user_id' => $otherLeader->id,
            'status' => TeamMemberStatus::ACTIVE,
        ]);
        TeamMember::factory()->create([
            'team_id' => $teamDesignFull->id,
            'competition_id' => $competition->id,
            'user_id' => $otherMember->id,
            'status' => TeamMemberStatus::ACTIVE,
        ]);
        $reqDesign = TeamRequirement::factory()->create([
            'team_id' => $teamDesignFull->id,
            'role_name' => 'UI/UX Designer',
            'quota' => 1,
        ]);
        $reqDesign->skills()->attach($figma->id);
        $teamDesignFull->interests()->attach($designInterest->id);

        // Default show menampilkan Tim OPEN saja, tata letak detail bersih tanpa (OPEN)/(CLOSED) maupun panah tombol kartu tim, serta bebas PII (SR-03)
        $response = $this->actingAs($viewer)
            ->get(route('competitions.show', $competition));

        $response->assertOk()
            ->assertSee('Tentang Kompetisi')
            ->assertSee('Daftar Tim Tersedia')
            ->assertSee('Pendaftaran Terbuka')
            ->assertDontSee('Pendaftaran Terbuka (OPEN)')
            ->assertDontSee('Arsip (CLOSED)')
            ->assertDontSee('Hanya Tim Terbuka (OPEN)')
            ->assertDontSee('&#8599;', false)
            ->assertSee('Tim Garuda Backend')
            ->assertDontSee('Tim Pixel Full')
            ->assertDontSee('secret-leader@student.ac.id')
            ->assertDontSee('2399998888');

        $this->assertMatchesRegularExpression(
            '/<a\b[^>]*>\s*Lihat Detail Tim\s*<\/a>/s',
            (string) $response->getContent()
        );

        // Filter posisi + skill + minat + has_slot
        $this->actingAs($viewer)
            ->get(route('competitions.show', [
                'competition' => $competition,
                'role_name' => 'Backend',
                'skill_id' => $laravel->id,
                'interest_id' => $aiInterest->id,
                'has_slot' => 1,
            ]))
            ->assertOk()
            ->assertSee('Tim Garuda Backend')
            ->assertDontSee('Tim Pixel Full');

        // Filter skill Figma pada status=all menampilkan Tim Pixel Full
        $this->actingAs($viewer)
            ->get(route('competitions.show', [
                'competition' => $competition,
                'status' => 'all',
                'skill_id' => $figma->id,
            ]))
            ->assertOk()
            ->assertSee('Tim Pixel Full')
            ->assertDontSee('Tim Garuda Backend');
    }

    public function test_create_and_edit_forms_render_searchable_category_combobox_and_accept_custom_category(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->for($student)->create();
        $futureWib = now('Asia/Jakarta')->addDays(15)->format('Y-m-d\TH:i');

        $this->actingAs($student)
            ->get(route('competitions.create'))
            ->assertOk()
            ->assertSee('competitionTypeCombobox()', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('Cari atau ketik kategori baru...')
            ->assertSee('Tidak ada di daftar? Ketik langsung di atas untuk membuat kategori baru.')
            ->assertDontSee('Lainnya (tulis manual)...');

        // Simpan lomba dengan kategori kustom (termasuk normalisasi spasi berlebih)
        $this->actingAs($student)
            ->post(route('competitions.store'), [
                'name' => 'Kontes Robotika Nasional 2026',
                'organizer' => 'Puspresnas',
                'competition_type' => '  Robotic   & IoT  ',
                'description' => 'Kompetisi robotika dan Internet of Things antar perguruan tinggi.',
                'registration_end' => $futureWib,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $competition = Competition::query()->where('name', 'Kontes Robotika Nasional 2026')->firstOrFail();
        $this->assertSame('Robotic & IoT', $competition->competition_type);

        // Form edit menampilkan kategori kustom sebelumnya pada combobox searchable
        $this->actingAs($student)
            ->get(route('competitions.edit', $competition))
            ->assertOk()
            ->assertSee('competitionTypeCombobox()', false)
            ->assertSee('data-initial="Robotic &amp; IoT"', false)
            ->assertDontSee('Lainnya (tulis manual)...');

        // Saat validasi field lain gagal, kategori kustom pada old() tetap dipertahankan
        $this->actingAs($student)
            ->from(route('competitions.create'))
            ->followingRedirects()
            ->post(route('competitions.store'), [
                'name' => 'Capture The Flag 2026',
                'organizer' => 'Himpunan',
                'competition_type' => 'Cyber Security',
                'description' => 'pendek',
                'registration_end' => $futureWib,
            ])
            ->assertOk()
            ->assertSee('data-initial="Cyber Security"', false);
    }
}
