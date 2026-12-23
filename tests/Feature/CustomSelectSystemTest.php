<?php

namespace Tests\Feature;

use App\Enums\TeamStatus;
use App\Models\Competition;
use App\Models\Interest;
use App\Models\LecturerProfile;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

class CustomSelectSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_blade_view_uses_native_html_select_tag(): void
    {
        $viewsPath = resource_path('views');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsPath));
        $violations = [];

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            if ($contents !== false && preg_match('/<select\b/i', $contents) === 1) {
                $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $this->assertSame([], $violations, 'Native HTML <select> ditemukan pada view: '.implode(', ', $violations));
    }

    public function test_explore_teams_renders_searchable_competition_select_with_rich_metadata(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->for($student)->create(['profile_completion' => 90]);

        $joinedCompetition = Competition::factory()->open()->verified()->create([
            'name' => 'GEMASTIK 2026',
            'organizer' => 'Puspresnas Kemdikbudristek',
            'competition_type' => 'Nasional',
        ]);

        $openCompetition = Competition::factory()->open()->verified()->create([
            'name' => 'COMPFEST UI 2026',
            'organizer' => 'Fasilkom Universitas Indonesia',
            'competition_type' => 'Hackathon',
        ]);

        $team = Team::factory()->create([
            'competition_id' => $joinedCompetition->id,
            'leader_id' => $student->id,
            'status' => TeamStatus::OPEN,
        ]);
        TeamMember::factory()->leader()->for($team)->for($student)->create([
            'competition_id' => $joinedCompetition->id,
        ]);

        // Tab Rekomendasi: Pilih Kompetisi Aktif (OPEN) menggunakan x-select searchable + auto-submit + rich metadata
        $recResponse = $this->actingAs($student)
            ->get(route('teams.explore', ['tab' => 'recommended']))
            ->assertOk()
            ->assertSee('Pilih Kompetisi Aktif (OPEN)')
            ->assertSee('customSelect()', false)
            ->assertSee('data-searchable="1"', false)
            ->assertSee('data-auto-submit="1"', false)
            ->assertSee('x-teleport="body"', false)
            ->assertSee('Cari nama lomba, penyelenggara, atau kategori...')
            ->assertSee('GEMASTIK 2026')
            ->assertSee('COMPFEST UI 2026')
            ->assertSee('Sudah Tergabung')
            ->assertDontSee('<select', false);

        // Pilih kompetisi spesifik melalui query parameter competition_id tetap menampilkan label kompetisi terpilih
        $this->actingAs($student)
            ->get(route('teams.explore', ['tab' => 'recommended', 'competition_id' => $openCompetition->id]))
            ->assertOk()
            ->assertSee('COMPFEST UI 2026')
            ->assertDontSee('<select', false);

        // Tab Semua Tim: seluruh filter menggunakan customSelect tanpa native <select>
        Skill::factory()->create(['name' => 'Laravel']);
        Interest::factory()->create(['name' => 'Artificial Intelligence']);

        $this->actingAs($student)
            ->get(route('teams.explore', ['tab' => 'all']))
            ->assertOk()
            ->assertSee('customSelect()', false)
            ->assertSee('Semua Kompetisi OPEN')
            ->assertSee('Semua Skill')
            ->assertSee('Semua Minat')
            ->assertSee('Semua Prodi')
            ->assertDontSee('<select', false);

        $this->assertNotEmpty($recResponse->getContent());
    }

    public function test_key_pages_render_unified_custom_select_without_native_select_elements(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->for($student)->create(['profile_completion' => 85]);

        $lecturer = User::factory()->lecturer()->create();
        LecturerProfile::factory()->for($lecturer)->create();

        $admin = User::factory()->admin()->create();

        Competition::factory()->open()->verified()->create(['created_by' => $admin->id]);

        // Guest: halaman registrasi (Prodi searchable + creatable)
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('customSelect()', false)
            ->assertSee('data-creatable="1"', false)
            ->assertDontSee('Lainnya (tulis manual)...')
            ->assertDontSee('<select', false);

        // Student pages
        foreach ([
            route('student.profile.edit'),
            route('competitions.index'),
            route('teams.create'),
        ] as $url) {
            $this->actingAs($student)
                ->get($url)
                ->assertOk()
                ->assertSee('customSelect()', false)
                ->assertDontSee('<select', false);
        }

        // Lecturer profile
        $this->actingAs($lecturer)
            ->get(route('lecturer.profile.edit'))
            ->assertOk()
            ->assertSee('customSelect()', false)
            ->assertDontSee('<select', false);

        // Admin panel pages
        foreach ([
            route('admin.competitions.index'),
            route('admin.teams.index'),
            route('admin.users.index'),
            route('admin.users.create'),
            route('admin.activity-logs.index'),
        ] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('customSelect()', false)
                ->assertDontSee('<select', false);
        }
    }
}
